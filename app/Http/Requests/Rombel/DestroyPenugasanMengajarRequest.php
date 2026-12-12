<?php

namespace App\Http\Requests\Rombel;

use App\Models\School;
use Illuminate\Foundation\Http\FormRequest;

class DestroyPenugasanMengajarRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schoolId = $this->user()?->school_id ?? School::currentId();

        return $this->user() !== null && (int) $this->route('penugasan')->school_id === (int) $schoolId;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['lock_version' => ['required', 'integer', 'min:1']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lock_version.required' => 'Versi penugasan wajib tersedia. Muat ulang halaman sebelum menghapus.',
            'lock_version.integer' => 'Versi penugasan tidak valid. Muat ulang halaman sebelum menghapus.',
            'lock_version.min' => 'Versi penugasan tidak valid. Muat ulang halaman sebelum menghapus.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['lock_version' => 'Versi penugasan'];
    }
}
