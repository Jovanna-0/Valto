<?php

namespace App\Http\Controllers;

use App\Enums\BorrowStatus;
use App\Enums\DamageReportStatus;
use App\Enums\ItemStatus;
use App\Models\BorrowRequest;
use App\Models\DamageReport;
use App\Models\Item;
use App\Services\BookingCalendarService;
use Illuminate\Http\Request;
use Illuminate\View\View;

// dashboard summary counts and calendar
class DashboardController extends Controller
{
    // GET /dashboard
    public function index(Request $request, BookingCalendarService $calendarService): View
    {
        $user = $request->user();
        $adminOrgIds = $user->adminOrganizationIds();
        $isOrgAdmin = $adminOrgIds->isNotEmpty();

        // available items count
        $availableItemsCount = Item::where('status', ItemStatus::Available)->count();

        // pending requests for orgs this user admins
        $pendingApprovalsCount = $adminOrgIds->isEmpty()
            ? 0
            : BorrowRequest::where('status', BorrowStatus::Pending)
                ->whereHas('item', fn ($q) => $q->whereIn('organization_id', $adminOrgIds))
                ->count();

        // user's active loans
        $activeBorrowingsCount = BorrowRequest::where('borrower_id', $user->id)
            ->where('status', BorrowStatus::Borrowed)
            ->count();

        // open damage reports count
        $openDamageReportsCount = DamageReport::where('status', DamageReportStatus::Open)->count();

        // build month calendar grid
        $calendar = $calendarService->build(
            $calendarService->resolveMonth($request->input('month')),
            $user
        );

        return view('dashboard', compact(
            'calendar',
            'isOrgAdmin',
            'availableItemsCount',
            'pendingApprovalsCount',
            'activeBorrowingsCount',
            'openDamageReportsCount',
        ));
    }
}
