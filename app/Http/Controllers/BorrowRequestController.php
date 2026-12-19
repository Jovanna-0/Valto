<?php

namespace App\Http\Controllers;

use App\Enums\BorrowStatus;
use App\Models\BorrowRequest;
use App\Models\Item;
use App\Services\BorrowRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// borrow request pages and status actions
class BorrowRequestController extends Controller
{
    public function __construct(
        private readonly BorrowRequestService $borrowRequestService,
    ) {}

    // GET /my-requests
    public function myRequests(Request $request): View
    {
        $user = $request->user();
        $userOrgIds = $user->organizations()->pluck('organizations.id');

        // user's own and org requests with optional status filter
        $requests = BorrowRequest::with(['item.organization', 'borrower', 'borrowerOrganization'])
            ->where(function ($q) use ($user, $userOrgIds) {
                $q->where('borrower_id', $user->id)
                    ->orWhereIn('borrower_organization_id', $userOrgIds);
            })
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statuses = BorrowStatus::cases();

        return view('borrow-requests.my', compact('requests', 'statuses'));
    }

    // GET /incoming-requests
    public function incoming(Request $request): View
    {
        $adminOrgIds = $request->user()->adminOrganizationIds();

        // requests for items owned by admin's orgs
        $requests = BorrowRequest::with(['item.organization', 'borrower', 'borrowerOrganization'])
            ->whereHas('item', fn ($q) => $q->whereIn('organization_id', $adminOrgIds))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statuses = BorrowStatus::cases();

        return view('borrow-requests.incoming', compact('requests', 'statuses'));
    }

    // POST /items/{item}/borrow
    public function store(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('create', BorrowRequest::class);

        // validate dates and org
        $validated = $request->validate([
            'borrower_organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'purpose' => ['required', 'string', 'max:1000'],
        ]);

        // run overlap check and save
        $this->borrowRequestService->createRequest($request->user(), $item, $validated);

        return redirect()
            ->route('borrow-requests.my')
            ->with('success', 'Borrow request submitted and waiting for approval.');
    }

    // PATCH /borrow-requests/{borrowRequest}/cancel
    public function cancel(BorrowRequest $borrowRequest): RedirectResponse
    {
        Gate::authorize('cancel', $borrowRequest);

        $this->borrowRequestService->cancel($borrowRequest);

        return back()->with('success', 'Borrow request cancelled.');
    }

    // PATCH /borrow-requests/{borrowRequest}/approve
    public function approve(Request $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        Gate::authorize('approve', $borrowRequest);

        $this->borrowRequestService->approve($borrowRequest, $request->user());

        return back()->with('success', 'Borrow request approved.');
    }

    // PATCH /borrow-requests/{borrowRequest}/reject
    public function reject(Request $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        Gate::authorize('reject', $borrowRequest);

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->borrowRequestService->reject(
            $borrowRequest,
            $request->user(),
            $validated['rejection_reason'] ?? null
        );

        return back()->with('success', 'Borrow request rejected.');
    }

    // PATCH /borrow-requests/{borrowRequest}/pickup
    public function markPickedUp(BorrowRequest $borrowRequest): RedirectResponse
    {
        Gate::authorize('markPickedUp', $borrowRequest);

        $this->borrowRequestService->markPickedUp($borrowRequest);

        return back()->with('success', 'Item marked as picked up (Borrowed).');
    }

    // PATCH /borrow-requests/{borrowRequest}/return
    public function confirmReturn(BorrowRequest $borrowRequest): RedirectResponse
    {
        Gate::authorize('confirmReturn', $borrowRequest);

        $this->borrowRequestService->confirmReturn($borrowRequest);

        return back()->with('success', 'Item return confirmed.');
    }
}
