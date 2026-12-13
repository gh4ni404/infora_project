<?php

namespace App\Http\Requests\Pembelajaran;

use App\Models\School;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSesiPelajaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        $schoolId = $this->user()?->school_id ?? School::currentId();

        return [
            'tindakan' => ['required', Rule::in(['batal', 'ganti'])],
            'alasan_perubahan' => ['required', 'string', 'max:1000'],
            'tanggal' => ['exclude_unless:tindakan,ganti', 'required', 'date_format:Y-m-d'],
            'jam_mulai' => ['exclude_unless:tindakan,ganti', 'required', 'date_format:H:i'],
            'jam_selesai' => ['exclude_unless:tindakan,ganti', 'required', 'date_format:H:i', 'after:jam_mulai'],
            'gtk_id' => ['exclude_unless:tindakan,ganti', 'required', 'integer', Rule::exists('gtks', 'id')->where('school_id', $schoolId)->where('is_active', true)->whereNull('deleted_at')],
            'ruangan' => ['exclude_unless:tindakan,ganti', 'required', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.required' => ':attribute wajib diisi.', '*.string' => ':attribute harus berupa teks.',
            '*.date_format' => 'Format :attribute tidak valid.', '*.max' => ':attribute terlalu panjang.',
            'tindakan.in' => 'Pilih pembatalan atau pertemuan pengganti.',
            'gtk_id.integer' => 'Guru pengganti tidak valid.',
            'gtk_id.exists' => 'Guru pengganti harus aktif dan berasal dari sekolah ini.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'tindakan' => 'Tindakan', 'alasan_perubahan' => 'Alasan perubahan', 'tanggal' => 'Tanggal pengganti',
            'jam_mulai' => 'Jam mulai', 'jam_selesai' => 'Jam selesai', 'gtk_id' => 'Guru pengganti', 'ruangan' => 'Ruang',
        ];
    }
}
