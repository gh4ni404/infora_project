<?php

namespace App\Http\Requests\Rombel;

use App\Models\School;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMappingRombelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('murid_ids')) {
            $this->merge(['murid_ids' => []]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $schoolId = $this->user()?->school_id ?: School::currentId();

        return [
            'kelas_id' => [
                'bail', 'required', 'integer',
                Rule::exists('kelas', 'id')->where(fn (Builder $query) => $query
                    ->where('school_id', $schoolId)->where('is_active', true)),
            ],
            'murid_ids' => ['present', 'array', 'list'],
            'murid_ids.*' => [
                'bail', 'required', 'integer', 'distinct',
                Rule::exists('murids', 'id')->where(fn (Builder $query) => $query
                    ->where('school_id', $schoolId)->where('is_active', true)->whereNull('deleted_at')),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kelas_id.required' => 'Pilih kelas tujuan terlebih dahulu.',
            'kelas_id.integer' => 'Pilihan kelas tidak valid.',
            'kelas_id.exists' => 'Kelas aktif tidak ditemukan pada sekolah ini.',
            'murid_ids.present' => 'Daftar pilihan murid wajib tersedia.',
            'murid_ids.array' => 'Pilihan murid harus berupa daftar.',
            'murid_ids.list' => 'Format daftar pilihan murid tidak valid.',
            'murid_ids.*.required' => 'Pilihan murid tidak boleh kosong.',
            'murid_ids.*.integer' => 'Pilihan murid tidak valid.',
            'murid_ids.*.distinct' => 'Murid yang sama tidak boleh dipilih lebih dari sekali.',
            'murid_ids.*.exists' => 'Murid aktif tidak ditemukan pada sekolah ini.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['kelas_id' => 'Kelas tujuan', 'murid_ids' => 'Daftar murid', 'murid_ids.*' => 'Murid'];
    }
}
