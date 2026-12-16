<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // akun demo: 1 admin dan 2 user (password otomatis di-hash)
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password', 'role' => 'admin']);
        $budi = User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'password', 'role' => 'user']);
        $sari = User::create(['name' => 'Sari', 'email' => 'sari@example.com', 'password' => 'password', 'role' => 'user']);

        // 5 kategori
        $categories = [
            Category::create(['name' => 'Kuliah', 'description' => 'Tugas dan materi kuliah']),
            Category::create(['name' => 'Kerja', 'description' => 'Pekerjaan kantor atau freelance']),
            Category::create(['name' => 'Pribadi', 'description' => 'Urusan pribadi']),
            Category::create(['name' => 'Organisasi', 'description' => 'Kegiatan himpunan']),
            Category::create(['name' => 'Belanja', 'description' => 'Daftar belanja']),
        ];

        // 30 judul task
        $titles = [
            'Laporan praktikum jaringan', 'Slide presentasi PBKK', 'Belajar Laravel Policy', 'Kerjakan kuis basis data', 'Revisi proposal proyek',
            'Desain halaman login', 'Perbaiki bug form kontak', 'Meeting dengan klien', 'Deploy website portofolio', 'Tulis dokumentasi API',
            'Bayar tagihan internet', 'Servis laptop', 'Olahraga pagi', 'Kembalikan buku perpustakaan', 'Perpanjang SIM',
            'Rapat panitia seminar', 'Buat poster acara', 'Rekap dana kas', 'Kirim undangan pembicara', 'Dokumentasi kegiatan',
            'Beli alat tulis', 'Beli kopi', 'Cari kado ulang tahun', 'Belanja bulanan', 'Beli flashdisk',
            'Latihan soal UAS', 'Baca jurnal referensi', 'Update CV', 'Backup data laptop', 'Susun jadwal minggu depan',
        ];

        $priorities = ['low', 'medium', 'high'];
        $statuses = ['todo', 'in_progress', 'done'];

        // selisih hari dari hari ini: ada yang lewat, dekat, jauh, dan tanpa deadline
        $dayOffsets = [-14, -5, -1, 0, 2, 5, 7, 15, 45, null];

        $users = [$budi, $sari, $admin];

        foreach ($titles as $i => $title) {
            $creator = $users[$i % 3];

            // tiap task ke-4 di-assign ke user lain
            $assignee = null;
            if ($i % 4 == 0) {
                $assignee = $creator->id == $budi->id ? $sari : $budi;
            }

            $offset = $dayOffsets[$i % 10];

            Task::create([
                'title' => $title,
                'description' => 'Catatan untuk: ' . $title,
                'priority' => $priorities[($i + intdiv($i, 3)) % 3],
                'status' => $statuses[($i + intdiv($i, 4)) % 3],
                'due_date' => $offset === null ? null : today()->addDays($offset)->toDateString(),
                'creator_id' => $creator->id,
                'assigned_to' => $assignee?->id,
                'category_id' => $categories[intdiv($i, 5) % 5]->id,
            ]);
        }
    }
}
