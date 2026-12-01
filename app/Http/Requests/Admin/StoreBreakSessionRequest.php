<?php

namespace App\Http\Requests\Admin;

use App\Models\BreakSession;
use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * Breaks of one class on one day, written one per line as "10:00-10:15"
 * (or "10.00 / 10.15").
 */
class StoreBreakSessionRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.app(BookingSchedule::class)->lastBookableDate()->toDateString()],
            'times' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'school_class_id.required' => 'Scegli la classe.',
            'date.required' => 'Scegli il giorno.',
            'date.after_or_equal' => 'Il giorno non può essere già passato.',
            'date.before_or_equal' => 'Si possono fissare pause al massimo '.config('booking.max_days_ahead').' giorni in anticipo.',
            'times.required' => 'Scrivi almeno un orario.',
        ];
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

                $schoolClass = SchoolClass::find($this->integer('school_class_id'));

                if (! $schoolClass->hasLessonsOn($this->sessionDate())) {
                    $validator->errors()->add('date', "La {$schoolClass->name} fa lezione solo {$schoolClass->schoolDaysLabel()}: scegli uno di questi giorni.");

                    return;
                }

                foreach ($this->lines() as $line) {
                    if (! preg_match('/^([01]?\d|2[0-3])[:.][0-5]\d\s*[-–\/]\s*([01]?\d|2[0-3])[:.][0-5]\d$/u', $line)) {
                        $validator->errors()->add('times', "\"{$line}\" non è un orario valido: scrivilo come 10:00-10:15.");

                        return;
                    }
                }

                $previous = null;

                foreach ($this->breaks() as $break) {
                    if ($break['start'] >= $break['end']) {
                        $validator->errors()->add('times', "La pausa {$break['start']}-{$break['end']} finisce prima di iniziare.");

                        return;
                    }

                    if ($previous && $break['start'] < $previous['end']) {
                        $validator->errors()->add('times', "Le pause {$previous['start']}-{$previous['end']} e {$break['start']}-{$break['end']} si sovrappongono.");

                        return;
                    }

                    if ($this->sessionDate()->isToday() && $break['start'] <= now()->format('H:i')) {
                        $validator->errors()->add('times', "La pausa delle {$break['start']} di oggi è già iniziata.");

                        return;
                    }

                    $clash = BreakSession::query()
                        ->where('school_class_id', $this->integer('school_class_id'))
                        ->whereDate('date', $this->sessionDate())
                        ->where('start', '<', $break['end'])
                        ->where('end', '>', $break['start'])
                        ->first();

                    if ($clash) {
                        $validator->errors()->add('times', "Quel giorno la classe ha già la pausa {$clash->start}-{$clash->end}.");

                        return;
                    }

                    $previous = $break;
                }
            },
        ];
    }

    public function sessionDate(): Carbon
    {
        return $this->date('date', 'Y-m-d')->startOfDay();
    }

    /**
     * The breaks written, sorted by start time.
     *
     * @return array<int, array{start: string, end: string}>
     */
    public function breaks(): array
    {
        return collect($this->lines())
            ->map(function (string $line) {
                [$start, $end] = preg_split('/\s*[-–\/]\s*/u', $line);

                return ['start' => self::normaliseTime($start), 'end' => self::normaliseTime($end)];
            })
            ->unique('start')
            ->sortBy('start')
            ->values()
            ->all();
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
    protected function lines(): array
    {
        return collect(preg_split('/\R|\s{2,}|,|;/u', $this->string('times')->toString()))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
