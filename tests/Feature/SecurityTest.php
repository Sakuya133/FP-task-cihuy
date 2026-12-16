<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    // input aneh di URL tidak boleh bikin error 500
    public function test_array_in_filter_does_not_crash(): void
    {
        $this->actingAs($this->makeUser());

        foreach (['search', 'status', 'due_from', 'due_to'] as $field) {
            $this->from('/tasks')->get("/tasks?{$field}[]=x")->assertRedirect('/tasks');
            $this->from('/tasks')->get("/tasks/pdf?{$field}[]=x")->assertRedirect('/tasks');
        }
    }

    public function test_array_password_does_not_crash_login(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => ['x']])
            ->assertSessionHasErrors('password');
    }

    // nilai task yang tidak cocok dengan kolom database ditolak
    public function test_invalid_task_values_are_rejected(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->post('/tasks', [
            'title' => 'A',
            'priority' => 'low',
            'due_date' => 'next week',
            'assigned_to' => [$user->id],
            'description' => str_repeat('a', 5001),
        ])->assertSessionHasErrors(['due_date', 'assigned_to', 'description']);
    }

    // register juga dibatasi
    public function test_register_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', []);
        }

        $this->post('/register', [])->assertStatus(429);
    }

    // password minimal 8 karakter
    public function test_short_password_is_rejected(): void
    {
        $this->post('/register', [
            'name' => 'Andi',
            'email' => 'andi@example.com',
            'password' => 'abc1234',
            'password_confirmation' => 'abc1234',
        ])->assertSessionHasErrors('password');
    }
}
