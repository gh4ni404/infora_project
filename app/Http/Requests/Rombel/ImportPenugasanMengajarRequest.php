<?php

namespace App\Http\Requests\Rombel;

use App\Http\Requests\Concerns\ResolvesSingleSchoolInput;
use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator as RowValidator;

class ImportPenugasanMengajarRequest extends FormRequest
{
    use ResolvesSingleSchoolInput;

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
            'semester_id' => ['required', 'integer', Rule::exists('semester', 'id')->where('tahun_ajaran_id', (int) $this->input('tahun_ajaran_id'))],
        ];
    }

    /** @param array<string, mixed> $data */
    public function rowValidator(array $data): RowValidator
    {
        $rowRequest = StorePenugasanMengajarRequest::create('/', 'POST', $data);
        $rowRequest->setUserResolver($this->getUserResolver());
        $validator = Validator::make($data, $rowRequest->rules(), $rowRequest->messages(), $rowRequest->attributes());

        foreach ($rowRequest->after() as $callback) {
            $validator->after($callback);
        }

        return $validator;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas Excel atau CSV yang akan diimpor.',
            'file.file' => 'Berkas yang diunggah tidak valid.',
            'file.mimes' => 'Format berkas harus berupa Excel (.xlsx, .xls) atau CSV (.csv).',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
            'school_id.exists' => 'Sekolah tujuan impor tidak sesuai dengan sekolah aktif.',
            'tahun_ajaran_id.exists' => 'Tahun ajaran tujuan harus berasal dari sekolah yang sama.',
            'semester_id.exists' => 'Semester tujuan harus berasal dari tahun ajaran yang dipilih.',
            '*.required' => ':attribute wajib diisi.',
            '*.integer' => ':attribute harus berupa angka bulat.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'file' => 'Berkas impor', 'school_id' => 'Sekolah',
            'tahun_ajaran_id' => 'Tahun ajaran tujuan', 'semester_id' => 'Semester tujuan',
        ];
    }
}
