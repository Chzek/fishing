<?php

namespace Tests\Feature;

use Fishinglog\Models\FishBreed;
use Fishinglog\Models\FishFamily;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FishBreedCrudTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function admin_can_view_create_form_and_store_fish_breed_with_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['type' => 'admin']);
        $family = FishFamily::factory()->create();

        $this->actingAs($admin)
            ->get('/fish/breed/create')
            ->assertStatus(200);

        $response = $this->actingAs($admin)->post('/fish/breed', [
            'name' => 'Golden Walleye Test',
            'fish_families_id' => $family->id,
            'avatar' => UploadedFile::fake()->image('avatar.png', 200, 200),
            'image' => UploadedFile::fake()->image('profile.jpg', 800, 600),
        ]);

        $response->assertRedirect('/fish');

        $breed = FishBreed::where('name', 'Golden Walleye Test')->first();
        $this->assertNotNull($breed);
        $this->assertSame($family->id, $breed->fish_families_id);
        $this->assertNotNull($breed->avatar);
        $this->assertNotNull($breed->image);
        Storage::disk('public')->assertExists('fish/avatars/' . $breed->avatar);
        Storage::disk('public')->assertExists('fish/' . $breed->image);

        // Clean up legacy public/images mirror written by syncToLegacyPublic
        @unlink(public_path('images/' . $breed->image));
    }

    #[Test]
    public function admin_can_edit_and_update_fish_breed_with_new_images(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['type' => 'admin']);
        $family1 = FishFamily::factory()->create();
        $family2 = FishFamily::factory()->create();
        $breed = FishBreed::factory()->create([
            'name' => 'Original Trout',
            'fish_families_id' => $family1->id,
        ]);

        $this->actingAs($admin)
            ->get("/fish/breed/{$breed->id}/edit")
            ->assertStatus(200);

        $response = $this->actingAs($admin)->put("/fish/breed/{$breed->id}", [
            'name' => 'Renamed Trout',
            'fish_families_id' => $family2->id,
            'avatar' => UploadedFile::fake()->image('new-avatar.webp', 150, 150),
            'image' => UploadedFile::fake()->image('new-profile.png', 640, 480),
        ]);

        $response->assertRedirect('/fish/' . $breed->id);

        $breed->refresh();
        $this->assertSame('Renamed Trout', $breed->name);
        $this->assertSame($family2->id, $breed->fish_families_id);
        Storage::disk('public')->assertExists('fish/avatars/' . $breed->avatar);
        Storage::disk('public')->assertExists('fish/' . $breed->image);

        // Clean up legacy public/images mirror written by syncToLegacyPublic
        @unlink(public_path('images/' . $breed->image));
    }

    #[Test]
    public function non_admin_is_forbidden_from_creating_or_updating_fish_breeds(): void
    {
        $member = User::factory()->create(['type' => 'default']);
        $family = FishFamily::factory()->create();
        $breed = FishBreed::factory()->create(['fish_families_id' => $family->id]);

        $this->actingAs($member)->get('/fish/breed/create')->assertForbidden();
        $this->actingAs($member)->post('/fish/breed', [
            'name' => 'Unauthorized Fish',
            'fish_families_id' => $family->id,
        ])->assertForbidden();

        $this->actingAs($member)->get("/fish/breed/{$breed->id}/edit")->assertForbidden();
        $this->actingAs($member)->put("/fish/breed/{$breed->id}", [
            'name' => 'Hijacked Fish',
            'fish_families_id' => $family->id,
        ])->assertForbidden();
    }

    #[Test]
    public function store_rejects_missing_name_or_svg_uploads(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $family = FishFamily::factory()->create();

        $this->actingAs($admin)
            ->post('/fish/breed', [
                'name' => '',
                'fish_families_id' => $family->id,
                'image' => UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml'),
            ])
            ->assertSessionHasErrors(['name', 'image']);
    }
}
