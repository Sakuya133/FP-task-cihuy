<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    // simpan task
    public function test_task_store_is_validated(): void
    {
        $this->actingAs($this->makeUser())
            ->post('/tasks', ['title' => '', 'priority' => 'urgent', 'due_date' => 'abc'])
            ->assertSessionHasErrors(['title', 'priority', 'due_date']);

        $this->assertDatabaseCount('tasks', 0);
    }

    // update task
    public function test_task_update_is_validated(): void
    {
        $user = $this->makeUser();
        $task = $this->makeTask($user);

        $this->actingAs($user)
            ->put("/tasks/{$task->id}", ['title' => 'A', 'priority' => 'low', 'status' => 'wrong'])
            ->assertSessionHasErrors('status');
    }

    // input lama tetap terisi
    public function test_old_input_is_kept_on_error(): void
    {
        $this->actingAs($this->makeUser())
            ->from('/tasks/create')
            ->followingRedirects()
            ->post('/tasks', ['title' => '', 'description' => 'keep this text', 'priority' => 'low'])
            ->assertSee('keep this text')
            ->assertSee('The title field is required.');
    }

    // register
    public function test_register_is_validated(): void
    {
        $this->post('/register', ['name' => '', 'email' => 'bad', 'password' => '1'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
    }
}
