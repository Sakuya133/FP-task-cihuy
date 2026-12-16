<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ✅ Relasi ke task yang dibuat oleh user ini
    public function createdTasks()
    {
        return $this->hasMany(Task::class, 'creator_id');
    }

    // ✅ Relasi ke task yang ditugaskan ke user ini
    public function assignedTasks()
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }
}
