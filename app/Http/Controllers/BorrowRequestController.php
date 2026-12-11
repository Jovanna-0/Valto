<?php

namespace App\Http\Controllers;

use App\Models\BorrowRequest;
use App\Models\Item;
use App\Services\BorrowRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Handles borrowing requests & admin approval workflow
 * Connects routes to BorrowRequestService and BorrowRequestPolicy.
 */
class BorrowRequestController extends Controller
{
    public function __construct(
        private readonly BorrowRequestService $borrowRequestService,
    ) {}

    // GET /my-requests — List all borrow requests submitted by the logged-in user/organization.
    public function myRequests(Request $request): View
    {
        abort(501, 'TODO (Person 2): implement BorrowRequestController::myRequests');
    }

    // GET /incoming-requests — List incoming borrow requests for items owned by this admin's org(s).
    public function incoming(Request $request): View
    {
        abort(501, 'TODO (Person 2): implement BorrowRequestController::incoming');
    }

    // POST /items/{item}/borrow — Submit a new borrow request after date-overlap validation.
    public function store(Request $request, Item $item): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement BorrowRequestController::store');
    }

    // PATCH /borrow-requests/{borrowRequest}/cancel — Borrower cancels their own Pending request.
    public function cancel(BorrowRequest $borrowRequest): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement BorrowRequestController::cancel');
    }

    // PATCH /borrow-requests/{borrowRequest}/approve — Owning org admin approves request.
    public function approve(Request $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement BorrowRequestController::approve');
    }

    // PATCH /borrow-requests/{borrowRequest}/reject — Owning org admin rejects request.
    public function reject(Request $request, BorrowRequest $borrowRequest): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement BorrowRequestController::reject');
    }

    // PATCH /borrow-requests/{borrowRequest}/pickup — Owning org admin marks item picked up (Borrowed).
    public function markPickedUp(BorrowRequest $borrowRequest): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement BorrowRequestController::markPickedUp');
    }

    // PATCH /borrow-requests/{borrowRequest}/return — Owning org admin confirms item return.
    public function confirmReturn(BorrowRequest $borrowRequest): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement BorrowRequestController::confirmReturn');
    }
}
