<?php

namespace App\Http\Requests\AbsensiKbm;

use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSesiAbsensiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $schoolId = $this->user()?->school_id ?: School::currentId();

        return [
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')->where('school_id', $schoolId)->where('is_active', true)],
            'mapel_id' => ['required', 'integer', Rule::exists('mapel', 'id')->where('school_id', $schoolId)->where('is_active', true)],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Pilih kelas untuk sesi pelajaran.', 'kelas_id.exists' => 'Kelas aktif tidak ditemukan pada sekolah ini.',
            'mapel_id.required' => 'Pilih mata pelajaran.', 'mapel_id.exists' => 'Mata pelajaran aktif tidak ditemukan pada sekolah ini.',
            'tanggal.required' => 'Tanggal sesi wajib diisi.', 'tanggal.date_format' => 'Tanggal sesi tidak valid.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.', 'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.', 'jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['kelas_id' => 'Kelas', 'mapel_id' => 'Mata Pelajaran', 'tanggal' => 'Tanggal', 'jam_mulai' => 'Jam Mulai', 'jam_selesai' => 'Jam Selesai'];
    }
}
