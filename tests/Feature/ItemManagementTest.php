<?php

namespace Tests\Feature;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// Checks item creation, editing, deletion, S3 photo handling, and admin permissions.
class ItemManagementTest extends TestCase
{
    use RefreshDatabase;

    // Org admins can add items to their own organization with a photo upload.
    public function test_org_admin_can_create_item_with_s3_photo(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('s3');

        $himti = Organization::where('slug', 'himti')->firstOrFail();
        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();

        $response = $this->actingAs($himtiAdmin)->post(route('items.store'), [
            'organization_id' => $himti->id,
            'name' => 'Sony Mirrorless Camera',
            'category' => 'Photography',
            'description' => 'Camera for event documentation.',
            'location' => 'OK Room',
            'condition_notes' => 'Includes 2 batteries.',
            'photo' => UploadedFile::fake()->image('camera.jpg'),
        ]);

        $item = Item::where('name', 'Sony Mirrorless Camera')->firstOrFail();
        $response->assertRedirect(route('items.show', $item));
        $this->assertSame(ItemStatus::Available, $item->status);
        $this->assertNotNull($item->photo_path);
        Storage::disk('s3')->assertExists($item->photo_path);
    }

    // An admin from one org cannot create an item under a different org.
    public function test_org_admin_cannot_create_item_for_another_organization(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himti = Organization::where('slug', 'himti')->firstOrFail();
        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();

        $this->actingAs($kmbdAdmin)
            ->post(route('items.store'), [
                'organization_id' => $himti->id,
                'name' => 'Unauthorized Item',
                'category' => 'Audio',
            ])
            ->assertForbidden();
    }

    // Regular members are blocked from creating, editing, or deleting items.
    public function test_regular_member_cannot_create_update_or_delete_items(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himti = Organization::where('slug', 'himti')->firstOrFail();
        $himtiMember = User::where('email', 'member@himti.test')->firstOrFail();
        $item = $himti->items()->firstOrFail();

        $this->actingAs($himtiMember)->post(route('items.store'), [
            'organization_id' => $himti->id,
            'name' => 'Member Item',
            'category' => 'Audio',
        ])->assertForbidden();

        $this->actingAs($himtiMember)->put(route('items.update', $item), [
            'name' => 'Hacked Name',
            'category' => 'Audio',
        ])->assertForbidden();

        $this->actingAs($himtiMember)->delete(route('items.destroy', $item))
            ->assertForbidden();
    }

    // Uploading a new photo replaces the stored file and removes the old one.
    public function test_owning_admin_can_update_item_and_replace_photo(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('s3');

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $item = Organization::where('slug', 'himti')->firstOrFail()->items()->firstOrFail();

        $oldPath = UploadedFile::fake()->image('old.jpg')->store('items', 's3');
        $item->update(['photo_path' => $oldPath]);

        $this->actingAs($himtiAdmin)
            ->put(route('items.update', $item), [
                'name' => 'Updated PA System',
                'category' => 'Audio',
                'location' => 'OK Room Shelf 2',
                'photo' => UploadedFile::fake()->image('new.jpg'),
            ])
            ->assertRedirect(route('items.show', $item));

        $item->refresh();
        $this->assertSame('Updated PA System', $item->name);
        Storage::disk('s3')->assertMissing($oldPath);
        Storage::disk('s3')->assertExists($item->photo_path);
    }

    // Items that are currently borrowed cannot be deleted.
    public function test_owning_admin_cannot_delete_currently_borrowed_item(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $borrowedItem = Item::where('status', ItemStatus::Borrowed)->firstOrFail();

        $this->actingAs($himtiAdmin)
            ->delete(route('items.destroy', $borrowedItem))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('items', ['id' => $borrowedItem->id]);
    }
}
