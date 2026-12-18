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

// Checks the base app setup: seeder, model helpers, policies, dashboard counts, register dropdown, and auth guards.
class FoundationTest extends TestCase
{
    use RefreshDatabase;

    // Seed data creates all organizations, users, items, borrow requests, and damage reports.
    public function test_database_seeder_populates_all_tables_and_relationships(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Organization::count());
        $this->assertSame(6, User::count());
        $this->assertSame(8, Item::count());
        $this->assertSame(4, BorrowRequest::count());
        $this->assertSame(2, DamageReport::count());

        // Check that member@himti.test belongs to both HIMTI and KMBD.
        $multiOrgMember = User::where('email', 'member@himti.test')->firstOrFail();
        $this->assertSame(2, $multiOrgMember->organizations()->count());
    }

    // Check isOverdue(), isBookable(), and blocksBorrowing() helper outputs.
    public function test_model_helpers_for_overdue_bookable_and_severity(): void
    {
        $this->seed(DatabaseSeeder::class);

        // The seeded borrowed request ended 2 days ago, so only it should be overdue.
        $borrowed = BorrowRequest::where('status', BorrowStatus::Borrowed)->firstOrFail();
        $returned = BorrowRequest::where('status', BorrowStatus::Returned)->firstOrFail();
        $pending = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();

        $this->assertTrue($borrowed->isOverdue());
        $this->assertFalse($returned->isOverdue());
        $this->assertFalse($pending->isOverdue());

        // Available and borrowed items can be booked for future dates; maintenance and damaged items cannot.
        $this->assertTrue(Item::where('status', ItemStatus::Available)->firstOrFail()->isBookable());
        $this->assertTrue(Item::where('status', ItemStatus::Borrowed)->firstOrFail()->isBookable());
        $this->assertFalse(Item::where('status', ItemStatus::Maintenance)->firstOrFail()->isBookable());
        $this->assertFalse(Item::where('status', ItemStatus::Damaged)->firstOrFail()->isBookable());

        // Moderate and severe damage block borrowing; minor does not.
        $this->assertFalse(DamageSeverity::Minor->blocksBorrowing());
        $this->assertTrue(DamageSeverity::Moderate->blocksBorrowing());
        $this->assertTrue(DamageSeverity::Severe->blocksBorrowing());
    }

    // Only an item's owning org admin can edit or delete it.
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

        // Regular members cannot manage items.
        $this->assertFalse($himtiMember->can('create', Item::class));
        $this->assertFalse($himtiMember->can('update', $himtiItem));
        $this->assertFalse($himtiMember->can('delete', $himtiItem));

        // Admins from another org can create their own items, but cannot edit or delete HIMTI's item.
        $this->assertTrue($kmbdAdmin->can('create', Item::class));
        $this->assertFalse($kmbdAdmin->can('update', $himtiItem));
        $this->assertFalse($kmbdAdmin->can('delete', $himtiItem));
    }

    // Only the owning org admin can approve/manage requests, and only the requester can cancel while pending.
    public function test_borrow_request_policy_enforces_approver_and_cancel_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();
        $tfiscMember = User::where('email', 'member@tfisc.test')->firstOrFail();

        $pendingRequest = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();
        $approvedRequest = BorrowRequest::where('status', BorrowStatus::Approved)->firstOrFail();

        // HIMTI admin owns the requested items, so all four admin actions are allowed.
        $this->assertTrue($himtiAdmin->can('approve', $pendingRequest));
        $this->assertTrue($himtiAdmin->can('reject', $pendingRequest));
        $this->assertTrue($himtiAdmin->can('markPickedUp', $approvedRequest));
        $this->assertTrue($himtiAdmin->can('confirmReturn', $approvedRequest));

        // Other org admins and members cannot approve.
        $this->assertFalse($kmbdAdmin->can('approve', $pendingRequest));
        $this->assertFalse($kmbdMember->can('approve', $pendingRequest));

        // Only the original borrower can cancel, and only while still pending.
        $this->assertTrue($kmbdMember->can('cancel', $pendingRequest));
        $this->assertFalse($tfiscMember->can('cancel', $pendingRequest));
        $this->assertFalse($tfiscMember->can('cancel', $approvedRequest));
    }

    // Only the item owner's org admin can resolve a damage report.
    public function test_damage_report_policy_enforces_owning_org_admin_resolution(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();

        $kmbdReport = DamageReport::where('severity', DamageSeverity::Moderate)->firstOrFail();

        $this->assertTrue($kmbdMember->can('create', DamageReport::class));
        $this->assertTrue($kmbdAdmin->can('resolve', $kmbdReport));
        $this->assertFalse($kmbdMember->can('resolve', $kmbdReport));
        $this->assertFalse($himtiAdmin->can('resolve', $kmbdReport));
    }

    // The register page displays all seeded campus organizations in its dropdown.
    public function test_register_page_lists_seeded_organizations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('HIMTI');
        $response->assertSee('KMBD');
        $response->assertSee('TFISC');
    }

    // Dashboard passes the right summary counts for both an org admin and a regular member.
    public function test_dashboard_returns_summary_counts_for_admin_and_member(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();

        // HIMTI admin sees 5 available items, 1 pending approval, 0 personal borrowings, and 2 open damage reports.
        $this->actingAs($himtiAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pending approvals')
            ->assertSee('HIMTI')
            ->assertViewHas('isOrgAdmin', true)
            ->assertViewHas('availableItemsCount', 5)
            ->assertViewHas('pendingApprovalsCount', 1)
            ->assertViewHas('activeBorrowingsCount', 0)
            ->assertViewHas('openDamageReportsCount', 2);

        // KMBD member is not an admin (pending approvals card is hidden) and has 1 active borrowed item.
        $this->actingAs($kmbdMember)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pending approvals')
            ->assertSee('KMBD')
            ->assertViewHas('isOrgAdmin', false)
            ->assertViewHas('pendingApprovalsCount', 0)
            ->assertViewHas('activeBorrowingsCount', 1);

        // Quick-reporting damage from an item page pre-selects that item on the damage reports page.
        $item = Item::firstOrFail();
        $this->actingAs($kmbdMember)
            ->get(route('damage-reports.index', ['item_id' => $item->id]))
            ->assertOk()
            ->assertViewHas('preselectedItemId', $item->id);
    }

    // Guests trying to visit app pages are redirected to login.
    public function test_core_routes_require_authentication(): void
    {
        $this->get(route('items.index'))->assertRedirect(route('login'));
        $this->get(route('borrow-requests.my'))->assertRedirect(route('login'));
        $this->get(route('borrow-requests.incoming'))->assertRedirect(route('login'));
        $this->get(route('damage-reports.index'))->assertRedirect(route('login'));
    }
}
