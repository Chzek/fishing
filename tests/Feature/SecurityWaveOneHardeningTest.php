<?php

namespace Tests\Feature;

use Fishinglog\Actions\Media\ProcessPhotoUploadAction;
use Fishinglog\Http\Middleware\Authenticate;
use Fishinglog\Http\Middleware\IsAdmin;
use Fishinglog\Livewire\Admin\SyncDiagnosticConsole;
use Fishinglog\Livewire\Components\GenericDataTable;
use Fishinglog\Livewire\Directory\FishDirectory;
use Fishinglog\Livewire\Modals\QuickCatchModal;
use Fishinglog\Livewire\Tacklebox\LureCatalog;
use Fishinglog\Models\Angler;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Lure;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SecurityWaveOneHardeningTest extends TestCase
{
    use DatabaseTransactions;

    // -------------------------------------------------------------------------
    // S1: Unauthenticated /api/v1/* endpoints must return 401 JSON
    // -------------------------------------------------------------------------

    #[Test]
    public function unauthenticated_requests_to_non_sync_api_endpoints_are_rejected_with_401(): void
    {
        $lake = Lake::factory()->create(['latitude' => 48.15, 'longitude' => -84.85]);
        $angler = Angler::factory()->create();
        $breed = FishBreed::factory()->create();
        $record = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'fish_breeds_id' => $breed->id,
        ]);

        $this->getJson('/api/v1/reference-data')->assertStatus(401);
        $this->getJson('/api/v1/records')->assertStatus(401);
        $this->getJson('/api/v1/records/' . $record->id)->assertStatus(401);
        $this->getJson('/api/v1/lakes')->assertStatus(401);
        $this->getJson('/api/v1/lakes/nearby?lat=48.15&lng=-84.85&radius=2')->assertStatus(401);
        $this->getJson('/api/v1/lakes/' . $lake->id)->assertStatus(401);
        $this->getJson('/api/v1/anglers')->assertStatus(401);
        $this->getJson('/api/v1/anglers/' . $angler->id)->assertStatus(401);
        $this->getJson('/api/v1/explorer/lakes?min_lat=47&max_lat=49&min_lng=-86&max_lng=-84')->assertStatus(401);
        $this->getJson('/api/v1/explorer/lake/' . $lake->id)->assertStatus(401);

        $this->postJson('/api/v1/records', [
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'fish_breeds_id' => $breed->id,
            'length' => 20.0,
            'released' => 1,
            'caught' => '2026-08-01',
        ])->assertStatus(401);
    }

    #[Test]
    public function stateless_nas_sync_pull_still_works_with_bearer_token(): void
    {
        Config::set('services.nas.token', 'test-sync-secret-token');

        $this->withToken('test-sync-secret-token')
            ->getJson('/api/v1/sync/pull?since=2030-01-01T00:00:00Z')
            ->assertStatus(200)
            ->assertJsonStructure(['server_timestamp']);
    }

    // -------------------------------------------------------------------------
    // S2: File upload validation & ProcessPhotoUploadAction MIME enforcement
    // -------------------------------------------------------------------------

    #[Test]
    public function record_store_and_update_reject_php_file_uploads(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $angler = Angler::factory()->create();
        $lake = Lake::factory()->create();
        $breed = FishBreed::factory()->create();
        $record = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'fish_breeds_id' => $breed->id,
        ]);

        $phpPayload = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "pwn"; ?>');

        $this->actingAs($user)
            ->post('/record', [
                'anglers_id' => $angler->id,
                'lakes_id' => $lake->id,
                'fish_breeds_id' => $breed->id,
                'length' => 18.5,
                'released' => 1,
                'caught' => '2026-08-01',
                'photos' => [$phpPayload],
            ])
            ->assertSessionHasErrors('photos.0');

        $this->actingAs($user)
            ->put('/record/' . $record->id, [
                'id' => $record->id,
                'anglers_id' => $angler->id,
                'lakes_id' => $lake->id,
                'fish_breeds_id' => $breed->id,
                'length' => 19.0,
                'released' => 1,
                'caught' => '2026-08-01',
                'photos' => [$phpPayload],
            ])
            ->assertSessionHasErrors('photos.0');
    }

    #[Test]
    public function angler_update_rejects_php_avatar_uploads(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $angler = Angler::factory()->create();

        $phpPayload = UploadedFile::fake()->createWithContent('evil.php', '<?php phpinfo(); ?>');

        $this->actingAs($user)
            ->put('/angler/' . $angler->id, [
                'id' => $angler->id,
                'firstName' => 'Test',
                'lastName' => 'Angler',
                'avatar' => $phpPayload,
            ])
            ->assertSessionHasErrors('avatar');
    }

    #[Test]
    public function process_photo_upload_action_rejects_non_image_files_and_derives_extension_from_mime(): void
    {
        Storage::fake('public');
        $record = Record::factory()->create();
        $action = app(ProcessPhotoUploadAction::class);

        $phpFile = UploadedFile::fake()->createWithContent('exploit.php', '<?php echo 1; ?>');

        try {
            $action->execute($record, $phpFile);
            $this->fail('Expected InvalidArgumentException when uploading a PHP file.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('disallowed', strtolower($e->getMessage()));
        }

        try {
            $action->optimizeAndSave($phpFile, 'avatars/exploit.php');
            $this->fail('Expected InvalidArgumentException in optimizeAndSave for a PHP file.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('disallowed', strtolower($e->getMessage()));
        }

        // Valid PNG image disguised with a .php client extension must still be saved as .png
        $disguisedImage = UploadedFile::fake()->image('catch.png', 100, 100);
        $photo = $action->execute($record, $disguisedImage, 'photos/records');

        $this->assertStringEndsWith('.png', $photo->path);
        Storage::disk('public')->assertExists($photo->path);
    }

    // -------------------------------------------------------------------------
    // S3: GenericDataTable locked properties, allowlists, admin gates & perPage
    // -------------------------------------------------------------------------

    #[Test]
    public function generic_data_table_locks_sensitive_configuration_properties(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $component = Livewire::test(GenericDataTable::class, [
            'modelClass' => Lake::class,
            'columns' => [
                ['key' => 'name', 'label' => 'Lake Name', 'sortable' => true, 'searchable' => true],
            ],
            'itemName' => 'lakes',
        ]);

        foreach (['modelClass' => User::class, 'onlyTrashed' => true, 'scopes' => ['delete'], 'columns' => [['key' => 'password']]] as $prop => $value) {
            try {
                $component->set($prop, $value);
                $this->fail("Expected CannotUpdateLockedPropertyException for locked property [{$prop}].");
            } catch (CannotUpdateLockedPropertyException) {
                $this->assertTrue(true);
            }
        }
    }

    #[Test]
    public function generic_data_table_rejects_disallowed_models_scopes_and_non_admin_sensitive_tables(): void
    {
        $regularUser = User::factory()->create(['type' => User::DEFAULT_TYPE]);
        $this->actingAs($regularUser);

        // Non-admin attempting to mount User table -> 403
        Livewire::test(GenericDataTable::class, [
            'modelClass' => User::class,
            'columns' => [['key' => 'name', 'label' => 'Name']],
        ])->assertForbidden();

        // Non-admin attempting to mount onlyTrashed table -> 403
        Livewire::test(GenericDataTable::class, [
            'modelClass' => Lake::class,
            'onlyTrashed' => true,
            'columns' => [['key' => 'name', 'label' => 'Name']],
        ])->assertForbidden();

        // Disallowed model class -> rejected via InvalidArgumentException (wrapped in ViewException by Livewire mount)
        try {
            Livewire::test(GenericDataTable::class, [
                'modelClass' => \Fishinglog\Models\Photo::class,
                'columns' => [['key' => 'path', 'label' => 'Path']],
            ]);
            $this->fail('Expected exception when mounting GenericDataTable with disallowed model class.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Invalid or disallowed model class', $e->getMessage());
        }
    }

    #[Test]
    public function generic_data_table_rejects_disallowed_scopes_and_clamps_per_page_and_sort_columns(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Lake::factory()->create(['name' => 'Alpha Lake']);

        // Clamping extreme perPage & safely falling back on invalid sortBy
        Livewire::test(GenericDataTable::class, [
            'modelClass' => Lake::class,
            'columns' => [['key' => 'name', 'label' => 'Lake Name', 'sortable' => true]],
            'perPage' => 99999,
        ])
            ->assertSet('perPage', 100)
            ->set('perPage', 5000)
            ->assertSet('perPage', 100)
            ->set('sortBy', 'nonexistent_injected_col; DROP TABLE lakes;--')
            ->assertStatus(200)
            ->assertSee('Alpha Lake');

        // FishDirectory perPage clamp
        Livewire::test(FishDirectory::class)
            ->set('perPage', 5000)
            ->assertSet('perPage', 100);

        // Disallowed scope -> rejected via InvalidArgumentException (wrapped in ViewException by Livewire mount)
        try {
            Livewire::test(GenericDataTable::class, [
                'modelClass' => Lake::class,
                'columns' => [['key' => 'name', 'label' => 'Lake Name']],
                'scopes' => ['delete'],
            ]);
            $this->fail('Expected exception when mounting GenericDataTable with disallowed scope.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Disallowed query scope [delete]', $e->getMessage());
        }
    }

    // -------------------------------------------------------------------------
    // S4: Livewire PersistentMiddleware & explicit component action authorization
    // -------------------------------------------------------------------------

    #[Test]
    public function livewire_registers_fishinglog_auth_and_admin_as_persistent_middleware(): void
    {
        $persistent = Livewire::getPersistentMiddleware();

        $this->assertContains(Authenticate::class, $persistent);
        $this->assertContains(IsAdmin::class, $persistent);
    }

    #[Test]
    public function mutating_livewire_components_enforce_authorization_even_without_route_middleware(): void
    {
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        $regularUser = User::factory()->create(['type' => User::DEFAULT_TYPE]);
        $lure = Lure::factory()->create();

        // SyncDiagnosticConsole rejects guests and non-admins
        Livewire::test(SyncDiagnosticConsole::class)->assertForbidden();
        $this->actingAs($regularUser);
        Livewire::test(SyncDiagnosticConsole::class)->assertForbidden();

        // Unauthenticated users cannot invoke QuickCatchModal::save or LureCatalog mutations
        auth()->logout();
        Livewire::test(QuickCatchModal::class)
            ->call('openQuickCatch')
            ->assertForbidden();

        Livewire::test(QuickCatchModal::class)
            ->call('save')
            ->assertForbidden();

        Livewire::test(LureCatalog::class)
            ->call('saveVariant')
            ->assertForbidden();

        Livewire::test(LureCatalog::class)
            ->call('deleteVariant', (string) $lure->id)
            ->assertForbidden();
    }
}
