@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="container mx-auto mt-8 font-mono">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
        <h1 class="text-3xl font-bold text-gray-800">User List</h1>
        <a href="{{ route('users.create') }}" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md">+ Add User</a>
    </div>

    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="card-table min-w-full table-auto border-collapse">
            <thead class="bg-gray-200 text-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left">Name</th>
                    <th class="px-4 py-3 text-left">Email</th>
                    <th class="px-4 py-3 text-left">Role</th>
                    <th class="px-4 py-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr class="border-b hover:bg-gray-50">
                        <td data-label="Name" class="px-4 py-2 font-medium text-gray-800">{{ $user->name }}</td>
                        <td data-label="Email" class="px-4 py-2">{{ $user->email }}</td>
                        <td data-label="Role" class="px-4 py-2">{{ ucfirst($user->role) }}</td>
                        <td class="px-4 py-2 text-center whitespace-nowrap">
                            <a href="{{ route('users.edit', $user) }}" class="bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-semibold px-3 py-1 rounded-md mr-2">Edit</a>

                            @if($user->id != auth()->id())
                                <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    {{-- nama ditaruh di data-name supaya aman dari XSS --}}
                                    <button type="submit" data-name="{{ $user->name }}"
                                        onclick="return confirm('Delete user ' + this.dataset.name + '? Their tasks will be deleted too.')"
                                        class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-3 py-1 rounded-md">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</div>
@endsection
