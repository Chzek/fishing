<?php

namespace Tests\Feature;
use PHPUnit\Framework\Attributes\Test;

use Fishinglog\Models\Angler;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function it_can_fetch_records_api_index()
    {
        $user = User::factory()->create();
        $record = Record::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/v1/records');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'caught', 'length', 'weight', 'released']
            ]
        ]);
    }

    #[Test]
    public function it_can_fetch_lakes_api_index()
    {
        $user = User::factory()->create();
        $lake = Lake::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/v1/lakes');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'latitude', 'longitude']
            ]
        ]);
    }

    #[Test]
    public function it_can_fetch_anglers_api_index()
    {
        $user = User::factory()->create();
        $angler = Angler::factory()->create();

        $response = $this->actingAs($user)->getJson('/api/v1/anglers');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'firstName', 'lastName', 'fullName']
            ]
        ]);
    }
}
