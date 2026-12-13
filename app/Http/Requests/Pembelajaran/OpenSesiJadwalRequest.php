<?php

namespace App\Http\Requests\Pembelajaran;

use Illuminate\Foundation\Http\FormRequest;

class OpenSesiJadwalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return ['tanggal' => ['required', 'date_format:Y-m-d']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['tanggal.required' => 'Tanggal pertemuan wajib diisi.', 'tanggal.date_format' => 'Tanggal pertemuan tidak valid.'];
    }
}
