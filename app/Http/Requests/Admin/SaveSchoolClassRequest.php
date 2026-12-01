<?php

namespace App\Http\Requests\Admin;

use App\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A class and its breaks, written one per line as "08:45-09:00".
 */
class SaveSchoolClassRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $schoolClass = $this->route('schoolClass');

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique(SchoolClass::class)->ignore($schoolClass)],
            'breaks' => ['required', 'string', 'max:2000'],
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
            'breaks.required' => 'Inserisci almeno una pausa.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('breaks')) {
                    return;
                }

                foreach ($this->lines() as $line) {
                    if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d\s*[-–]\s*([01]\d|2[0-3]):[0-5]\d$/u', $line)) {
                        $validator->errors()->add('breaks', "\"{$line}\" non è una pausa valida: scrivila come 08:45-09:00.");

                        return;
                    }
                }

                $previous = null;

                foreach ($this->parsedBreaks() as $break) {
                    if ($break['start'] >= $break['end']) {
                        $validator->errors()->add('breaks', "La pausa {$break['start']}-{$break['end']} finisce prima di iniziare.");

                        return;
                    }

                    if ($previous && $break['start'] < $previous['end']) {
                        $validator->errors()->add('breaks', "Le pause {$previous['start']}-{$previous['end']} e {$break['start']}-{$break['end']} si sovrappongono.");

                        return;
                    }

                    $previous = $break;
                }
            },
        ];
    }

    /**
     * The breaks, sorted by start time.
     *
     * @return array<int, array{start: string, end: string}>
     */
    public function parsedBreaks(): array
    {
        return collect($this->lines())
            ->map(function (string $line) {
                [$start, $end] = preg_split('/\s*[-–]\s*/u', $line);

                return ['start' => $start, 'end' => $end];
            })
            ->unique('start')
            ->sortBy('start')
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected function lines(): array
    {
        return collect(preg_split('/\R/u', $this->string('breaks')->toString()))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
