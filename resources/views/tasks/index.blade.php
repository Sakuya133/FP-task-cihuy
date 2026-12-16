@extends('layouts.app')

@section('title', 'All Tasks')

@section('content')
<div class="container mx-auto mt-8 font-mono">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Task List</h1>
        <div class="flex flex-wrap gap-2">
            {{-- PDF ikut filter yang aktif (query string) --}}
            <a href="{{ route('tasks.pdf', request()->query()) }}"
               class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md">Download PDF</a>
            <a href="{{ route('tasks.create') }}"
               class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md"> + New Task
            </a>
        </div>
    </div>
    {{-- cari, filter, dan urutkan --}}
    <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-wrap items-end gap-3 mb-6">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search title or description..."
               class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 w-full sm:w-64">

        <select name="status" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
            <option value="">All Status</option>
            @foreach(['todo' => 'Todo', 'in_progress' => 'In Progress', 'done' => 'Done'] as $key => $label)
                <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        <select name="priority" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
            <option value="">All Priority</option>
            @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'] as $key => $label)
                <option value="{{ $key }}" {{ request('priority') == $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        <select name="category_id" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
            @endforeach
        </select>

        <label class="text-sm text-gray-600">Due from
            <input type="date" name="due_from" value="{{ request('due_from') }}" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 block">
        </label>
        <label class="text-sm text-gray-600">Due to
            <input type="date" name="due_to" value="{{ request('due_to') }}" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 block">
        </label>

        <label class="text-sm text-gray-600">Sort by
            <select name="sort" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 block">
                @foreach(['created_at' => 'Created', 'due_date' => 'Due date', 'title' => 'Title', 'priority' => 'Priority', 'status' => 'Status'] as $key => $label)
                    <option value="{{ $key }}" {{ $sort == $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <select name="direction" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
            <option value="desc" {{ $direction == 'desc' ? 'selected' : '' }}>Descending</option>
            <option value="asc" {{ $direction == 'asc' ? 'selected' : '' }}>Ascending</option>
        </select>

        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg shadow-md">Apply</button>
        <a href="{{ route('tasks.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-2 px-4 rounded-lg shadow-md">Reset</a>
    </form>



    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="card-table min-w-full table-auto border-collapse">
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
                        <td data-label="Title" class="px-4 py-2 font-medium text-gray-800">{{ $task->title }}</td>
                        <td data-label="Priority" class="px-4 py-2">{{ ucfirst($task->priority) }}</td>
                        <td data-label="Status" class="px-4 py-2">{{ ucfirst(str_replace('_', ' ', $task->status)) }}</td>
                        <td data-label="Due" class="px-4 py-2">{{ $task->due_date ?? '-' }}</td>
                        <td data-label="Category" class="px-4 py-2">{{ $task->category->name ?? '-' }}</td>
                        <td data-label="Creator" class="px-4 py-2">{{ $task->creator->name }}</td>
                        <td data-label="Assigned To" class="px-4 py-2">{{ $task->assignedTo->name ?? '-' }}</td>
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
                    <tr><td colspan="8" class="px-4 py-4 text-center text-gray-500">No tasks found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- pagination --}}
    <div class="mt-4">{{ $tasks->links() }}</div>
</div>
@endsection
