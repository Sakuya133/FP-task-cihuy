<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    // CRUD kategori
    public function test_admin_can_manage_categories(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->post('/categories', ['name' => 'Kuliah'])->assertRedirect('/categories');
        $category = Category::first();

        $this->get('/categories')->assertSee('Kuliah');
        $this->get("/categories/{$category->id}/edit")->assertOk();
        $this->put("/categories/{$category->id}", ['name' => 'Kerja']);
        $this->assertDatabaseHas('categories', ['name' => 'Kerja']);

        $this->delete("/categories/{$category->id}");
        $this->assertDatabaseCount('categories', 0);
    }

    // CRUD user
    public function test_admin_can_manage_users(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->post('/users', [
            'name' => 'Rina',
            'email' => 'rina@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'user',
        ])->assertRedirect('/users');
        $user = User::where('email', 'rina@example.com')->first();
        $oldPassword = $user->password;

        // ubah role, password kosong tidak diganti
        $this->put("/users/{$user->id}", ['name' => 'Rina', 'email' => 'rina@example.com', 'password' => '', 'role' => 'admin'])
            ->assertRedirect('/users');
        $this->assertSame('admin', $user->fresh()->role);
        $this->assertSame($oldPassword, $user->fresh()->password);

        $this->delete("/users/{$user->id}");
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    // admin tidak bisa hapus diri sendiri
    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->delete("/users/{$admin->id}");

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
