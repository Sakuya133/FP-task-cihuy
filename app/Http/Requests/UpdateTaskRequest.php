<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

// validasi update task
class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = Task::findOrFail($this->route('task'));

        // cek apakah task ini punya user yang login (pembuat, assignee, atau admin)
        return $task->creator_id == auth()->id()
            || $task->assigned_to == auth()->id()
            || auth()->user()->role == 'admin';
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date',
            'category_id' => 'nullable|exists:categories,id',
            'assigned_to' => 'nullable|exists:users,id',
            'status' => 'required|in:todo,in_progress,done',
        ];
    }
}
