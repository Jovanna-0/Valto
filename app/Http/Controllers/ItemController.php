<?php

namespace App\Http\Controllers;

use App\Enums\BorrowStatus;
use App\Enums\ItemStatus;
use App\Enums\OrgRole;
use App\Models\Item;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// Handles the campus item catalog: listing, viewing, adding, editing, and deleting items.
class ItemController extends Controller
{
    // GET /items: list campus items with optional search and filters.
    public function index(Request $request): View
    {
        // Start with items and load each item's owning organization.
        $query = Item::with('organization');

        // Match the search term against name, description, or location (case-insensitive on Postgres and SQLite).
        if ($search = trim((string) $request->input('q', ''))) {
            $pattern = '%'.strtolower($search).'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(location, \'\')) LIKE ?', [$pattern]);
            });
        }

        // Apply dropdown filters when selected.
        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($organizationId = $request->input('organization_id')) {
            $query->where('organization_id', $organizationId);
        }

        // Fetch paginated results and the filter dropdown options.
        $items = $query->latest()->paginate(12)->withQueryString();
        $categories = Item::query()->distinct()->orderBy('category')->pluck('category');
        $organizations = Organization::orderBy('name')->get();
        $statuses = ItemStatus::cases();

        return view('items.index', compact('items', 'categories', 'organizations', 'statuses'));
    }

    // GET /items/create: show the form to add a new item.
    public function create(Request $request): View
    {
        // Only org admins can open this page.
        Gate::authorize('create', Item::class);

        // Load only the organizations where this user is an admin.
        $organizations = $request->user()
            ->organizations()
            ->wherePivot('role', OrgRole::Admin->value)
            ->orderBy('name')
            ->get();

        return view('items.create', compact('organizations'));
    }

    // POST /items: save a new item to the catalog.
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Item::class);

        // Validate form fields; photo is capped at 3 MB for Vercel's upload limit.
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'condition_notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        // Make sure the user is actually an admin of the chosen organization.
        abort_unless($request->user()->isAdminOf($validated['organization_id']), 403);

        // Upload the item photo to Supabase Storage if one was attached.
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = Storage::disk('s3')->putFile('items', $request->file('photo'));
        }

        // Create the item with an initial status of available.
        $item = Item::create([
            'organization_id' => $validated['organization_id'],
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'location' => $validated['location'] ?? null,
            'condition_notes' => $validated['condition_notes'] ?? null,
            'photo_path' => $photoPath,
            'status' => ItemStatus::Available,
        ]);

        return redirect()
            ->route('items.show', $item)
            ->with('success', 'Item added to the catalog.');
    }

    // GET /items/{item}: show item details, booked dates, and the borrow form.
    public function show(Request $request, Item $item): View
    {
        $item->load('organization');

        // Get active or upcoming bookings so borrowers can see taken dates.
        $bookedRequests = $item->borrowRequests()
            ->with('borrowerOrganization')
            ->whereIn('status', [BorrowStatus::Approved, BorrowStatus::Borrowed])
            ->whereDate('end_date', '>=', today())
            ->orderBy('start_date')
            ->get();

        // Load the user's organizations for the borrow form dropdown.
        $userOrganizations = $request->user()
            ->organizations()
            ->orderBy('name')
            ->get();

        return view('items.show', compact('item', 'bookedRequests', 'userOrganizations'));
    }

    // GET /items/{item}/edit: show the edit form for an item.
    public function edit(Item $item): View
    {
        // Only the owning organization's admin can edit this item.
        Gate::authorize('update', $item);

        $statuses = ItemStatus::cases();

        return view('items.edit', compact('item', 'statuses'));
    }

    // PUT/PATCH /items/{item}: update an existing item.
    public function update(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('update', $item);

        // Validate updated item fields and optional new photo.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'condition_notes' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::enum(ItemStatus::class)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $data = collect($validated)->except('photo')->all();

        // Upload the new photo first, then remove the old file from storage.
        if ($request->hasFile('photo')) {
            $newPath = Storage::disk('s3')->putFile('items', $request->file('photo'));
            if ($item->photo_path) {
                Storage::disk('s3')->delete($item->photo_path);
            }
            $data['photo_path'] = $newPath;
        }

        // Save the changes and go back to the item page.
        $item->update($data);

        return redirect()
            ->route('items.show', $item)
            ->with('success', 'Item updated successfully.');
    }

    // DELETE /items/{item}: remove an item from the catalog.
    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        // Stop deletion while the item is still out on loan.
        if ($item->borrowRequests()->where('status', BorrowStatus::Borrowed)->exists()) {
            return back()->with('error', 'Cannot delete an item that is currently borrowed.');
        }

        // Clean up the stored photo before deleting the database record.
        if ($item->photo_path) {
            Storage::disk('s3')->delete($item->photo_path);
        }

        $item->delete();

        return redirect()
            ->route('items.index')
            ->with('success', 'Item deleted.');
    }
}
