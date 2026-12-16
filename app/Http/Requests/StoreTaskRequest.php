<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// validasi simpan task
class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'priority' => 'required|in:low,medium,high',
            'due_date' => 'nullable|date_format:Y-m-d',
            'category_id' => 'nullable|integer|exists:categories,id',
            'assigned_to' => 'nullable|integer|exists:users,id',
        ];
    }
}
