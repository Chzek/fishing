<?php

namespace Tests\Feature\Policies;

use Fishinglog\Models\Angler;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Lure;
use Fishinglog\Models\Photo;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthorizationPoliciesTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function angler_policy_enforces_admin_and_owner_boundaries(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $owner = User::factory()->create(['type' => 'default']);
        $other = User::factory()->create(['type' => 'default']);

        $ownedAngler = Angler::factory()->create(['user_id' => $owner->id]);
        $unlinkedAngler = Angler::factory()->create(['user_id' => null]);

        // create & delete: admin only
        $this->assertTrue($admin->can('create', Angler::class));
        $this->assertFalse($owner->can('create', Angler::class));
        $this->assertTrue($admin->can('delete', $ownedAngler));
        $this->assertFalse($owner->can('delete', $ownedAngler));
        $this->assertFalse($other->can('delete', $ownedAngler));

        // update: admin or linked owner only
        $this->assertTrue($admin->can('update', $ownedAngler));
        $this->assertTrue($admin->can('update', $unlinkedAngler));
        $this->assertTrue($owner->can('update', $ownedAngler));
        $this->assertFalse($owner->can('update', $unlinkedAngler));
        $this->assertFalse($other->can('update', $ownedAngler));
    }

    #[Test]
    public function expedition_lake_lure_and_fish_breed_policies_enforce_catalog_permissions(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $member = User::factory()->create(['type' => 'default']);

        $expedition = Expedition::factory()->create();
        $lake = Lake::factory()->create();
        $lure = Lure::factory()->create();
        $breed = FishBreed::factory()->create();

        // Expedition: any auth user can create; admin-only update/delete
        $this->assertTrue($member->can('create', Expedition::class));
        $this->assertTrue($admin->can('update', $expedition));
        $this->assertTrue($admin->can('delete', $expedition));
        $this->assertFalse($member->can('update', $expedition));
        $this->assertFalse($member->can('delete', $expedition));

        // Lake: any auth user can create; admin-only update/delete
        $this->assertTrue($member->can('create', Lake::class));
        $this->assertTrue($admin->can('update', $lake));
        $this->assertTrue($admin->can('delete', $lake));
        $this->assertFalse($member->can('update', $lake));
        $this->assertFalse($member->can('delete', $lake));

        // Lure: any auth user can create; admin-only update/delete/importCatalog
        $this->assertTrue($member->can('create', Lure::class));
        $this->assertTrue($admin->can('update', $lure));
        $this->assertTrue($admin->can('delete', $lure));
        $this->assertTrue($admin->can('importCatalog', Lure::class));
        $this->assertFalse($member->can('update', $lure));
        $this->assertFalse($member->can('delete', $lure));
        $this->assertFalse($member->can('importCatalog', Lure::class));

        // FishBreed: admin-only create/update/delete
        $this->assertTrue($admin->can('create', FishBreed::class));
        $this->assertTrue($admin->can('update', $breed));
        $this->assertTrue($admin->can('delete', $breed));
        $this->assertFalse($member->can('create', FishBreed::class));
        $this->assertFalse($member->can('update', $breed));
        $this->assertFalse($member->can('delete', $breed));
    }

    #[Test]
    public function record_policy_allows_admin_and_catching_angler_owner_only(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $owner = User::factory()->create(['type' => 'default']);
        $other = User::factory()->create(['type' => 'default']);
        $unlinked = User::factory()->create(['type' => 'default']);

        $ownerAngler = Angler::factory()->create(['user_id' => $owner->id]);
        Angler::factory()->create(['user_id' => $other->id]);

        $record = Record::factory()->create(['anglers_id' => $ownerAngler->id]);

        $this->assertTrue($unlinked->can('create', Record::class));
        $this->assertTrue($admin->can('update', $record));
        $this->assertTrue($admin->can('delete', $record));
        $this->assertTrue($owner->can('update', $record));
        $this->assertTrue($owner->can('delete', $record));
        $this->assertFalse($other->can('update', $record));
        $this->assertFalse($other->can('delete', $record));
        $this->assertFalse($unlinked->can('update', $record));
        $this->assertFalse($unlinked->can('delete', $record));
    }

    #[Test]
    public function photo_policy_authorizes_admin_uploader_record_owner_and_angler_owner(): void
    {
        $admin = User::factory()->create(['type' => 'admin']);
        $uploader = User::factory()->create(['type' => 'default']);
        $catchOwner = User::factory()->create(['type' => 'default']);
        $other = User::factory()->create(['type' => 'default']);

        $catchAngler = Angler::factory()->create(['user_id' => $catchOwner->id]);
        Angler::factory()->create(['user_id' => $other->id]);

        $record = Record::factory()->create(['anglers_id' => $catchAngler->id]);
        $expedition = Expedition::factory()->create();

        $recordPhoto = Photo::create([
            'photoable_type' => Record::class,
            'photoable_id' => $record->id,
            'path' => 'photos/records/test.jpg',
            'user_id' => $uploader->id,
        ]);

        $anglerPhoto = Photo::create([
            'photoable_type' => Angler::class,
            'photoable_id' => $catchAngler->id,
            'path' => 'photos/anglers/test.jpg',
            'user_id' => null,
        ]);

        $expeditionPhoto = Photo::create([
            'photoable_type' => Expedition::class,
            'photoable_id' => $expedition->id,
            'path' => 'photos/expeditions/test.jpg',
            'user_id' => null,
        ]);

        // create: any authenticated user
        $this->assertTrue($other->can('create', Photo::class));

        // Record photo: admin, uploader, and catch owner allowed; unrelated user denied
        $this->assertTrue($admin->can('update', $recordPhoto));
        $this->assertTrue($uploader->can('update', $recordPhoto));
        $this->assertTrue($catchOwner->can('update', $recordPhoto));
        $this->assertTrue($catchOwner->can('delete', $recordPhoto));
        $this->assertFalse($other->can('update', $recordPhoto));
        $this->assertFalse($other->can('delete', $recordPhoto));

        // Angler photo: linked angler owner allowed; unrelated user denied
        $this->assertTrue($catchOwner->can('update', $anglerPhoto));
        $this->assertFalse($other->can('update', $anglerPhoto));

        // Unowned expedition photo: admin allowed; non-admin denied
        $this->assertTrue($admin->can('delete', $expeditionPhoto));
        $this->assertFalse($catchOwner->can('delete', $expeditionPhoto));
    }
}
