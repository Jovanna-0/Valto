<?php

namespace App\Http\Controllers;

use App\Enums\BorrowStatus;
use App\Enums\DamageReportStatus;
use App\Enums\DamageSeverity;
use App\Models\BorrowRequest;
use App\Models\DamageReport;
use App\Models\Item;
use App\Services\DamageReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Connects damage report routes to DamageReportService and DamageReportPolicy.
class DamageReportController extends Controller
{
    public function __construct(
        private readonly DamageReportService $damageReportService,
    ) {}

    // GET /damage-reports: show the report form and the list of open and resolved reports.
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', DamageReport::class);

        // Load reports with related item, borrow record, reporter, and resolver.
        $reports = DamageReport::with(['item.organization', 'borrowRequest', 'reporter', 'resolver'])
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Load dropdown options for the report form and status filter.
        $items = Item::with('organization')->orderBy('name')->get();
        $borrowRequests = BorrowRequest::with(['item', 'borrowerOrganization'])
            ->whereIn('status', [BorrowStatus::Borrowed, BorrowStatus::Returned])
            ->latest()
            ->limit(50)
            ->get();
        $severities = DamageSeverity::cases();
        $statuses = DamageReportStatus::cases();
        $preselectedItemId = $request->integer('item_id') ?: null;

        return view('damage-reports.index', compact(
            'reports',
            'items',
            'borrowRequests',
            'severities',
            'statuses',
            'preselectedItemId',
        ));
    }

    // POST /damage-reports: validate input, save the report, and warn if upcoming bookings are affected.
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', DamageReport::class);

        // Validate form fields; photo is capped at 3 MB for Vercel's upload limit.
        $validated = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'borrow_request_id' => ['nullable', 'integer', 'exists:borrow_requests,id'],
            'severity' => ['required', Rule::enum(DamageSeverity::class)],
            'description' => ['required', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        // Save the report, upload the photo, and update item status if needed.
        $report = $this->damageReportService->createReport(
            $request->user(),
            $validated,
            $request->file('photo')
        );

        $redirect = redirect()
            ->route('damage-reports.index')
            ->with('success', 'Damage report submitted.');

        // Flash a warning if moderate or severe damage affects future approved bookings.
        if ($report->severity->blocksBorrowing()) {
            $affectedCount = $report->item->borrowRequests()
                ->where('status', BorrowStatus::Approved)
                ->whereDate('end_date', '>=', today())
                ->count();

            if ($affectedCount > 0) {
                $redirect->with(
                    'warning',
                    "Note: This item has {$affectedCount} upcoming approved booking(s) that may need to be rescheduled."
                );
            }
        }

        return $redirect;
    }

    // PATCH /damage-reports/{damageReport}/resolve: owning org admin marks a report as fixed.
    public function resolve(Request $request, DamageReport $damageReport): RedirectResponse
    {
        Gate::authorize('resolve', $damageReport);

        $validated = $request->validate([
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->damageReportService->resolveReport(
            $damageReport,
            $request->user(),
            $validated['resolution_notes'] ?? null
        );

        return back()->with('success', 'Damage report resolved.');
    }
}
