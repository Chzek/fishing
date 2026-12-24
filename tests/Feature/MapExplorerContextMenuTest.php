<?php

namespace Tests\Feature;

use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MapExplorerContextMenuTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function map_explorer_renders_context_menu_with_create_lake_and_quick_catch_actions(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/map/explorer');

        $response->assertOk();
        $response->assertSee('explorer-context-menu', false);
        $response->assertSee('data-testid="map-context-menu"', false);
        $response->assertSee('data-testid="map-context-add-lake"', false);
        $response->assertSee('data-testid="map-context-quick-catch"', false);
        $response->assertSee('Add Lake Here');
        $response->assertSee('Log Catch Here');
        $response->assertSee('Right-click map to pin');
    }
}
