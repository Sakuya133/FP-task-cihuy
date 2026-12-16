@extends('layouts.app')

@section('title', 'All Tasks')

@section('content')
<div class="container mx-auto mt-8 font-mono">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Task List</h1>
        <a href="{{ route('tasks.create') }}"
           class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md"> + New Task
        </a>
    </div>
        {{-- 🔍 Filter dan Search --}}
    <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-wrap items-center gap-3 mb-6">
        {{-- Search box --}}
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search task name..."
               class="border border-gray-300 rounded-lg p-2 w-64 focus:ring-2 focus:ring-blue-400">

        {{-- Filter status --}}
        <select name="status" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
            <option value="">All Status</option>
            @foreach(['todo' => 'Todo', 'in_progress' => 'In Progress', 'done' => 'Done'] as $key => $label)
                <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        {{-- Filter kategori --}}
        <select name="category_id" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>

        <button type="submit"
            class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md">
            Apply
        </button>

        <a href="{{ route('tasks.index') }}"
           class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-2 px-4 rounded-lg shadow-md">
           Reset
        </a>
    </form>



    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="min-w-full table-auto border-collapse">
            <thead class="bg-gray-200 text-gray-700">
                <tr>
                    <th class="px-4 py-2 text-left">Title</th>
                    <th class="px-4 py-2 text-left">Priority</th>
                    <th class="px-4 py-2 text-left">Status</th>
                    <th class="px-4 py-2 text-left">Due</th>
                    <th class="px-4 py-2 text-left">Category</th>
                    <th class="px-4 py-2 text-left">Creator</th>
                    <th class="px-4 py-2 text-left">Assigned To</th>
                    <th class="px-4 py-2 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                    <tr class="border-b hover:bg-gray-50">
                        <td class="px-4 py-2 font-medium text-gray-800">{{ $task->title }}</td>
                        <td class="px-4 py-2">{{ ucfirst($task->priority) }}</td>
                        <td class="px-4 py-2">{{ ucfirst(str_replace('_', ' ', $task->status)) }}</td>
                        <td class="px-4 py-2">{{ $task->due_date ?? '-' }}</td>
                        <td class="px-4 py-2">{{ $task->category->name ?? '-' }}</td>
                        <td class="px-4 py-2">{{ $task->creator->name }}</td>
                        <td class="px-4 py-2">{{ $task->assignedTo->name ?? '-' }}</td>
                        <td class="px-4 py-2 text-center">
                            <a href="{{ route('tasks.edit', $task->id) }}" class="bg-yellow-500 hover:bg-yellow-600 text-white text-sm font-semibold px-3 py-1 rounded-md mr-1">Edit</a>

                            @if($task->creator_id == auth()->id() || auth()->user()->role == 'admin')
                            <form action="{{ route('tasks.destroy', $task->id) }}" method="POST" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit"
                                    onclick="return confirm('Delete this task?')"
                                    class="bg-red-600 hover:bg-red-700 text-white text-sm font-semibold px-3 py-1 rounded-md">
                                    Delete
                                </button>
                            </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-4 text-center text-gray-500">No tasks yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
