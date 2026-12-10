<?php

namespace Tests\Feature;
use PHPUnit\Framework\Attributes\Test;

use Fishinglog\Models\Angler;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AnglerControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $angler;
    protected $user;

    public function setUp(): void
    {
        parent::setUp();
        $this->angler = Angler::factory()->create();
        $this->user = User::factory()->create();
    }

    #[Test]
    public function it_can_create_an_angler()
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->be($admin);

        $payload = [
            'firstName' => 'Arthur',
            'middleName' => 'Pendelton',
            'lastName' => 'Dent',
        ];

        $this->post('/angler', $payload);
        $this->assertDatabaseHas('anglers', [
            'firstName' => 'Arthur',
            'middleName' => 'Pendelton',
            'lastName' => 'Dent',
        ]);
    }

    #[Test]
    public function it_can_view_all_anglers()
    {
        $this->be($this->user);

        $response = $this->get('/angler');
        $response->assertSee($this->angler->lastName);
    }

    #[Test]
    public function it_can_view_an_angler()
    {
        $this->be($this->user);

        $response = $this->get('/angler/' . $this->angler->id);
        $response->assertSee($this->angler->lastName);
    }

    #[Test]
    public function it_can_update_an_angler_without_avatar()
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->be($admin);

        $response = $this->put('/angler/' . $this->angler->id, [
            'id' => $this->angler->id,
            'firstName' => 'Updated',
            'middleName' => $this->angler->middleName,
            'lastName' => $this->angler->lastName,
            'user_id' => $this->angler->user_id,
            'birthdate' => $this->angler->birthdate,
        ]);

        $response->assertRedirect('/angler/'.$this->angler->id);

        $this->assertDatabaseHas('anglers', [
            'id' => $this->angler->id,
            'firstName' => 'Updated',
        ]);
    }

    #[Test]
    public function it_can_view_angler_profile()
    {
        $this->be($this->user);

        \Fishinglog\Models\Record::factory()->create([
            'anglers_id' => $this->angler->id,
            'length' => 22.0,
            'weight' => 5.5,
        ]);

        $response = $this->get('/angler/' . $this->angler->id . '/profile');
        $response->assertStatus(200);
        $response->assertSeeText($this->angler->firstName);
        $response->assertSeeText($this->angler->lastName);
        $response->assertSeeText('Angler Catches Logbook');
        $response->assertViewHas('topTrophies');
        $response->assertViewHas('speciesPbs');
        $response->assertSee('Top 5 All-Time Trophies');
        $response->assertSee('Species Personal Bests (PB)');
        $response->assertDontSee('(Normalized Scoring)');
    }

    #[Test]
    public function it_can_create_an_angler_without_middle_name()
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->be($admin);

        $data = [
            'firstName' => 'Sammy',
            'middleName' => null,
            'lastName' => 'Smith',
        ];

        $response = $this->post('/angler', $data);

        $response->assertStatus(302);
        $this->assertDatabaseHas('anglers', [
            'firstName' => 'Sammy',
            'middleName' => null,
            'lastName' => 'Smith',
        ]);
        $angler = Angler::where('firstName', 'Sammy')->first();
        $this->assertEquals('Sammy Smith', $angler->fullName);
    }

    public function test_full_name_renders_middle_initial()
    {
        $angler = Angler::factory()->create([
            'firstName' => 'Geren',
            'middleName' => 'Perry',
            'lastName' => 'Mroczek',
        ]);

        $this->assertEquals('Geren P. Mroczek', $angler->fullName);
        $this->assertEquals('Mroczek, Geren P.', $angler->formalName);
    }

    #[Test]
    public function authenticated_user_can_view_create_angler_form()
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->be($admin);

        $response = $this->get('/angler/create');
        $response->assertStatus(200);
        $response->assertSee('Create Angler Profile');
        $response->assertSee('Profile Photo Avatar');
        $response->assertSee('angler-avatar-uploader');
    }

    #[Test]
    public function authenticated_user_can_view_edit_angler_form()
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->be($admin);

        $response = $this->get('/angler/' . $this->angler->id . '/edit');
        $response->assertStatus(200);
        $response->assertSee('Edit Angler Profile');
        $response->assertSee('Profile Photo Avatar');
        $response->assertSee('angler-avatar-uploader');
        $response->assertSee('Delete Angler Profile');
    }

    #[Test]
    public function authenticated_user_can_delete_an_angler()
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->be($admin);

        $angler = Angler::factory()->create();

        $response = $this->delete('/angler/' . $angler->id);
        $response->assertRedirect('/angler');

        $this->assertSoftDeleted('anglers', [
            'id' => $angler->id,
        ]);
    }
}

