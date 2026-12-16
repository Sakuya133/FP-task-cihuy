<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Category;
use App\Models\User;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    // ambil data task + filter
    private function filterTasks(Request $request)
    {
        $query = Task::with('category', 'creator', 'assignedTo');

        // user biasa cuma lihat task buatannya atau yang di-assign ke dia
        if (Auth::user()->role != 'admin') {
            $query->where(function ($q) {
                $q->where('creator_id', Auth::id())->orWhere('assigned_to', Auth::id());
            });
        }

        // cari di judul atau deskripsi
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                    ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // filter prioritas
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        // filter kategori
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // filter rentang deadline
        if ($request->filled('due_from')) {
            $query->whereDate('due_date', '>=', $request->due_from);
        }
        if ($request->filled('due_to')) {
            $query->whereDate('due_date', '<=', $request->due_to);
        }

        return $query;
    }

    // daftar task
    public function index(Request $request)
    {
        // urutan: cuma kolom ini yang boleh dipakai
        $sort = 'created_at';
        if (in_array($request->sort, ['title', 'priority', 'status', 'due_date', 'created_at'])) {
            $sort = $request->sort;
        }
        $direction = $request->direction == 'asc' ? 'asc' : 'desc';

        $tasks = $this->filterTasks($request)
            ->orderBy($sort, $direction)
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::all();

        return view('tasks.index', compact('tasks', 'categories', 'sort', 'direction'));
    }

    // halaman dashboard
    public function dashboard(Request $request)
    {
        $tasks = $this->filterTasks($request)->latest()->get();

        return view('dashboard', compact('tasks'));
    }

    // form tambah task
    public function create()
    {
        $categories = Category::all();
        $users = User::orderBy('name')->get();
        return view('tasks.create', compact('categories', 'users'));
    }

    // simpan task
    public function store(StoreTaskRequest $request)
    {
        $data = $request->validated();
        $data['status'] = 'todo';
        $data['creator_id'] = Auth::id();

        Task::create($data);

        return redirect()->route('tasks.index')->with('success', 'Task created successfully!');
    }

    // form edit task
    public function edit($id)
    {
        $task = Task::findOrFail($id);

        // cek apakah task ini punya user yang login (pembuat, assignee, atau admin)
        if ($task->creator_id != auth()->id() && $task->assigned_to != auth()->id() && auth()->user()->role != 'admin') {
            abort(403);
        }

        $categories = Category::all();
        $users = User::orderBy('name')->get();
        return view('tasks.edit', compact('task', 'categories', 'users'));
    }

    // update task
    public function update(UpdateTaskRequest $request, $id)
    {
        // hak akses sudah dicek di UpdateTaskRequest
        $task = Task::findOrFail($id);
        $data = $request->validated();

        // yang boleh ganti assignee cuma pembuat task atau admin
        if ($task->creator_id != auth()->id() && auth()->user()->role != 'admin') {
            unset($data['assigned_to']);
        }

        $task->update($data);

        return redirect()->route('tasks.index')->with('success', 'Task updated successfully!');
    }

    // hapus task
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
