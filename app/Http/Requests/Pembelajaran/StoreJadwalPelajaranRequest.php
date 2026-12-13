<?php

namespace App\Http\Requests\Pembelajaran;

use App\Http\Requests\Concerns\ResolvesSingleSchoolInput;
use App\Models\School;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreJadwalPelajaranRequest extends FormRequest
{
    use ResolvesSingleSchoolInput;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeSingleSchoolId();
        $this->merge(['is_active' => $this->input('is_active', false)]);
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $schoolId = $this->user()?->school_id ?? School::currentId();

        return [
            'school_id' => ['required', 'integer', Rule::exists('schools', 'id')->where('id', $schoolId)],
            'penugasan_mengajar_id' => ['required', 'integer', Rule::exists('penugasan_mengajar', 'id')->where('school_id', $schoolId)],
            'hari' => ['required', 'integer', 'between:1,7'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'jumlah_jp' => ['required', 'integer', 'between:1,255'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.required' => ':attribute wajib diisi.', '*.integer' => ':attribute harus berupa angka bulat.',
            '*.date_format' => 'Format :attribute tidak valid.', '*.string' => ':attribute harus berupa teks.',
            'school_id.exists' => 'Sekolah tidak sesuai dengan sekolah aktif.',
            'penugasan_mengajar_id.exists' => 'Penugasan mengajar tidak ditemukan pada sekolah ini.',
            'hari.between' => 'Pilih hari Senin sampai Minggu.',
            'jumlah_jp.between' => 'Jumlah JP harus antara 1 dan 255.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'is_active.boolean' => 'Status jadwal harus aktif atau nonaktif.',
            'lock_version.required' => 'Versi jadwal wajib tersedia. Muat ulang halaman.',
            'lock_version.integer' => 'Versi jadwal tidak valid.', 'lock_version.min' => 'Versi jadwal tidak valid.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'school_id' => 'Sekolah', 'penugasan_mengajar_id' => 'Penugasan mengajar', 'hari' => 'Hari',
            'jam_mulai' => 'Jam mulai', 'jam_selesai' => 'Jam selesai', 'jumlah_jp' => 'Jumlah JP',
            'tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai',
        ];
    }
}
