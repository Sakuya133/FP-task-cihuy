<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;

class UserController extends Controller
{
    // daftar user
    public function index()
    {
        $users = User::orderBy('name')->paginate(10);
        return view('users.index', compact('users'));
    }

    // form tambah user
    public function create()
    {
        return view('users.create');
    }

    // simpan user (password otomatis di-hash oleh model User)
    public function store(StoreUserRequest $request)
    {
        User::create($request->validated());
        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    // form edit user
    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    // update user
    public function update(UpdateUserRequest $request, User $user)
    {
        $data = $request->validated();

        // password kosong berarti tidak diganti
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // admin tidak boleh menurunkan role-nya sendiri
        if ($user->id == auth()->id()) {
            $data['role'] = 'admin';
        }

        $user->update($data);
        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    // hapus user
    public function destroy(User $user)
    {
        // admin tidak boleh menghapus akunnya sendiri
        if ($user->id == auth()->id()) {
            return redirect()->route('users.index')->with('error', 'You cannot delete your own account.');
        }

        $user->delete();
        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }
}
