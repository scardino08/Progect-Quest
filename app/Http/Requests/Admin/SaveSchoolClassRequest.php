<?php

namespace App\Http\Requests\Admin;

use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSchoolClassRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique(SchoolClass::class)->ignore($this->route('schoolClass'))],
            'school_days' => ['required', 'array', 'min:1'],
            'school_days.*' => ['integer', Rule::in(array_keys(SchoolClass::WEEK_DAYS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Inserisci il nome della classe.',
            'name.unique' => 'Esiste già una classe con questo nome.',
            'school_days.required' => 'Scegli almeno un giorno di lezione.',
            'school_days.min' => 'Scegli almeno un giorno di lezione.',
            'school_days.*' => 'Giorno non valido.',
        ];
    }

    /**
     * The values to save: trimmed name and sorted lesson days.
     *
     * @return array{name: string, school_days: array<int, int>}
     */
    public function classData(): array
    {
        $days = array_values(array_unique(array_map('intval', $this->input('school_days'))));
        sort($days);

        return [
            'name' => $this->string('name')->trim()->toString(),
            'school_days' => $days,
        ];
    }
}
