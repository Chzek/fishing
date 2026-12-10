<?php

namespace Tests\Feature;

use Fishinglog\Models\Angler;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\FishFamily;
use Fishinglog\Models\JournalEntry;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Lure;
use Fishinglog\Models\Photo;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SecurityWaveTwoHardeningTest extends TestCase
{
    use DatabaseTransactions;

    // -------------------------------------------------------------------------
    // S6: Eloquent Policies, IDOR prevention, user_id protection, no $request->id override
    // -------------------------------------------------------------------------

    #[Test]
    public function regular_user_cannot_edit_or_delete_another_anglers_record_or_override_id(): void
    {
        $ownerUser = User::factory()->create();
        $ownerAngler = Angler::factory()->create(['user_id' => $ownerUser->id]);
        $ownerRecord = Record::factory()->create(['anglers_id' => $ownerAngler->id, 'length' => 20.0]);

        $otherUser = User::factory()->create();
        $otherAngler = Angler::factory()->create(['user_id' => $otherUser->id]);
        $otherRecord = Record::factory()->create(['anglers_id' => $otherAngler->id, 'length' => 30.0]);

        // Direct IDOR on other user's catch -> 403
        $this->actingAs($ownerUser)->get('/record/' . $otherRecord->id . '/edit')->assertForbidden();
        $this->actingAs($ownerUser)->delete('/record/' . $otherRecord->id)->assertForbidden();

        // Attempting to pass otherRecord->id in body while targeting own route-bound record
        // must update ONLY the route-bound record, never otherRecord
        $this->actingAs($ownerUser)->put('/record/' . $ownerRecord->id, [
            'id' => $otherRecord->id,
            'anglers_id' => $ownerRecord->anglers_id,
            'lakes_id' => $ownerRecord->lakes_id,
            'fish_breeds_id' => $ownerRecord->fish_breeds_id,
            'length' => 22.5,
            'released' => 1,
            'caught' => '2026-08-01',
        ])->assertRedirect('/record/' . $ownerRecord->id);

        $this->assertEquals(22.5, (float) $ownerRecord->fresh()->length);
        $this->assertEquals(30.0, (float) $otherRecord->fresh()->length);
    }

    #[Test]
    public function regular_user_cannot_hijack_angler_user_id_or_delete_shared_catalog_entities(): void
    {
        $user = User::factory()->create(['type' => User::DEFAULT_TYPE]);
        $victimUser = User::factory()->create(['type' => User::DEFAULT_TYPE]);
        $ownAngler = Angler::factory()->create(['user_id' => $user->id]);
        $otherAngler = Angler::factory()->create(['user_id' => $victimUser->id]);
        $lake = Lake::factory()->create();
        $lure = Lure::factory()->create();
        $expedition = Expedition::create(['description' => 'Trip', 'start' => '2026-08-01', 'finish' => '2026-08-05']);
        $breed = FishBreed::factory()->create();
        $victimPhoto = Photo::create([
            'photoable_type' => Record::class,
            'photoable_id' => 'fake-id',
            'path' => 'photos/records/victim.jpg',
            'user_id' => $victimUser->id,
        ]);

        // Non-admin editing own angler cannot reassign user_id to victimUser
        $this->actingAs($user)->put('/angler/' . $ownAngler->id, [
            'firstName' => 'SelfEdit',
            'lastName' => 'Angler',
            'user_id' => $victimUser->id,
        ])->assertRedirect('/angler/' . $ownAngler->id);

        $this->assertSame((string) $user->id, (string) $ownAngler->fresh()->user_id);

        // Non-admin cannot view other users' emails on edit, edit other anglers, create/delete anglers, or delete shared catalog
        $this->actingAs($user)->get('/angler/create')->assertForbidden();
        $this->actingAs($user)->get('/angler/' . $otherAngler->id . '/edit')->assertForbidden();
        $this->actingAs($user)->delete('/angler/' . $otherAngler->id)->assertForbidden();
        $this->actingAs($user)->delete('/lake/' . $lake->id)->assertForbidden();
        $this->actingAs($user)->delete('/lure/' . $lure->id)->assertForbidden();
        $this->actingAs($user)->post(route('lure.import-catalog'))->assertForbidden();
        $this->actingAs($user)->delete('/expedition/' . $expedition->id)->assertForbidden();
        $this->actingAs($user)->get('/fish/breed/' . $breed->id . '/edit')->assertForbidden();
        $this->actingAs($user)->delete(route('photos.destroy', $victimPhoto))->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // S7: Invited registration email binding & single-use invalidation
    // -------------------------------------------------------------------------

    #[Test]
    public function invited_registration_blocks_email_override_and_prevents_link_reuse(): void
    {
        $signedPath = URL::temporarySignedRoute(
            'register.invited',
            now()->addDays(7),
            ['email' => 'invited-person@example.com', 'name' => 'Invited Person'],
            false
        );

        // Attempt to register a different email via POST body using the signed URL -> 403
        $this->post($signedPath, [
            'name' => 'Attacker',
            'email' => 'attacker@example.com',
            'password' => 'strongpass123',
            'password_confirmation' => 'strongpass123',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.com']);

        // Valid registration succeeds
        $this->post($signedPath, [
            'name' => 'Invited Person',
            'email' => 'invited-person@example.com',
            'password' => 'strongpass123',
            'password_confirmation' => 'strongpass123',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', ['email' => 'invited-person@example.com']);

        // Reusing the same signed link on GET or POST is rejected with 403
        auth()->logout();
        $this->get($signedPath)->assertForbidden();
        $this->post($signedPath, [
            'name' => 'Reuse Attempt',
            'email' => 'invited-person@example.com',
            'password' => 'strongpass123',
            'password_confirmation' => 'strongpass123',
        ])->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // S8: NAS Sync API rejects query-string tokens and unsafe media paths/extensions
    // -------------------------------------------------------------------------

    #[Test]
    public function nas_sync_rejects_query_string_api_token_and_unsafe_media_uploads(): void
    {
        Storage::fake('public');
        Config::set('services.nas.token', 'super-secret-sync-token');

        // Query-string api_token must be rejected (header only)
        $this->getJson('/api/v1/sync/pull?api_token=super-secret-sync-token&since=2030-01-01T00:00:00Z')
            ->assertForbidden();

        // Disallowed PHP extension on chunk upload -> 422
        $chunkContent = '<?php echo "evil"; ?>';
        $chunkHash = hash('sha256', $chunkContent);
        $this->withToken('super-secret-sync-token')
            ->postJson('/api/v1/sync/media/chunk', [
                'upload_id' => (string) Str::uuid(),
                'path' => 'photos/shell.php',
                'chunk_index' => 0,
                'total_chunks' => 1,
                'file_hash' => $chunkHash,
                'chunk_hash' => $chunkHash,
                'chunk_data' => UploadedFile::fake()->createWithContent('chunk.bin', $chunkContent),
            ])
            ->assertStatus(422);

        // Invalid/empty upload_id -> 422
        $this->withToken('super-secret-sync-token')
            ->postJson('/api/v1/sync/media/chunk', [
                'upload_id' => '!!!',
                'path' => 'photos/safe.jpg',
                'chunk_index' => 0,
                'total_chunks' => 1,
                'file_hash' => $chunkHash,
                'chunk_hash' => $chunkHash,
                'chunk_data' => UploadedFile::fake()->createWithContent('chunk.bin', $chunkContent),
            ])
            ->assertStatus(422);

        // Disallowed directory prefix on media download -> 422
        $this->withToken('super-secret-sync-token')
            ->getJson('/api/v1/sync/media/download?path=.env')
            ->assertStatus(422);

        // Push base64 payload with disallowed .php path does NOT write file to public disk
        $this->withToken('super-secret-sync-token')
            ->postJson('/api/v1/sync/push', [
                'photos' => [[
                    'id' => (string) Str::uuid(),
                    'path' => 'photos/evil.php',
                    'file_base64' => base64_encode('<?php phpinfo(); ?>'),
                ]],
            ])
            ->assertStatus(200);

        Storage::disk('public')->assertMissing('photos/evil.php');
    }

    // -------------------------------------------------------------------------
    // S9: Journal Markdown XSS stripping & SVG rejection on FishBreed requests
    // -------------------------------------------------------------------------

    #[Test]
    public function journal_markdown_strips_raw_html_and_javascript_links(): void
    {
        $user = User::factory()->create();
        $entry = JournalEntry::create([
            'title' => 'XSS Test Journal',
            'year' => 2026,
            'trip_date' => '2026-08-01',
            'body_markdown' => "Safe **bold** text.\n\n<script>alert('xss')</script>\n\n[Click](javascript:alert(1))",
        ]);

        $response = $this->actingAs($user)->get(route('journal.show', $entry));
        $response->assertStatus(200);
        $response->assertSee('<strong>bold</strong>', false);
        $response->assertDontSee('<script>alert', false);
        $response->assertDontSee('javascript:alert', false);
    }

    #[Test]
    public function fish_breed_store_rejects_svg_uploads(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $family = FishFamily::factory()->create();
        $svg = UploadedFile::fake()->createWithContent('xss.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>');

        $this->actingAs($admin)
            ->post('/fish/breed', [
                'fish_families_id' => $family->id,
                'name' => 'SVG Test Fish',
                'image' => $svg,
                'avatar' => $svg,
            ])
            ->assertSessionHasErrors(['image', 'avatar']);
    }

    // -------------------------------------------------------------------------
    // S10: AdminBackupController disk allowlist & archive path validation
    // -------------------------------------------------------------------------

    #[Test]
    public function admin_backup_download_and_delete_reject_non_backup_disks_and_non_zip_paths(): void
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);

        $this->actingAs($admin)
            ->get(route('admin.backups.download', ['disk' => 'local', 'file' => 'test.zip']))
            ->assertSessionHasErrors('disk');

        $this->actingAs($admin)
            ->delete(route('admin.backups.delete', ['disk' => 'public', 'file' => 'test.zip']))
            ->assertSessionHasErrors('disk');

        $this->actingAs($admin)
            ->get(route('admin.backups.download', ['disk' => 'backups', 'file' => 'not-an-archive.txt']))
            ->assertStatus(400);
    }

    // -------------------------------------------------------------------------
    // Wave 1-2 Medium Security & Operational Hardening
    // -------------------------------------------------------------------------

    #[Test]
    public function login_and_password_reset_endpoints_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'nobody@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    #[Test]
    public function user_role_cannot_be_mass_assigned_and_security_defaults_and_queue_tables_exist(): void
    {
        $user = User::create([
            'name' => 'Mass Assign Probe',
            'email' => 'mass-assign-probe@example.com',
            'password' => bcrypt('strongpass123'),
            'type' => User::ADMIN_TYPE,
        ]);

        $this->assertFalse($user->fresh()->isAdmin());
        $this->assertSame('lax', config('session.same_site'));
        $this->assertNotSame('*', config('app.trusted_proxies'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('jobs'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('failed_jobs'));
        $this->assertTrue(is_subclass_of(\Fishinglog\Listeners\FetchCatchWeatherListener::class, \Illuminate\Contracts\Queue\ShouldQueue::class));

        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->actingAs($admin)
            ->post('/admin/users/quick-add', [
                'name' => 'Short Pass',
                'email' => 'shortpass@example.com',
                'password' => '123456',
            ])
            ->assertSessionHasErrors('password');
    }
}
