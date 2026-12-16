@extends('layouts.app')

@section('title', 'Edit Category')

@section('content')
<div class="container mx-auto mt-8 max-w-2xl font-mono">
    <h1 class="text-2xl font-bold mb-4">Edit Category</h1>

    @include('partials.errors')

    <form action="{{ route('categories.update', $category) }}" method="POST" class="bg-white p-6 rounded-lg shadow-lg">
        @csrf
        @method('PUT')
        <div class="mb-4">
            <label class="block font-medium">Name</label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}" class="border rounded w-full p-2" required>
        </div>

        <div class="mb-4">
            <label class="block font-medium">Description</label>
            <textarea name="description" class="border rounded w-full p-2">{{ old('description', $category->description) }}</textarea>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('categories.index') }}" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded">Cancel</a>
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">Update</button>
        </div>
    </form>
</div>
@endsection
