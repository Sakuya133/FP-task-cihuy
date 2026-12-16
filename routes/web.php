<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\UserController;

// untuk auth (hanya untuk yang belum login)
Route::middleware('guest')->group(function () {
    // login (maksimal 5 kali coba per menit)
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // register (maksimal 5 kali coba per menit)
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

// harus login
Route::middleware('auth')->group(function () {
    // dashboard
    Route::get('/', function () {
        return redirect()->route('dashboard');
    })->name('home');

    Route::get('/dashboard', [TaskController::class, 'dashboard'])->name('dashboard');

    // logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // laporan PDF
    Route::get('/tasks/pdf', [TaskController::class, 'pdf'])->name('tasks.pdf');

    // CRUD task
    Route::resource('tasks', TaskController::class)->except('show');

    // khusus admin: CRUD kategori dan user
    Route::middleware('admin')->group(function () {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('users', UserController::class)->except('show');
    });
});
