<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // tamu diarahkan ke login
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    // register
    public function test_user_can_register_with_role_user(): void
    {
        $this->post('/register', [
            'name' => 'Andi',
            'email' => 'andi@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin', // harus diabaikan
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'andi@example.com', 'role' => 'user']);
    }

    // login
    public function test_user_can_login(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    // maksimal 5 percobaan per menit
    public function test_login_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'x@example.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'x@example.com', 'password' => 'wrong'])->assertStatus(429);
    }

    // logout
    public function test_user_can_logout(): void
    {
        $this->actingAs($this->makeUser())->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
    }
}
