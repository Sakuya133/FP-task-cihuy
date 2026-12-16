<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Task Report</title>
    <style>
        /* dompdf tidak bisa baca Tailwind, jadi pakai CSS biasa */
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        h1 { margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #999; padding: 5px; text-align: left; }
        th { background: #ddd; }
        .summary { width: 40%; }
    </style>
</head>
<body>
    {{-- header laporan --}}
    <h1>Task Report</h1>
    <div>User: {{ auth()->user()->name }}</div>
    <div>Period: {{ $period }}</div>
    <div>Printed: {{ now()->format('d M Y H:i T') }}</div>

    {{-- tabel task --}}
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Title</th>
                <th>Category</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Due Date</th>
                <th>Creator</th>
                <th>Assigned To</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tasks as $task)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $task->title }}</td>
                    <td>{{ $task->category->name ?? '-' }}</td>
                    <td>{{ ucfirst($task->priority) }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $task->status)) }}</td>
                    <td>{{ $task->due_date ?? '-' }}</td>
                    <td>{{ $task->creator->name }}</td>
                    <td>{{ $task->assignedTo->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No tasks found.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- total per status --}}
    <table class="summary">
        <tr><th>Status</th><th>Total</th></tr>
        @foreach ($statusTotals as $status => $total)
            <tr><td>{{ $status }}</td><td>{{ $total }}</td></tr>
        @endforeach
        <tr><th>All tasks</th><th>{{ $tasks->count() }}</th></tr>
    </table>
</body>
</html>
