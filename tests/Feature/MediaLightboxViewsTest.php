<?php

namespace Tests\Feature;

use Fishinglog\Models\Angler;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\JournalEntry;
use Fishinglog\Models\JournalPage;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Photo;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaLightboxViewsTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function record_show_renders_global_lightbox_with_catch_photos_and_dark_mode_tokens(): void
    {
        $user = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $angler = Angler::factory()->create(['user_id' => $user->id]);
        $lake = Lake::factory()->create(['name' => 'Lightbox Test Lake']);
        $breed = FishBreed::factory()->create(['name' => 'Walleye']);

        $record = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'fish_breeds_id' => $breed->id,
            'length' => 24.5,
            'weight' => 5.2,
            'released' => true,
            'caught' => '2026-06-18',
        ]);

        $primaryPhoto = Photo::create([
            'photoable_type' => Record::class,
            'photoable_id' => $record->id,
            'path' => 'photos/lightbox-primary.jpg',
            'original_name' => 'primary.jpg',
            'caption' => 'Golden sunset Walleye',
            'is_cover' => true,
            'user_id' => $user->id,
        ]);

        $secondaryPhoto = Photo::create([
            'photoable_type' => Record::class,
            'photoable_id' => $record->id,
            'path' => 'photos/lightbox-secondary.jpg',
            'original_name' => 'secondary.jpg',
            'caption' => 'Release shot',
            'is_cover' => false,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('record.show', $record));

        $response->assertOk();
        $response->assertSee('data-testid="media-lightbox-overlay"', false);
        $response->assertDontSee('id="photo-lightbox-modal"', false);
        $response->assertSee('window.openMediaLightbox', false);
        $response->assertSee('Golden sunset Walleye', false);
        $response->assertSee('lightbox-primary.jpg', false);
        $response->assertSee('lightbox-secondary.jpg', false);
        $response->assertSee('dark:bg-slate-900', false);
    }

    #[Test]
    public function expedition_show_includes_album_and_in_window_catch_photos_only(): void
    {
        $user = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $angler = Angler::factory()->create(['user_id' => $user->id]);
        $lake = Lake::factory()->create(['name' => 'Hawk Lake']);
        $breed = FishBreed::factory()->create(['name' => 'Smallmouth Bass']);

        $expedition = Expedition::create([
            'description' => 'Lightbox Summer Trip',
            'start' => '2026-06-15',
            'finish' => '2026-06-20',
        ]);

        Photo::create([
            'photoable_type' => Expedition::class,
            'photoable_id' => $expedition->id,
            'path' => 'photos/expedition-album-dock.jpg',
            'original_name' => 'dock.jpg',
            'caption' => 'Dawn Cabin Dock',
            'is_cover' => true,
            'user_id' => $user->id,
        ]);

        $inWindowCatch = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'fish_breeds_id' => $breed->id,
            'length' => 21.0,
            'caught' => '2026-06-17',
        ]);

        Photo::create([
            'photoable_type' => Record::class,
            'photoable_id' => $inWindowCatch->id,
            'path' => 'photos/trip-catch-inside.jpg',
            'original_name' => 'inside.jpg',
            'caption' => 'Reef bass',
            'is_cover' => true,
            'user_id' => $user->id,
        ]);

        $outOfWindowCatch = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'fish_breeds_id' => $breed->id,
            'length' => 19.5,
            'caught' => '2026-07-10',
        ]);

        Photo::create([
            'photoable_type' => Record::class,
            'photoable_id' => $outOfWindowCatch->id,
            'path' => 'photos/trip-catch-outside.jpg',
            'original_name' => 'outside.jpg',
            'caption' => 'July bass outside trip',
            'is_cover' => true,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get('/expedition/' . $expedition->id);

        $response->assertOk();
        $response->assertSee('data-testid="media-lightbox-overlay"', false);
        $response->assertDontSee('id="photo-lightbox-modal"', false);
        $response->assertSee('expedition-album-dock.jpg', false);
        $response->assertSee('trip-catch-inside.jpg', false);
        $response->assertDontSee('trip-catch-outside.jpg', false);
        $response->assertSee('Trip Catches (1)', false);
        $response->assertSee('Trip Album (1)', false);
    }

    #[Test]
    public function journal_show_wires_all_scanned_pages_into_media_lightbox(): void
    {
        $user = User::factory()->create(['type' => User::ADMIN_TYPE]);

        $entry = JournalEntry::create([
            'entry_date' => '1998-06-18',
            'title' => 'Hawk Lake Cabin Entry',
            'body_markdown' => 'Great morning on the north bay.',
            'highlights' => 'Falling barometer triggered walleye bite.',
            'weather_summary' => 'SW 10 mph, Overcast',
            'template_type' => 'daily',
        ]);

        JournalPage::create([
            'journal_entry_id' => $entry->id,
            'page_number' => 1,
            'sequence_order' => 1,
            'filename' => 'page1.jpg',
            'photo_path' => 'journals/lightbox-page-1.jpg',
            'is_processed' => true,
        ]);

        JournalPage::create([
            'journal_entry_id' => $entry->id,
            'page_number' => 2,
            'sequence_order' => 2,
            'filename' => 'page2.jpg',
            'photo_path' => 'journals/lightbox-page-2.jpg',
            'is_processed' => true,
        ]);

        $response = $this->actingAs($user)->get(route('journal.show', $entry));

        $response->assertOk();
        $response->assertSee('window.openMediaLightbox', false);
        $response->assertSee('lightbox-page-1.jpg', false);
        $response->assertSee('lightbox-page-2.jpg', false);
        $response->assertSee('Page #1', false);
        $response->assertSee('Page #2', false);
    }

    #[Test]
    public function record_edit_renders_media_lightbox_preview_for_attached_photos(): void
    {
        $user = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $angler = Angler::factory()->create(['user_id' => $user->id]);
        $lake = Lake::factory()->create();
        $breed = FishBreed::factory()->create();

        $record = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'fish_breeds_id' => $breed->id,
            'length' => 22.0,
            'caught' => '2026-06-18',
        ]);

        Photo::create([
            'photoable_type' => Record::class,
            'photoable_id' => $record->id,
            'path' => 'photos/edit-preview-shot.jpg',
            'original_name' => 'edit.jpg',
            'caption' => 'Edit screen preview',
            'is_cover' => true,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('record.edit', $record));

        $response->assertOk();
        $response->assertSee('window.openMediaLightbox', false);
        $response->assertSee('edit-preview-shot.jpg', false);
        $response->assertSee('Preview full photo', false);
    }
}
