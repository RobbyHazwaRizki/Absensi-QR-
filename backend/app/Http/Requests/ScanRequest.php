<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin', 'petugas_scan') ?? false;
    }

    public function rules(): array
    {
        return [
            'qr_token'     => ['nullable', 'string', 'max:100', 'required_without:nis'],
            'nis'          => ['nullable', 'string', 'max:30', 'required_without:qr_token'],
            'device_token' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return [
            'qr_token.required_without' => 'Token QR atau NIS wajib diisi.',
            'nis.required_without'      => 'Token QR atau NIS wajib diisi.',
        ];
    }
}
