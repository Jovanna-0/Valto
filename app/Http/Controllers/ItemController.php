<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Resource Catalog CRUD + search & filter 
 * Views in resources/views/items/
 *
 * Remember:
 * - Use Gate::authorize('create', Item::class), Gate::authorize('update', $item), Gate::authorize('delete', $item).
 * - Validate item photo uploads with max:3072 (3 MB) for Vercel's 4.5 MB payload limit,
 *   and upload via Storage::disk('s3')->putFile('items', $request->file('photo')).
 */
class ItemController extends Controller
{
    // GET /items — Searchable & filterable catalog of all campus items.
    public function index(Request $request): View
    {
        abort(501, 'TODO (Person 2): implement ItemController::index');
    }

    // GET /items/create — Form for an org admin to list a new item.
    public function create(): View
    {
        abort(501, 'TODO (Person 2): implement ItemController::create');
    }

    // POST /items — Validate, upload photo to Supabase Storage, and create item.
    public function store(Request $request): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement ItemController::store');
    }

    // GET /items/{item} — Item detail page, booked date list, and borrow request form.
    public function show(Item $item): View
    {
        abort(501, 'TODO (Person 2): implement ItemController::show');
    }

    // GET /items/{item}/edit — Form for the owning org admin to edit an item.
    public function edit(Item $item): View
    {
        abort(501, 'TODO (Person 2): implement ItemController::edit');
    }

    // PUT/PATCH /items/{item} — Save item edits (owning org admin only).
    public function update(Request $request, Item $item): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement ItemController::update');
    }

    // DELETE /items/{item} — Remove an item from the catalog (owning org admin only).
    public function destroy(Item $item): RedirectResponse
    {
        abort(501, 'TODO (Person 2): implement ItemController::destroy');
    }
}
