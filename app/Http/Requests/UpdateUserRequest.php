<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// validasi update user
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // email boleh sama dengan email user itu sendiri
        $userId = $this->route('user')->id;

        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $userId,
            'password' => 'nullable|string|min:6|confirmed',
            'role' => 'required|in:admin,user',
        ];
    }
}
