<?php

namespace Tests\Feature;

use Fishinglog\Models\Angler;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\Photo;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Fishinglog\Services\MediaSyncManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PhotoAndMediaSyncEdgeCasesTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function photo_controller_supports_json_store_cover_switching_and_destroy(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $angler = Angler::factory()->create(['user_id' => $user->id]);
        $record = Record::factory()->create(['anglers_id' => $angler->id]);

        // 1. JSON batch upload sets first photo as cover
        $storeResponse = $this->actingAs($user)->postJson('/photos', [
            'photoable_type' => 'record',
            'photoable_id' => $record->id,
            'caption' => 'Morning lunker',
            'photos' => [
                UploadedFile::fake()->image('one.jpg', 400, 300),
                UploadedFile::fake()->image('two.jpg', 400, 300),
            ],
        ]);

        $storeResponse->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $photos = Photo::where('photoable_id', $record->id)->orderBy('created_at')->get();
        $this->assertCount(2, $photos);
        $this->assertTrue((bool) $photos[0]->is_cover);
        $this->assertFalse((bool) $photos[1]->is_cover);

        // 2. JSON setCover flips cover flag cleanly from photo 0 to photo 1
        $this->actingAs($user)
            ->postJson("/photos/{$photos[1]->id}/cover")
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertFalse((bool) $photos[0]->fresh()->is_cover);
        $this->assertTrue((bool) $photos[1]->fresh()->is_cover);

        // 3. JSON destroy soft-deletes photo
        $this->actingAs($user)
            ->deleteJson("/photos/{$photos[0]->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertSoftDeleted('photos', ['id' => $photos[0]->id]);
    }

    #[Test]
    public function set_as_avatar_handles_unlinked_user_and_linked_user_json_responses(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('photos/records/sample.jpg', 'fake-image-bytes');

        $unlinkedUser = User::factory()->create();
        $linkedUser = User::factory()->create();
        $angler = Angler::factory()->create(['user_id' => $linkedUser->id]);
        $expedition = Expedition::factory()->create();

        $photo = Photo::create([
            'photoable_type' => Expedition::class,
            'photoable_id' => $expedition->id,
            'path' => 'photos/records/sample.jpg',
            'user_id' => $linkedUser->id,
        ]);

        // Unlinked user gets flash error redirect
        $this->actingAs($unlinkedUser)
            ->post("/photos/{$photo->id}/avatar")
            ->assertRedirect()
            ->assertSessionHas('error');

        // Linked user updates angler avatar via JSON
        $this->actingAs($linkedUser)
            ->postJson("/photos/{$photo->id}/avatar")
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertNotEmpty($angler->fresh()->avatar);
    }

    #[Test]
    public function media_sync_manager_handles_missing_files_server_errors_and_hash_mismatches(): void
    {
        Storage::fake('public');
        $manager = new MediaSyncManager();

        // computeHash returns null on missing file
        $this->assertNull($manager->computeHash('photos/missing.jpg'));

        // verifyRemoteMedia short-circuits on empty input
        $this->assertSame([], $manager->verifyRemoteMedia('https://nas.local', 'tok', []));

        // verifyRemoteMedia falls back to returning all paths on HTTP 500
        Http::fake([
            'https://nas.local/api/v1/sync/media/verify' => Http::response('Server Error', 500),
            'https://nas.local/api/v1/sync/media/chunk' => Http::response('Chunk Rejected', 500),
            'https://nas.local/api/v1/sync/media/download*' => Http::sequence()
                ->push('Not Found', 404)
                ->push('corrupted-payload', 200),
        ]);

        $fallbackPaths = $manager->verifyRemoteMedia('https://nas.local', 'tok', [
            ['path' => 'photos/a.jpg', 'hash' => 'abc'],
        ]);
        $this->assertSame(['photos/a.jpg'], $fallbackPaths);

        // uploadFileInChunks returns false on missing file and 0-byte file
        $this->assertFalse($manager->uploadFileInChunks('https://nas.local', 'tok', 'photos/missing.jpg', 'photos/missing.jpg'));
        Storage::disk('public')->put('photos/empty.jpg', '');
        $this->assertFalse($manager->uploadFileInChunks('https://nas.local', 'tok', 'photos/empty.jpg', 'photos/empty.jpg'));

        // uploadFileInChunks returns false when chunk upload fails with HTTP 500
        Storage::disk('public')->put('photos/valid.jpg', str_repeat('A', 256));
        $this->assertFalse($manager->uploadFileInChunks('https://nas.local', 'tok', 'photos/valid.jpg', 'photos/valid.jpg', 128));

        // downloadFile returns false on HTTP 404 and on SHA-256 hash mismatch
        $this->assertFalse($manager->downloadFile('https://nas.local', 'tok', 'photos/missing.jpg', 'photos/missing.jpg'));
        $this->assertFalse($manager->downloadFile(
            'https://nas.local',
            'tok',
            'photos/corrupt.jpg',
            'photos/corrupt.jpg',
            hash('sha256', 'expected-different-bytes')
        ));
        Storage::disk('public')->assertMissing('photos/corrupt.jpg');
    }
}
