<?php

namespace Tests\Feature;

use Fishinglog\Models\Angler;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PostControllerTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function authenticated_user_can_view_create_post_form_for_expedition(): void
    {
        $user = User::factory()->create();
        $expedition = Expedition::factory()->create();

        $this->actingAs($user)
            ->get('/post/create?expeditions_id=' . $expedition->id)
            ->assertStatus(200)
            ->assertViewHas('expedition', fn ($e) => $e?->id === $expedition->id);
    }

    #[Test]
    public function linked_user_can_store_expedition_post(): void
    {
        $user = User::factory()->create();
        $angler = Angler::factory()->create(['user_id' => $user->id]);
        $expedition = Expedition::factory()->create();

        $this->actingAs($user)
            ->from('/expedition/' . $expedition->id)
            ->post('/post', [
                'date' => '2026-09-26',
                'description' => 'Big walleye evening bite on North Bay.',
                'expeditions_id' => $expedition->id,
            ])
            ->assertRedirect('/expedition/' . $expedition->id);

        $this->assertDatabaseHas('posts', [
            'expeditions_id' => $expedition->id,
            'anglers_id' => $angler->id,
            'description' => 'Big walleye evening bite on North Bay.',
        ]);
    }

    #[Test]
    public function store_throws_model_not_found_if_user_has_no_angler(): void
    {
        $user = User::factory()->create();
        $expedition = Expedition::factory()->create();

        $this->actingAs($user)
            ->post('/post', [
                'date' => '2026-09-26',
                'description' => 'Test post description',
                'expeditions_id' => $expedition->id,
            ])
            ->assertStatus(404);
    }
}
