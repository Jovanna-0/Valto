<?php

namespace Tests\Feature\Auth;

use App\Enums\OrgRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $organization = Organization::create([
            'name' => 'HIMTI',
            'slug' => 'himti',
        ]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'organization_id' => $organization->id,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertTrue(
            User::where('email', 'test@example.com')
                ->first()
                ->organizations()
                ->where('organizations.id', $organization->id)
                ->wherePivot('role', OrgRole::Member->value)
                ->exists()
        );
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
