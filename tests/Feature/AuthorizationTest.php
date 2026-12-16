<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    // user tidak bisa akses task orang lain
    public function test_user_cannot_access_other_users_task(): void
    {
        $task = $this->makeTask($this->makeUser());
        $other = $this->makeUser();
        $data = ['title' => 'Hacked', 'priority' => 'low', 'status' => 'done'];

        $this->actingAs($other)->get("/tasks/{$task->id}/edit")->assertForbidden();
        $this->actingAs($other)->put("/tasks/{$task->id}", $data)->assertForbidden();
        $this->actingAs($other)->put("/tasks/{$task->id}", [])->assertForbidden();
        $this->actingAs($other)->delete("/tasks/{$task->id}")->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Sample task']);
    }

    // assignee boleh edit, tapi tidak boleh hapus atau pindah assign
    public function test_assignee_can_edit_but_cannot_delete_or_reassign(): void
    {
        $assignee = $this->makeUser();
        $task = $this->makeTask($this->makeUser(), ['assigned_to' => $assignee->id]);

        $this->actingAs($assignee)->put("/tasks/{$task->id}", [
            'title' => 'Updated',
            'priority' => 'medium',
            'status' => 'done',
            'assigned_to' => $this->makeUser()->id,
        ])->assertRedirect('/tasks');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'done', 'assigned_to' => $assignee->id]);
        $this->actingAs($assignee)->delete("/tasks/{$task->id}")->assertForbidden();
    }

    // pembuat task boleh assign dan hapus
    public function test_creator_can_assign_and_delete(): void
    {
        $creator = $this->makeUser();
        $friend = $this->makeUser();
        $task = $this->makeTask($creator);

        $this->actingAs($creator)->put("/tasks/{$task->id}", [
            'title' => 'Sample task',
            'priority' => 'medium',
            'status' => 'todo',
            'assigned_to' => $friend->id,
        ]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'assigned_to' => $friend->id]);

        $this->actingAs($creator)->delete("/tasks/{$task->id}")->assertRedirect('/tasks');
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    // admin boleh akses semua task
    public function test_admin_can_access_any_task(): void
    {
        $task = $this->makeTask($this->makeUser());
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get("/tasks/{$task->id}/edit")->assertOk();
        $this->actingAs($admin)->delete("/tasks/{$task->id}")->assertRedirect('/tasks');
    }

    // user tidak bisa buka halaman admin
    public function test_user_cannot_open_admin_pages(): void
    {
        $user = $this->makeUser();

        foreach (['/categories', '/categories/create', '/users', '/users/create', "/users/{$user->id}/edit"] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }

        $this->actingAs($user)->post('/categories', ['name' => 'X'])->assertForbidden();
        $this->actingAs($user)->put("/users/{$user->id}", ['role' => 'admin'])->assertForbidden();
    }
}
