<?php

namespace App\Http\Requests\Pembelajaran;

use App\Models\School;
use Illuminate\Foundation\Http\FormRequest;

class DestroyJadwalPelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (int) $this->route('jadwal')->school_id === (int) ($this->user()?->school_id ?? School::currentId());
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return ['lock_version' => ['required', 'integer', 'min:1']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lock_version.required' => 'Versi jadwal wajib tersedia. Muat ulang halaman.',
            'lock_version.integer' => 'Versi jadwal tidak valid.', 'lock_version.min' => 'Versi jadwal tidak valid.',
        ];
    }
}
