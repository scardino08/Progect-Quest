<?php

namespace App\Http\Requests;

use App\Models\Headset;
use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreHomeLoanRequest extends FormRequest
{
    protected ?SchoolClass $resolvedClass = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $lastDate = app(BookingSchedule::class)->lastBookableDate()->toDateString();

        return [
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.$lastDate],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'classe' => ['nullable', 'integer', 'exists:school_classes,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.required' => 'Scegli il giorno in cui prendi il visore.',
            'start_date.after_or_equal' => 'Il giorno di ritiro non può essere già passato.',
            'start_date.before_or_equal' => 'Si può prenotare al massimo '.config('booking.max_days_ahead').' giorni in anticipo.',
            'end_date.required' => 'Scegli il giorno in cui riporti il visore.',
            'end_date.after_or_equal' => 'Il giorno di riconsegna deve venire dopo quello di ritiro.',
            'classe.exists' => 'Classe non valida.',
            '*.date_format' => 'Data non valida.',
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

                $maxDays = (int) config('booking.max_loan_days');

                if ($this->days() > $maxDays) {
                    $validator->errors()->add('end_date', "Un visore si può tenere a casa al massimo {$maxDays} giorni.");

                    return;
                }

                if (! $this->schoolClass()) {
                    $validator->errors()->add('classe', 'Scegli la tua classe.');

                    return;
                }

                if (Headset::query()->freeBetween($this->startDate(), $this->endDate())->doesntExist()) {
                    $validator->errors()->add('start_date', 'In quei giorni non c\'è nessun visore libero per tutto il periodo.');
                }
            },
        ];
    }

    public function schoolClass(): ?SchoolClass
    {
        return $this->resolvedClass ??= SchoolClass::selectedFor($this);
    }

    public function startDate(): Carbon
    {
        return $this->date('start_date', 'Y-m-d')->startOfDay();
    }

    public function endDate(): Carbon
    {
        return $this->date('end_date', 'Y-m-d')->startOfDay();
    }

    /**
     * Days of the loan, pick-up and return day included.
     */
    public function days(): int
    {
        return (int) $this->startDate()->diffInDays($this->endDate()) + 1;
    }
}
