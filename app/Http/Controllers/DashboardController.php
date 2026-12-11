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

/**
 * Displays the main Dashboard with the 4 summary card metrics.
 * Person 3 can render these variables in resources/views/dashboard.blade.php.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $adminOrgIds = $user->adminOrganizationIds();

        // 1. Total campus items currently available to borrow
        $availableItemsCount = Item::where('status', ItemStatus::Available)->count();

        // 2. Pending incoming borrow requests waiting for this admin's approval (0 for regular members)
        $pendingApprovalsCount = $adminOrgIds->isEmpty()
            ? 0
            : BorrowRequest::where('status', BorrowStatus::Pending)
                ->whereHas('item', fn ($q) => $q->whereIn('organization_id', $adminOrgIds))
                ->count();

        // 3. Active borrowings (currently picked up / out on loan) involving this user
        $activeBorrowingsCount = BorrowRequest::where('borrower_id', $user->id)
            ->where('status', BorrowStatus::Borrowed)
            ->count();

        // 4. Open damage reports across campus inventory
        $openDamageReportsCount = DamageReport::where('status', DamageReportStatus::Open)->count();

        return view('dashboard', compact(
            'availableItemsCount',
            'pendingApprovalsCount',
            'activeBorrowingsCount',
            'openDamageReportsCount',
        ));
    }
}
