<?php

namespace App\Http\Requests\Rombel;

use App\Http\Requests\Concerns\ResolvesSingleSchoolInput;
use App\Models\Gtk;
use App\Models\School;
use App\Models\Semester;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePenugasanMengajarRequest extends FormRequest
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

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $schoolId = (int) $this->input('school_id');
        $tahunAjaranId = (int) $this->input('tahun_ajaran_id');
        $currentSchoolId = $this->user()?->school_id ?? School::currentId();
        $active = $this->boolean('is_active');

        return [
            'school_id' => ['required', 'integer', Rule::exists('schools', 'id')->where('id', $currentSchoolId)],
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajaran', 'id')->where('school_id', $schoolId)],
            'semester_id' => ['required', 'integer', Rule::exists('semester', 'id')->where('tahun_ajaran_id', $tahunAjaranId)],
            'kelas_id' => [
                'required', 'integer',
                Rule::exists('kelas', 'id')->where(function (Builder $query) use ($schoolId, $tahunAjaranId, $active): void {
                    $query->where('school_id', $schoolId)->where('tahun_ajaran_id', $tahunAjaranId);
                    if ($active) {
                        $query->where('is_active', true);
                    }
                }),
            ],
            'gtk_id' => [
                'required', 'integer',
                Rule::exists('gtks', 'id')->where(function (Builder $query) use ($schoolId, $active): void {
                    $query->where('school_id', $schoolId)->whereNull('deleted_at');
                    if ($active) {
                        $query->where('is_active', true);
                    }
                }),
            ],
            'mapel_id' => [
                'required', 'integer',
                Rule::exists('mapel', 'id')->where(function (Builder $query) use ($schoolId, $active): void {
                    $query->where('school_id', $schoolId);
                    if ($active) {
                        $query->where('is_active', true);
                    }
                }),
            ],
            'jp_per_minggu' => ['required', 'integer', 'between:1,255'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'is_active' => ['boolean'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! Gtk::query()->pendidik()->whereKey($this->input('gtk_id'))->exists()) {
                $validator->errors()->add('gtk_id', 'GTK yang dipilih harus memiliki penugasan sebagai pendidik.');
            }

            $semester = Semester::query()->findOrFail($this->input('semester_id'));
            foreach (['tanggal_mulai', 'tanggal_selesai'] as $field) {
                $date = (string) $this->input($field);
                if ($date < $semester->tanggal_mulai->toDateString() || $date > $semester->tanggal_selesai->toDateString()) {
                    $validator->errors()->add($field, 'Masa berlaku penugasan harus berada dalam rentang tanggal semester yang dipilih.');
                }
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.required' => ':attribute wajib diisi.',
            '*.integer' => ':attribute harus berupa angka bulat.',
            'school_id.exists' => 'Sekolah yang dipilih tidak sesuai dengan sekolah aktif.',
            'tahun_ajaran_id.exists' => 'Tahun ajaran harus berasal dari sekolah yang sama.',
            'semester_id.exists' => 'Semester harus berasal dari tahun ajaran yang dipilih.',
            'kelas_id.exists' => 'Kelas harus berasal dari sekolah dan tahun ajaran yang sama serta aktif untuk penugasan aktif.',
            'gtk_id.exists' => 'Guru harus berasal dari sekolah yang sama serta aktif untuk penugasan aktif.',
            'mapel_id.exists' => 'Mata pelajaran harus berasal dari sekolah yang sama serta aktif untuk penugasan aktif.',
            'jp_per_minggu.between' => 'Jumlah JP per minggu harus antara 1 dan 255.',
            '*.date_format' => ':attribute harus berupa tanggal yang valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'is_active.boolean' => 'Status penugasan harus berupa aktif atau nonaktif.',
            'keterangan.string' => 'Keterangan harus berupa teks.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
            'lock_version.required' => 'Versi penugasan wajib tersedia. Muat ulang halaman sebelum menyimpan.',
            'lock_version.integer' => 'Versi penugasan tidak valid. Muat ulang halaman sebelum menyimpan.',
            'lock_version.min' => 'Versi penugasan tidak valid. Muat ulang halaman sebelum menyimpan.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'school_id' => 'Sekolah', 'tahun_ajaran_id' => 'Tahun ajaran', 'semester_id' => 'Semester',
            'kelas_id' => 'Kelas', 'gtk_id' => 'Guru', 'mapel_id' => 'Mata pelajaran',
            'jp_per_minggu' => 'Jumlah JP per minggu', 'tanggal_mulai' => 'Tanggal mulai',
            'tanggal_selesai' => 'Tanggal selesai', 'is_active' => 'Status penugasan',
            'keterangan' => 'Keterangan', 'lock_version' => 'Versi penugasan',
        ];
    }
}
