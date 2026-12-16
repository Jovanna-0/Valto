<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OrgRole;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Handles user sign-up and links each new account to a campus organization.
class RegisteredUserController extends Controller
{
    // GET /register: load organizations for the dropdown and show the registration page.
    public function create(): View
    {
        $organizations = Organization::orderBy('name')->get();

        return view('auth.register', compact('organizations'));
    }

    /**
     * POST /register: validate sign-up input, create the user, and join them to their selected org.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // Validate account fields and make sure the selected organization exists.
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'organization_id' => ['required', 'exists:organizations,id'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Create the user and attach them as a member in one transaction so both succeed or fail together.
        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $user->organizations()->attach($request->organization_id, [
                'role' => OrgRole::Member->value,
            ]);

            return $user;
        });

        // Fire Laravel's registered event, sign the user in, and open the dashboard.
        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
