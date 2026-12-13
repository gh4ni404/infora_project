<?php

namespace App\Http\Requests\Pembelajaran;

use App\Models\School;

class UpdateJadwalPelajaranRequest extends StoreJadwalPelajaranRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && (int) $this->route('jadwal')->school_id === (int) ($this->user()?->school_id ?? School::currentId());
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [...parent::rules(), 'lock_version' => ['required', 'integer', 'min:1']];
    }
}
