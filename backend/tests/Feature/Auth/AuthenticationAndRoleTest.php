<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndRoleTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(UserRole $role, string $email = null): User
    {
        return User::create([
            'name' => $role->label().' User',
            'email' => $email ?? $role->value.'@demo.test',
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->createUser(UserRole::Admin);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/');
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $user = $this->createUser(UserRole::Admin);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = $this->createUser(UserRole::Admin);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = $this->createUser(UserRole::PetugasScan);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/login');
    }

    public function test_petugas_scan_cannot_access_admin_or_wali_kelas_routes(): void
    {
        $petugas = $this->createUser(UserRole::PetugasScan);

        $this->actingAs($petugas)->get('/')->assertStatus(200);
        $this->actingAs($petugas)->get('/students')->assertStatus(403);
        $this->actingAs($petugas)->get('/classes')->assertStatus(403);
        $this->actingAs($petugas)->get('/settings')->assertStatus(403);
        $this->actingAs($petugas)->get('/reports')->assertStatus(403);
    }

    public function test_wali_kelas_cannot_access_scan_or_admin_only_routes(): void
    {
        $wali = $this->createUser(UserRole::WaliKelas);

        $this->actingAs($wali)->get('/')->assertStatus(200);
        $this->actingAs($wali)->get('/scan')->assertStatus(403);
        $this->actingAs($wali)->get('/classes')->assertStatus(403);
        $this->actingAs($wali)->get('/settings')->assertStatus(403);
    }
}
