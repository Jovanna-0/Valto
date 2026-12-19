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

// user registration and org attachment
class RegisteredUserController extends Controller
{
    // GET /register
    public function create(): View
    {
        $organizations = Organization::orderBy('name')->get();

        return view('auth.register', compact('organizations'));
    }

    // POST /register
    public function store(Request $request): RedirectResponse
    {
        // validate signup fields
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'organization_id' => ['required', 'exists:organizations,id'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // create user and attach as member in one transaction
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

        // log user in and go to dashboard
        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
