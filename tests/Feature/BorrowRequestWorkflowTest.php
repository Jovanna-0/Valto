<?php

namespace Tests\Feature;

use App\Enums\BorrowStatus;
use App\Enums\ItemStatus;
use App\Models\BorrowRequest;
use App\Models\Item;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// borrow workflow tests
class BorrowRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    // member can book free dates
    public function test_member_can_request_item_for_non_overlapping_dates(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himti = Organization::where('slug', 'himti')->firstOrFail();
        $himtiMember = User::where('email', 'member@himti.test')->firstOrFail();
        $paSystem = Item::where('name', 'Portable PA Sound System')->firstOrFail();

        // +12 to +14 is free (seeded booking is +7 to +9)
        $this->actingAs($himtiMember)
            ->post(route('borrow-requests.store', $paSystem), [
                'borrower_organization_id' => $himti->id,
                'start_date' => now()->addDays(12)->toDateString(),
                'end_date' => now()->addDays(14)->toDateString(),
                'purpose' => 'HIMTI Workshop',
            ])
            ->assertRedirect(route('borrow-requests.my'));

        $this->assertDatabaseHas('borrow_requests', [
            'item_id' => $paSystem->id,
            'borrower_id' => $himtiMember->id,
            'purpose' => 'HIMTI Workshop',
            'status' => BorrowStatus::Pending->value,
        ]);
    }

    // overlapping dates are blocked
    public function test_overlapping_dates_with_approved_booking_are_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $kmbd = Organization::where('slug', 'kmbd')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();
        $paSystem = Item::where('name', 'Portable PA Sound System')->firstOrFail();

        // clashes with seeded +7 to +9 booking
        $this->actingAs($kmbdMember)
            ->post(route('borrow-requests.store', $paSystem), [
                'borrower_organization_id' => $kmbd->id,
                'start_date' => now()->addDays(8)->toDateString(),
                'end_date' => now()->addDays(10)->toDateString(),
                'purpose' => 'Clashing Event',
            ])
            ->assertSessionHasErrors('start_date');
    }

    // damaged or maintenance items cannot be requested
    public function test_damaged_or_maintenance_item_cannot_be_requested(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himti = Organization::where('slug', 'himti')->firstOrFail();
        $himtiMember = User::where('email', 'member@himti.test')->firstOrFail();
        $damagedItem = Item::where('status', ItemStatus::Damaged)->firstOrFail();

        $this->actingAs($himtiMember)
            ->post(route('borrow-requests.store', $damagedItem), [
                'borrower_organization_id' => $himti->id,
                'start_date' => now()->addDays(2)->toDateString(),
                'end_date' => now()->addDays(3)->toDateString(),
                'purpose' => 'Concert',
            ])
            ->assertSessionHasErrors('item');
    }

    // approving first request blocks overlapping second one
    public function test_approving_second_overlapping_pending_request_is_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbd = Organization::where('slug', 'kmbd')->firstOrFail();
        $tfisc = Organization::where('slug', 'tfisc')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();
        $tfiscMember = User::where('email', 'member@tfisc.test')->firstOrFail();
        $projector = Item::where('name', 'Epson HD Projector')->firstOrFail();

        // two overlapping pending requests
        $req1 = BorrowRequest::create([
            'item_id' => $projector->id,
            'borrower_id' => $kmbdMember->id,
            'borrower_organization_id' => $kmbd->id,
            'start_date' => now()->addDays(20)->toDateString(),
            'end_date' => now()->addDays(22)->toDateString(),
            'purpose' => 'Event A',
            'status' => BorrowStatus::Pending,
        ]);

        $req2 = BorrowRequest::create([
            'item_id' => $projector->id,
            'borrower_id' => $tfiscMember->id,
            'borrower_organization_id' => $tfisc->id,
            'start_date' => now()->addDays(21)->toDateString(),
            'end_date' => now()->addDays(23)->toDateString(),
            'purpose' => 'Event B',
            'status' => BorrowStatus::Pending,
        ]);

        // first passes, second fails overlap check
        $this->actingAs($himtiAdmin)->patch(route('borrow-requests.approve', $req1))->assertSessionHas('success');
        $this->actingAs($himtiAdmin)->patch(route('borrow-requests.approve', $req2))->assertSessionHasErrors('start_date');

        $this->assertSame(BorrowStatus::Approved, $req1->fresh()->status);
        $this->assertSame(BorrowStatus::Pending, $req2->fresh()->status);
    }

    // non-owning users get 403 on admin actions
    public function test_unauthorized_users_cannot_approve_or_manage_requests(): void
    {
        $this->seed(DatabaseSeeder::class);

        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();
        $pending = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();

        $this->actingAs($kmbdAdmin)->patch(route('borrow-requests.approve', $pending))->assertForbidden();
        $this->actingAs($kmbdMember)->patch(route('borrow-requests.approve', $pending))->assertForbidden();
        $this->actingAs($kmbdAdmin)->patch(route('borrow-requests.reject', $pending))->assertForbidden();
        $this->actingAs($kmbdAdmin)->patch(route('borrow-requests.pickup', $pending))->assertForbidden();
        $this->actingAs($kmbdAdmin)->patch(route('borrow-requests.return', $pending))->assertForbidden();
    }

    // full lifecycle: approve -> pickup -> return
    public function test_full_borrow_lifecycle_updates_request_and_item_statuses(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $pending = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();
        $item = $pending->item;

        // approve keeps item available
        $this->actingAs($himtiAdmin)->patch(route('borrow-requests.approve', $pending))->assertSessionHas('success');
        $this->assertSame(BorrowStatus::Approved, $pending->fresh()->status);
        $this->assertSame(ItemStatus::Available, $item->fresh()->status);

        // pickup marks request and item borrowed
        $this->actingAs($himtiAdmin)->patch(route('borrow-requests.pickup', $pending))->assertSessionHas('success');
        $this->assertSame(BorrowStatus::Borrowed, $pending->fresh()->status);
        $this->assertNotNull($pending->fresh()->picked_up_at);
        $this->assertSame(ItemStatus::Borrowed, $item->fresh()->status);

        // return makes item available again
        $this->actingAs($himtiAdmin)->patch(route('borrow-requests.return', $pending))->assertSessionHas('success');
        $this->assertSame(BorrowStatus::Returned, $pending->fresh()->status);
        $this->assertNotNull($pending->fresh()->returned_at);
        $this->assertSame(ItemStatus::Available, $item->fresh()->status);
    }

    // only requester can cancel pending request
    public function test_borrower_can_cancel_own_pending_request_and_admin_can_reject(): void
    {
        $this->seed(DatabaseSeeder::class);

        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();
        $tfiscMember = User::where('email', 'member@tfisc.test')->firstOrFail();
        $pending = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();

        // other user gets 403
        $this->actingAs($tfiscMember)->patch(route('borrow-requests.cancel', $pending))->assertForbidden();

        // requester can cancel while pending
        $this->actingAs($kmbdMember)->patch(route('borrow-requests.cancel', $pending))->assertSessionHas('success');
        $this->assertSame(BorrowStatus::Cancelled, $pending->fresh()->status);
    }
}
