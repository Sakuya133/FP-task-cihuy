<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// validasi update kategori
class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
        ];
    }
}
