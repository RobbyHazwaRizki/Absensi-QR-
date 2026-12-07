<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $studentId = $this->route('student')?->id;

        return [
            'nis'          => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($studentId)],
            'name'         => ['required', 'string', 'max:255'],
            'class_id'     => ['required', 'integer', 'exists:classes,id'],
            'parent_email' => ['nullable', 'email', 'max:255'],
            'photo'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active'    => ['sometimes', 'boolean'],
        ];
    }
}
