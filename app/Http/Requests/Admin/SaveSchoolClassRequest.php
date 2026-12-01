<?php

namespace App\Http\Requests\Admin;

use App\Models\SchoolClass;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A class and its breaks for each school day, written one per line as
 * "08:45-09:00". A single text instead of one per day applies to every day.
 */
class SaveSchoolClassRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique(SchoolClass::class)->ignore($this->route('schoolClass'))],
            'breaks' => ['required', 'array'],
            'breaks.*' => ['nullable', 'string', 'max:2000'],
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

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('breaks'))) {
            $this->merge(['breaks' => array_fill_keys(config('booking.days'), $this->input('breaks'))]);
        }
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach (config('booking.days') as $day) {
                    $dayName = self::dayName($day);

                    foreach ($this->lines($day) as $line) {
                        if (! preg_match('/^([01]?\d|2[0-3])[:.][0-5]\d\s*[-–\/]\s*([01]?\d|2[0-3])[:.][0-5]\d$/u', $line)) {
                            $validator->errors()->add('breaks', "{$dayName}: \"{$line}\" non è una pausa valida: scrivila come 08:45-09:00.");

                            return;
                        }
                    }

                    $previous = null;

                    foreach ($this->parsedBreaks()[$day] as $break) {
                        if ($break['start'] >= $break['end']) {
                            $validator->errors()->add('breaks', "{$dayName}: la pausa {$break['start']}-{$break['end']} finisce prima di iniziare.");

                            return;
                        }

                        if ($previous && $break['start'] < $previous['end']) {
                            $validator->errors()->add('breaks', "{$dayName}: le pause {$previous['start']}-{$previous['end']} e {$break['start']}-{$break['end']} si sovrappongono.");

                            return;
                        }

                        $previous = $break;
                    }
                }

                if (collect($this->parsedBreaks())->flatten(1)->isEmpty()) {
                    $validator->errors()->add('breaks', 'Inserisci almeno una pausa.');
                }
            },
        ];
    }

    /**
     * The breaks of each school day, sorted by start time.
     *
     * @return array<int, array<int, array{start: string, end: string}>>
     */
    public function parsedBreaks(): array
    {
        return collect(config('booking.days'))
            ->mapWithKeys(fn (int $day) => [$day => collect($this->lines($day))
                ->map(function (string $line) {
                    [$start, $end] = preg_split('/\s*[-–\/]\s*/u', $line);

                    return ['start' => self::normaliseTime($start), 'end' => self::normaliseTime($end)];
                })
                ->unique('start')
                ->sortBy('start')
                ->values()
                ->all(),
            ])
            ->all();
    }

    public static function dayName(int $day): string
    {
        return ucfirst(CarbonImmutable::now()->startOfWeek()->addDays($day - 1)->translatedFormat('l'));
    }

    /**
     * "9.45" becomes "09:45".
     */
    protected static function normaliseTime(string $time): string
    {
        [$hours, $minutes] = preg_split('/[:.]/', $time);

        return str_pad($hours, 2, '0', STR_PAD_LEFT).':'.$minutes;
    }

    /**
     * @return array<int, string>
     */
    protected function lines(int $day): array
    {
        $text = (string) ($this->input('breaks')[$day] ?? $this->input('breaks')[(string) $day] ?? '');

        return collect(preg_split('/\R/u', $text))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
