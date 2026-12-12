<?php

namespace App\Http\Requests\Master;

use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ImportMapelRequest extends StoreMapelRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeSingleSchoolId();
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $schoolId = $this->user()?->school_id ?? School::currentId();

        return [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'school_id' => ['required', 'integer', Rule::exists('schools', 'id')->where('id', $schoolId)],
        ];
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rowRules(): array
    {
        $rules = parent::rules();
        unset($rules['singkatan'], $rules['is_active'], $rules['keterangan']);

        return [...$rules, 'beban_jam' => ['required', 'integer', 'between:1,20']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'file.required' => 'Pilih berkas Excel atau CSV yang akan diimpor.',
            'file.file' => 'Berkas yang diunggah tidak valid.',
            'file.mimes' => 'Format berkas harus berupa Excel (.xlsx, .xls) atau CSV (.csv).',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
            'school_id.exists' => 'Sekolah tujuan impor tidak sesuai dengan sekolah aktif.',
            'beban_jam.required' => 'Beban jam (JP) wajib diisi.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'file' => 'Berkas impor', 'school_id' => 'Sekolah', 'kode' => 'Kode mata pelajaran',
            'nama' => 'Nama mata pelajaran', 'kelompok' => 'Kelompok mata pelajaran',
            'beban_jam' => 'Beban jam (JP)', 'jurusan_id' => 'Jurusan',
        ];
    }
}
