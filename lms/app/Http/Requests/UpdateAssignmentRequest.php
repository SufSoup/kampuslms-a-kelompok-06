<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isAdmin = $this->user()?->role === 'admin';

        return [
            'course_id' => $isAdmin
                ? ['sometimes', 'required', 'integer', 'exists:courses,id']
                : ['nullable'],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['required', 'string'],
            'due_at' => ['required', 'date'],
            'max_score' => ['required', 'integer', 'min:1', 'max:100'],
            'allow_late' => ['required', 'boolean'],
            'status' => ['required', 'in:draft,published'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Mata kuliah wajib dipilih.',
            'course_id.integer' => 'Mata kuliah yang dipilih tidak valid.',
            'course_id.exists' => 'Mata kuliah yang dipilih tidak ditemukan.',
        ];
    }
}
