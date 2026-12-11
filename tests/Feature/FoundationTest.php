<?php

namespace Tests\Feature;

use App\Enums\BorrowStatus;
use App\Enums\DamageSeverity;
use App\Enums\ItemStatus;
use App\Models\BorrowRequest;
use App\Models\DamageReport;
use App\Models\Item;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Verifies Person 1's entire foundation: seeder, models, helpers, policies, dashboard, and auth routes.
class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_all_tables_and_relationships(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Organization::count());
        $this->assertSame(6, User::count());
        $this->assertSame(8, Item::count());
        $this->assertSame(4, BorrowRequest::count());
        $this->assertSame(2, DamageReport::count());

        // Multi-org test user (member@himti.test belongs to both HIMTI and KMBD)
        $multiOrgMember = User::where('email', 'member@himti.test')->firstOrFail();
        $this->assertSame(2, $multiOrgMember->organizations()->count());
    }

    public function test_model_helpers_for_overdue_bookable_and_severity(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Overdue check: seeded Borrowed request ended 2 days ago
        $borrowed = BorrowRequest::where('status', BorrowStatus::Borrowed)->firstOrFail();
        $returned = BorrowRequest::where('status', BorrowStatus::Returned)->firstOrFail();
        $pending = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();

        $this->assertTrue($borrowed->isOverdue());
        $this->assertFalse($returned->isOverdue());
        $this->assertFalse($pending->isOverdue());

        // Bookable check: available & borrowed can be booked for future dates; maintenance & damaged cannot
        $this->assertTrue(Item::where('status', ItemStatus::Available)->firstOrFail()->isBookable());
        $this->assertTrue(Item::where('status', ItemStatus::Borrowed)->firstOrFail()->isBookable());
        $this->assertFalse(Item::where('status', ItemStatus::Maintenance)->firstOrFail()->isBookable());
        $this->assertFalse(Item::where('status', ItemStatus::Damaged)->firstOrFail()->isBookable());

        // Damage severity auto-maintenance rule
        $this->assertFalse(DamageSeverity::Minor->blocksBorrowing());
        $this->assertTrue(DamageSeverity::Moderate->blocksBorrowing());
        $this->assertTrue(DamageSeverity::Severe->blocksBorrowing());
    }

    public function test_item_policy_enforces_owning_org_admin_only(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $himtiMember = User::where('email', 'member@himti.test')->firstOrFail();
        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();

        $himtiItem = Organization::where('slug', 'himti')->firstOrFail()->items()->firstOrFail();

        $this->assertTrue($himtiAdmin->can('create', Item::class));
        $this->assertTrue($himtiAdmin->can('update', $himtiItem));
        $this->assertTrue($himtiAdmin->can('delete', $himtiItem));

        // Regular member cannot create/update/delete
        $this->assertFalse($himtiMember->can('create', Item::class));
        $this->assertFalse($himtiMember->can('update', $himtiItem));
        $this->assertFalse($himtiMember->can('delete', $himtiItem));

        // Admin of a DIFFERENT org cannot edit/delete HIMTI's item
        $this->assertTrue($kmbdAdmin->can('create', Item::class));
        $this->assertFalse($kmbdAdmin->can('update', $himtiItem));
        $this->assertFalse($kmbdAdmin->can('delete', $himtiItem));
    }

    public function test_borrow_request_policy_enforces_approver_and_cancel_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();
        $tfiscMember = User::where('email', 'member@tfisc.test')->firstOrFail();

        // Seeded Pending request: KMBD member requesting HIMTI's projector
        $pendingRequest = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();
        // Seeded Approved request: TFISC member borrowing HIMTI's PA system
        $approvedRequest = BorrowRequest::where('status', BorrowStatus::Approved)->firstOrFail();

        // Only owning org's admin (HIMTI Admin) can approve/reject/pickup/return
        $this->assertTrue($himtiAdmin->can('approve', $pendingRequest));
        $this->assertTrue($himtiAdmin->can('reject', $pendingRequest));
        $this->assertTrue($himtiAdmin->can('markPickedUp', $approvedRequest));
        $this->assertTrue($himtiAdmin->can('confirmReturn', $approvedRequest));

        // Other org's admin & borrowers cannot approve
        $this->assertFalse($kmbdAdmin->can('approve', $pendingRequest));
        $this->assertFalse($kmbdMember->can('approve', $pendingRequest));

        // Borrower can cancel their own pending request, but not someone else's or an already-approved one
        $this->assertTrue($kmbdMember->can('cancel', $pendingRequest));
        $this->assertFalse($tfiscMember->can('cancel', $pendingRequest));
        $this->assertFalse($tfiscMember->can('cancel', $approvedRequest));
    }

    public function test_damage_report_policy_enforces_owning_org_admin_resolution(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();

        // Seeded Moderate report on KMBD's Wireless Microphone Pair
        $kmbdReport = DamageReport::where('severity', DamageSeverity::Moderate)->firstOrFail();

        $this->assertTrue($kmbdMember->can('create', DamageReport::class));
        $this->assertTrue($kmbdAdmin->can('resolve', $kmbdReport));
        $this->assertFalse($kmbdMember->can('resolve', $kmbdReport));
        $this->assertFalse($himtiAdmin->can('resolve', $kmbdReport));
    }

    public function test_register_page_lists_seeded_organizations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('HIMTI');
        $response->assertSee('KMBD');
        $response->assertSee('TFISC');
    }

    public function test_dashboard_returns_summary_counts_for_admin_and_member(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();

        // HIMTI Admin sees 5 available items, 1 pending approval for HIMTI, 0 personal active borrowings, 2 open damage reports
        $this->actingAs($himtiAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('availableItemsCount', 5)
            ->assertViewHas('pendingApprovalsCount', 1)
            ->assertViewHas('activeBorrowingsCount', 0)
            ->assertViewHas('openDamageReportsCount', 2);

        // KMBD Member sees 0 pending approvals (not an admin) and 1 active borrowing (walkie-talkies)
        $this->actingAs($kmbdMember)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('pendingApprovalsCount', 0)
            ->assertViewHas('activeBorrowingsCount', 1);
    }

    public function test_core_routes_require_authentication(): void
    {
        $this->get(route('items.index'))->assertRedirect(route('login'));
        $this->get(route('borrow-requests.my'))->assertRedirect(route('login'));
        $this->get(route('borrow-requests.incoming'))->assertRedirect(route('login'));
        $this->get(route('damage-reports.index'))->assertRedirect(route('login'));
    }
}
