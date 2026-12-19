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

// base setup tests: seeder, helpers, policies, dashboard, auth
class FoundationTest extends TestCase
{
    use RefreshDatabase;

    // seeder fills all tables
    public function test_database_seeder_populates_all_tables_and_relationships(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Organization::count());
        $this->assertSame(6, User::count());
        $this->assertSame(8, Item::count());
        $this->assertSame(4, BorrowRequest::count());
        $this->assertSame(2, DamageReport::count());

        // member@himti.test belongs to both HIMTI and KMBD
        $multiOrgMember = User::where('email', 'member@himti.test')->firstOrFail();
        $this->assertSame(2, $multiOrgMember->organizations()->count());
    }

    // test isOverdue, isBookable, blocksBorrowing
    public function test_model_helpers_for_overdue_bookable_and_severity(): void
    {
        $this->seed(DatabaseSeeder::class);

        // only the overdue borrowed request returns true
        $borrowed = BorrowRequest::where('status', BorrowStatus::Borrowed)->firstOrFail();
        $returned = BorrowRequest::where('status', BorrowStatus::Returned)->firstOrFail();
        $pending = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();

        $this->assertTrue($borrowed->isOverdue());
        $this->assertFalse($returned->isOverdue());
        $this->assertFalse($pending->isOverdue());

        // available/borrowed are bookable; maintenance/damaged are not
        $this->assertTrue(Item::where('status', ItemStatus::Available)->firstOrFail()->isBookable());
        $this->assertTrue(Item::where('status', ItemStatus::Borrowed)->firstOrFail()->isBookable());
        $this->assertFalse(Item::where('status', ItemStatus::Maintenance)->firstOrFail()->isBookable());
        $this->assertFalse(Item::where('status', ItemStatus::Damaged)->firstOrFail()->isBookable());

        // moderate and severe block borrowing
        $this->assertFalse(DamageSeverity::Minor->blocksBorrowing());
        $this->assertTrue(DamageSeverity::Moderate->blocksBorrowing());
        $this->assertTrue(DamageSeverity::Severe->blocksBorrowing());
    }

    // item policy: owning org admin only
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

        // members cannot manage items
        $this->assertFalse($himtiMember->can('create', Item::class));
        $this->assertFalse($himtiMember->can('update', $himtiItem));
        $this->assertFalse($himtiMember->can('delete', $himtiItem));

        // other org admins cannot edit HIMTI items
        $this->assertTrue($kmbdAdmin->can('create', Item::class));
        $this->assertFalse($kmbdAdmin->can('update', $himtiItem));
        $this->assertFalse($kmbdAdmin->can('delete', $himtiItem));
    }

    // borrow policy: approver and cancel rules
    public function test_borrow_request_policy_enforces_approver_and_cancel_rules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();
        $tfiscMember = User::where('email', 'member@tfisc.test')->firstOrFail();

        $pendingRequest = BorrowRequest::where('status', BorrowStatus::Pending)->firstOrFail();
        $approvedRequest = BorrowRequest::where('status', BorrowStatus::Approved)->firstOrFail();

        // HIMTI admin can manage HIMTI item requests
        $this->assertTrue($himtiAdmin->can('approve', $pendingRequest));
        $this->assertTrue($himtiAdmin->can('reject', $pendingRequest));
        $this->assertTrue($himtiAdmin->can('markPickedUp', $approvedRequest));
        $this->assertTrue($himtiAdmin->can('confirmReturn', $approvedRequest));

        // other admins and members cannot approve
        $this->assertFalse($kmbdAdmin->can('approve', $pendingRequest));
        $this->assertFalse($kmbdMember->can('approve', $pendingRequest));

        // only requester can cancel while pending
        $this->assertTrue($kmbdMember->can('cancel', $pendingRequest));
        $this->assertFalse($tfiscMember->can('cancel', $pendingRequest));
        $this->assertFalse($tfiscMember->can('cancel', $approvedRequest));
    }

    // damage report policy: owning org admin resolves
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

    // register page lists all seeded orgs
    public function test_register_page_lists_seeded_organizations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('HIMTI');
        $response->assertSee('KMBD');
        $response->assertSee('TFISC');
    }

    // dashboard counts and quick damage link
    public function test_dashboard_returns_summary_counts_for_admin_and_member(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();

        // admin sees all 4 cards including pending approvals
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

        // member does not see pending approvals card
        $this->actingAs($kmbdMember)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Pending approvals')
            ->assertSee('KMBD')
            ->assertViewHas('isOrgAdmin', false)
            ->assertViewHas('pendingApprovalsCount', 0)
            ->assertViewHas('activeBorrowingsCount', 1);

        // item_id query pre-selects item on damage reports page
        $item = Item::firstOrFail();
        $this->actingAs($kmbdMember)
            ->get(route('damage-reports.index', ['item_id' => $item->id]))
            ->assertOk()
            ->assertViewHas('preselectedItemId', $item->id);
    }

    // guests redirect to login
    public function test_core_routes_require_authentication(): void
    {
        $this->get(route('items.index'))->assertRedirect(route('login'));
        $this->get(route('borrow-requests.my'))->assertRedirect(route('login'));
        $this->get(route('borrow-requests.incoming'))->assertRedirect(route('login'));
        $this->get(route('damage-reports.index'))->assertRedirect(route('login'));
    }
}
