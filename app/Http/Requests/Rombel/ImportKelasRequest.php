<?php

namespace App\Http\Requests\Rombel;

use App\Models\Kelas;
use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ImportKelasRequest extends StoreKelasRequest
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
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajaran', 'id')->where('school_id', $schoolId)],
        ];
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rowRules(?Kelas $kelas): array
    {
        $rules = parent::rules();
        unset($rules['is_active'], $rules['keterangan']);
        $rules['kode'] = ['required', 'string', 'max:50'];
        $rules['nama'] = [
            'required', 'string', 'max:100',
            Rule::unique('kelas', 'nama')->ignore($kelas?->id)
                ->where('school_id', (int) $this->input('school_id'))
                ->where('tahun_ajaran_id', (int) $this->input('tahun_ajaran_id')),
        ];

        return $rules;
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
            'kode.required' => 'Kode kelas wajib diisi.',
            'tingkatan_id.required' => 'Kode tingkatan wajib diisi.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'file' => 'Berkas impor', 'school_id' => 'Sekolah', 'tahun_ajaran_id' => 'Tahun ajaran',
            'kode' => 'Kode kelas', 'nama' => 'Nama kelas', 'tingkatan_id' => 'Tingkatan',
            'jurusan_id' => 'Jurusan', 'wali_kelas_id' => 'Wali kelas', 'ruangan' => 'Ruangan', 'kapasitas' => 'Kapasitas',
        ];
    }
}
