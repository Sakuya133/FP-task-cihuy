@extends('layouts.app')

@section('title', 'Edit User')

@section('content')
<div class="container mx-auto mt-8 max-w-2xl font-mono">
    <h1 class="text-2xl font-bold mb-4">Edit User</h1>

    @include('partials.errors')

    <form action="{{ route('users.update', $user) }}" method="POST" class="bg-white p-6 rounded-lg shadow-lg">
        @csrf
        @method('PUT')
        @include('users._form')

        <div class="flex justify-end gap-3">
            <a href="{{ route('users.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded">Cancel</a>
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">Update</button>
        </div>
    </form>
</div>
@endsection
