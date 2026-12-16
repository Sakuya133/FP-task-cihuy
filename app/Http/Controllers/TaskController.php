<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    // ambil daftar task + filter
    public function index(Request $request){
    $query = Task::with('category');

    // user biasa cuma lihat task buatannya atau yang di-assign ke dia
    if (Auth::user()->role != 'admin') {
        $query->where(function ($q) {
            $q->where('creator_id', Auth::id())->orWhere('assigned_to', Auth::id());
        });
    }

    // 🔍 Search
    if ($request->filled('search')) {
        $query->where('title', 'like', '%' . $request->search . '%');
    }

    // 🗂️ Filter by status
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // 🏷️ Filter by category
    if ($request->filled('category_id')) {
        $query->where('category_id', $request->category_id);
    }

    $tasks = $query->get();
    $categories = Category::all();

    return view('tasks.index', compact('tasks', 'categories'));
}

    public function dashboard(Request $request)
{
    $query = Task::with('category');

    // user biasa cuma lihat task buatannya atau yang di-assign ke dia
    if (Auth::user()->role != 'admin') {
        $query->where(function ($q) {
            $q->where('creator_id', Auth::id())->orWhere('assigned_to', Auth::id());
        });
    }

    // 🔍 Search by title
    if ($request->filled('search')) {
        $query->where('title', 'like', '%' . $request->search . '%');
    }

    // 🔘 Filter by status
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // ⚙️ Filter by priority
    if ($request->filled('priority')) {
        $query->where('priority', $request->priority);
    }

    $tasks = $query->latest()->get();

    return view('dashboard', compact('tasks'));
}



    public function create()
    {
        $categories = Category::all();
        return view('tasks.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'priority' => 'required|in:low,medium,high',
        ]);

        Task::create([
            'title' => $request->title,
            'description' => $request->description,
            'priority' => $request->priority,
            'status' => 'todo',
            'due_date' => $request->due_date,
            'creator_id' => Auth::id(),
            'assigned_to' => $request->assigned_to,
            'category_id' => $request->category_id,
        ]);

        return redirect()->route('tasks.index')->with('success', 'Task created successfully!');
    }

    public function edit($id)
    {
        $task = Task::findOrFail($id);

        // cek apakah task ini punya user yang login (pembuat, assignee, atau admin)
        if ($task->creator_id != auth()->id() && $task->assigned_to != auth()->id() && auth()->user()->role != 'admin') {
            abort(403);
        }

        $categories = Category::all();
        return view('tasks.edit', compact('task', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $task = Task::findOrFail($id);

        // cek apakah task ini punya user yang login (pembuat, assignee, atau admin)
        if ($task->creator_id != auth()->id() && $task->assigned_to != auth()->id() && auth()->user()->role != 'admin') {
            abort(403);
        }

        $task->update($request->only('title', 'description', 'priority', 'status', 'due_date', 'category_id'));
        return redirect()->route('tasks.index')->with('success', 'Task updated successfully!');
    }

    public function destroy($id)
    {
        $task = Task::findOrFail($id);

        // hapus cuma boleh pembuat task atau admin
        if ($task->creator_id != auth()->id() && auth()->user()->role != 'admin') {
            abort(403);
        }

        $task->delete();
        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully!');
    }
}
