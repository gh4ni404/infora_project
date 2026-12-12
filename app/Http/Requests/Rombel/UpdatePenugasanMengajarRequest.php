<?php

namespace App\Http\Requests\Rombel;

use App\Models\School;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdatePenugasanMengajarRequest extends StorePenugasanMengajarRequest
{
    public function authorize(): bool
    {
        $schoolId = $this->user()?->school_id ?? School::currentId();

        return parent::authorize() && (int) $this->route('penugasan')->school_id === (int) $schoolId;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [...parent::rules(), 'lock_version' => ['required', 'integer', 'min:1']];
    }
}
