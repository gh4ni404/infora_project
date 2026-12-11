<?php

namespace App\Http\Requests\KonfigurasiSekolah;

use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQrRegistrationRequest extends FormRequest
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
            'murid_id' => ['required', 'integer', Rule::exists('murids', 'id')->where(fn ($query) => $query
                ->where('school_id', $this->user()?->school_id ?: School::currentId())
                ->where('is_active', true)->whereNull('deleted_at'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['murid_id.required' => 'Pilih murid yang akan didaftarkan.', 'murid_id.exists' => 'Murid aktif tidak ditemukan pada sekolah ini.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['murid_id' => 'Murid'];
    }
}
