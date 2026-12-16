@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="font-mono">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Dashboard</h1>
        <a href="{{ route('tasks.create') }}" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded-lg">+ Add Task</a>
    </div>

    {{-- kartu ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-gray-500">Total Tasks</p>
            <p class="text-3xl font-bold">{{ $total }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-gray-500">Overdue</p>
            <p class="text-3xl font-bold text-red-600">{{ $overdue }}</p>
        </div>
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-gray-500">Due in 7 Days</p>
            <p class="text-3xl font-bold text-yellow-600">{{ $upcomingTasks->count() }}</p>
        </div>
    </div>

    {{-- per status --}}
    <h2 class="font-bold text-gray-700 mb-2">By Status</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
        @foreach ($statusCounts as $label => $count)
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-gray-500">{{ $label }}</p>
                <p class="text-2xl font-bold">{{ $count }}</p>
            </div>
        @endforeach
    </div>

    {{-- per prioritas --}}
    <h2 class="font-bold text-gray-700 mb-2">By Priority</h2>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        @foreach ($priorityCounts as $label => $count)
            <div class="bg-white rounded-lg shadow p-4">
                <p class="text-gray-500">{{ $label }}</p>
                <p class="text-2xl font-bold">{{ $count }}</p>
            </div>
        @endforeach
    </div>

    {{-- grafik Chart.js --}}
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <h2 class="font-bold text-gray-700 mb-2">Tasks per Category</h2>
        <div class="relative h-64">
            <canvas id="categoryChart"
                data-labels="{{ json_encode(array_keys($categoryCounts)) }}"
                data-values="{{ json_encode(array_values($categoryCounts)) }}"></canvas>
        </div>
    </div>

    {{-- daftar deadline terdekat --}}
    <div class="bg-white rounded-lg shadow p-4">
        <h2 class="font-bold text-gray-700 mb-2">Upcoming Deadlines</h2>
        @forelse ($upcomingTasks as $task)
            <div class="flex justify-between gap-3 border-b py-2">
                <a href="{{ route('tasks.edit', $task->id) }}" class="text-blue-600 hover:underline">{{ $task->title }}</a>
                <span class="text-gray-500 whitespace-nowrap">{{ $task->due_date }}</span>
            </div>
        @empty
            <p class="text-gray-500">No deadlines in the next 7 days.</p>
        @endforelse
    </div>
</div>
@endsection
