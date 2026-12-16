<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterTest extends TestCase
{
    use RefreshDatabase;

    // ambil judul task yang tampil di halaman
    private function titles(string $url)
    {
        return $this->get($url)->assertOk()->viewData('tasks')->pluck('title')->sort()->values()->all();
    }

    // cari dan filter
    public function test_search_and_filters_work(): void
    {
        $user = $this->makeUser();
        $category = Category::create(['name' => 'Kuliah']);

        $this->makeTask($user, ['title' => 'Alpha', 'status' => 'done', 'priority' => 'high', 'due_date' => '2026-01-10']);
        $this->makeTask($user, ['title' => 'Beta', 'description' => 'contains keyword', 'category_id' => $category->id, 'due_date' => '2026-02-10']);
        $this->makeTask($this->makeUser(), ['title' => 'Secret keyword']);

        $this->actingAs($user);

        $this->assertSame(['Alpha', 'Beta'], $this->titles('/tasks'));
        $this->assertSame(['Beta'], $this->titles('/tasks?search=keyword'));
        $this->assertSame(['Alpha'], $this->titles('/tasks?status=done'));
        $this->assertSame(['Alpha'], $this->titles('/tasks?priority=high'));
        $this->assertSame(['Beta'], $this->titles("/tasks?category_id={$category->id}"));
        $this->assertSame(['Beta'], $this->titles('/tasks?due_from=2026-02-01&due_to=2026-02-28'));
    }

    // sort dan pagination menyimpan query string
    public function test_sort_and_pagination_keep_query_string(): void
    {
        $user = $this->makeUser();

        for ($i = 1; $i <= 12; $i++) {
            $this->makeTask($user, ['title' => 'Task ' . str_pad($i, 2, '0', STR_PAD_LEFT)]);
        }

        $tasks = $this->actingAs($user)->get('/tasks?sort=title&direction=asc')->viewData('tasks');

        $this->assertCount(10, $tasks);
        $this->assertSame('Task 01', $tasks->first()->title);
        $this->assertStringContainsString('sort=title', $tasks->nextPageUrl());
    }

    // statistik dashboard: user lihat miliknya, admin lihat semua
    public function test_dashboard_statistics_follow_role(): void
    {
        $user = $this->makeUser();
        $this->makeTask($user, ['due_date' => today()->subDay()->toDateString()]);
        $this->makeTask($user, ['due_date' => today()->addDays(3)->toDateString()]);
        $this->makeTask($this->makeUser());

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->assertSame(2, $response->viewData('total'));
        $this->assertSame(1, $response->viewData('overdue'));
        $this->assertCount(1, $response->viewData('upcomingTasks'));

        $response = $this->actingAs($this->makeAdmin())->get('/dashboard');
        $this->assertSame(3, $response->viewData('total'));
    }
}
