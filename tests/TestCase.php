<?php

namespace Tests;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // test tidak perlu file CSS/JS hasil build
        $this->withoutVite();
    }

    // buat user biasa
    protected function makeUser()
    {
        return User::factory()->create();
    }

    // buat admin
    protected function makeAdmin()
    {
        return User::factory()->create(['role' => 'admin']);
    }

    // buat task milik user tertentu
    protected function makeTask(User $creator, array $data = [])
    {
        return Task::create(array_merge([
            'title' => 'Sample task',
            'priority' => 'medium',
            'status' => 'todo',
            'creator_id' => $creator->id,
        ], $data));
    }
}
