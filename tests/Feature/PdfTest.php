<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class PdfTest extends TestCase
{
    use RefreshDatabase;

    // PDF bisa di-download
    public function test_pdf_can_be_downloaded(): void
    {
        $user = $this->makeUser();
        $this->makeTask($user);

        $this->actingAs($user)->get('/tasks/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('task-report.pdf');
    }

    // PDF ikut filter dan cuma berisi task milik user
    public function test_pdf_uses_filter_and_role(): void
    {
        $user = $this->makeUser();
        $this->makeTask($user, ['title' => 'Mine done', 'status' => 'done']);
        $this->makeTask($user, ['title' => 'Mine todo']);
        $this->makeTask($this->makeUser(), ['title' => 'Other done', 'status' => 'done']);

        // tangkap data yang dikirim ke view laporan
        $data = [];
        View::composer('reports.tasks', function ($view) use (&$data) {
            $data = $view->getData();
        });

        $this->actingAs($user)->get('/tasks/pdf?status=done')->assertOk();

        $this->assertSame(['Mine done'], $data['tasks']->pluck('title')->all());
        $this->assertSame('Semua periode', $data['period']);
    }

    public function test_guest_cannot_download_pdf(): void
    {
        $this->get('/tasks/pdf')->assertRedirect('/login');
    }
}
