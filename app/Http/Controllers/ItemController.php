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

// item catalog and CRUD
class ItemController extends Controller
{
    // GET /items
    public function index(Request $request): View
    {
        // eager load owning org
        $query = Item::with('organization');

        // case-insensitive search on name, description, location
        if ($search = trim((string) $request->input('q', ''))) {
            $pattern = '%'.strtolower($search).'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(location, \'\')) LIKE ?', [$pattern]);
            });
        }

        // apply dropdown filters
        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($organizationId = $request->input('organization_id')) {
            $query->where('organization_id', $organizationId);
        }

        // paginate items and load filter options
        $items = $query->latest()->paginate(12)->withQueryString();
        $categories = Item::query()->distinct()->orderBy('category')->pluck('category');
        $organizations = Organization::orderBy('name')->get();
        $statuses = ItemStatus::cases();

        return view('items.index', compact('items', 'categories', 'organizations', 'statuses'));
    }

    // GET /items/create
    public function create(Request $request): View
    {
        // org admins only
        Gate::authorize('create', Item::class);

        // orgs where user is admin
        $organizations = $request->user()
            ->organizations()
            ->wherePivot('role', OrgRole::Admin->value)
            ->orderBy('name')
            ->get();

        return view('items.create', compact('organizations'));
    }

    // POST /items
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Item::class);

        // max 3 MB photo for vercel upload limit
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'condition_notes' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        // verify admin of chosen org
        abort_unless($request->user()->isAdminOf($validated['organization_id']), 403);

        // upload photo to s3 if given
        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = Storage::disk('s3')->putFile('items', $request->file('photo'));
        }

        // save new item as available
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

    // GET /items/{item}
    public function show(Request $request, Item $item): View
    {
        $item->load('organization');

        // upcoming approved/borrowed dates
        $bookedRequests = $item->borrowRequests()
            ->with('borrowerOrganization')
            ->whereIn('status', [BorrowStatus::Approved, BorrowStatus::Borrowed])
            ->whereDate('end_date', '>=', today())
            ->orderBy('start_date')
            ->get();

        // user orgs for borrow dropdown
        $userOrganizations = $request->user()
            ->organizations()
            ->orderBy('name')
            ->get();

        return view('items.show', compact('item', 'bookedRequests', 'userOrganizations'));
    }

    // GET /items/{item}/edit
    public function edit(Item $item): View
    {
        // owning org admin only
        Gate::authorize('update', $item);

        $statuses = ItemStatus::cases();

        return view('items.edit', compact('item', 'statuses'));
    }

    // PUT/PATCH /items/{item}
    public function update(Request $request, Item $item): RedirectResponse
    {
        Gate::authorize('update', $item);

        // validate updated fields and optional photo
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

        // upload new photo and delete old one
        if ($request->hasFile('photo')) {
            $newPath = Storage::disk('s3')->putFile('items', $request->file('photo'));
            if ($item->photo_path) {
                Storage::disk('s3')->delete($item->photo_path);
            }
            $data['photo_path'] = $newPath;
        }

        // save changes
        $item->update($data);

        return redirect()
            ->route('items.show', $item)
            ->with('success', 'Item updated successfully.');
    }

    // DELETE /items/{item}
    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        // block delete while item is borrowed
        if ($item->borrowRequests()->where('status', BorrowStatus::Borrowed)->exists()) {
            return back()->with('error', 'Cannot delete an item that is currently borrowed.');
        }

        // delete photo from s3 first
        if ($item->photo_path) {
            Storage::disk('s3')->delete($item->photo_path);
        }

        $item->delete();

        return redirect()
            ->route('items.index')
            ->with('success', 'Item deleted.');
    }
}
