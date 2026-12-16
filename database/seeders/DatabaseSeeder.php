<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // akun demo: 1 admin dan 2 user
        User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password', 'role' => 'admin']);
        User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'password', 'role' => 'user']);
        User::create(['name' => 'Sari', 'email' => 'sari@example.com', 'password' => 'password', 'role' => 'user']);
    }
}
