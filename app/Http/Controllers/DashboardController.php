<?php

namespace App\Http\Controllers;

use App\Enums\BorrowStatus;
use App\Enums\DamageReportStatus;
use App\Enums\ItemStatus;
use App\Models\BorrowRequest;
use App\Models\DamageReport;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Loads the four summary card counts shown on the dashboard page.
class DashboardController extends Controller
{
    // GET /dashboard: count available items, pending approvals, active borrowings, and open damage reports.
    public function index(Request $request): View
    {
        $user = $request->user();
        $adminOrgIds = $user->adminOrganizationIds();

        // Count all campus items currently marked available.
        $availableItemsCount = Item::where('status', ItemStatus::Available)->count();

        // Count pending requests waiting on organizations this user administers (0 for regular members).
        $pendingApprovalsCount = $adminOrgIds->isEmpty()
            ? 0
            : BorrowRequest::where('status', BorrowStatus::Pending)
                ->whereHas('item', fn ($q) => $q->whereIn('organization_id', $adminOrgIds))
                ->count();

        // Count items currently out on loan to this user.
        $activeBorrowingsCount = BorrowRequest::where('borrower_id', $user->id)
            ->where('status', BorrowStatus::Borrowed)
            ->count();

        // Count all unresolved damage reports across the catalog.
        $openDamageReportsCount = DamageReport::where('status', DamageReportStatus::Open)->count();

        return view('dashboard', compact(
            'availableItemsCount',
            'pendingApprovalsCount',
            'activeBorrowingsCount',
            'openDamageReportsCount',
        ));
    }
}
