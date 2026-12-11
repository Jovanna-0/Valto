<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use App\Services\DamageReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Handles reporting and resolving item damages
 * Connects routes to DamageReportService and DamageReportPolicy.
 */
class DamageReportController extends Controller
{
    public function __construct(
        private readonly DamageReportService $damageReportService,
    ) {}

    // GET /damage-reports — Show damage reporting form + log of open and resolved reports.
    public function index(Request $request): View
    {
        abort(501, 'TODO (Person 2): implement DamageReportController::index');
    }

    // POST /damage-reports — Validate (photo max:3072), upload to Supabase Storage, auto-update item status.
    public function store(Request $request): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement DamageReportController::store');
    }

    // PATCH /damage-reports/{damageReport}/resolve — Owning org admin resolves report and restores item if safe.
    public function resolve(Request $request, DamageReport $damageReport): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement DamageReportController::resolve');
    }
}
