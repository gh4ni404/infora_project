<?php

namespace App\Http\Requests\AbsensiKbm;

use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQrAttendanceRequest extends FormRequest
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
        return [
            'qr_code' => ['required', 'string', 'regex:/^INFORA:QR:[A-Za-z0-9]{48}$/'],
            'cakupan' => ['required', 'in:harian,pelajaran'],
            'mode' => ['required_if:cakupan,harian', 'nullable', 'in:masuk,pulang'],
            'jam_batas_masuk' => ['nullable', 'date_format:H:i'],
            'sesi_id' => ['required_if:cakupan,pelajaran', 'nullable', 'integer',
                Rule::exists('sesi_absensi_murids', 'id')->where('school_id', $this->user()?->school_id ?: School::currentId())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'qr_code.required' => 'Pindai QR murid terlebih dahulu.',
            'qr_code.regex' => 'QR ini bukan QR absensi murid INFORA.',
            'cakupan.required' => 'Pilih jenis absensi.', 'cakupan.in' => 'Jenis absensi tidak valid.',
            'mode.required_if' => 'Pilih absen masuk atau pulang.', 'mode.in' => 'Mode harus masuk atau pulang.',
            'jam_batas_masuk.date_format' => 'Format batas jam masuk harus HH:MM.',
            'sesi_id.required_if' => 'Pilih sesi pelajaran terlebih dahulu.',
            'sesi_id.exists' => 'Sesi pelajaran tidak ditemukan pada sekolah ini.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['qr_code' => 'Kode QR', 'cakupan' => 'Jenis Absensi', 'mode' => 'Mode Absensi', 'sesi_id' => 'Sesi Pelajaran', 'jam_batas_masuk' => 'Batas Jam Masuk'];
    }
}
