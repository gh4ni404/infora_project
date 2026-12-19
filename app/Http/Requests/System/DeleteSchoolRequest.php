<?php

namespace App\Http\Requests\System;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteSchoolRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'confirm_keyword' => ['required', 'string', Rule::in(['HAPUS'])],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['confirm_keyword' => 'konfirmasi penghapusan'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'confirm_keyword.required' => 'Ketik HAPUS untuk mengonfirmasi penghapusan permanen data sekolah.',
            'confirm_keyword.string' => 'Konfirmasi penghapusan harus berupa teks HAPUS.',
            'confirm_keyword.in' => 'Ketik HAPUS dengan huruf kapital untuk mengonfirmasi penghapusan.',
        ];
    }
}
