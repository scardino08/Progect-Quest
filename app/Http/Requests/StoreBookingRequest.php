<?php

namespace App\Http\Requests;

use App\Models\Headset;
use App\Models\SchoolClass;
use App\Support\BookingSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    protected ?SchoolClass $resolvedClass = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'slot' => ['required', 'string'],
            'classe' => ['nullable', 'integer', 'exists:school_classes,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.required' => 'Scegli quanti visori ti servono.',
            'quantity.integer' => 'Scegli quanti visori ti servono.',
            'quantity.min' => 'Scegli almeno un visore.',
            'classe.exists' => 'Classe non valida.',
            'date.date_format' => 'Data non valida.',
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

                $schoolClass = $this->schoolClass();

                if (! $schoolClass || ! app(BookingSchedule::class)->isBookable($this->bookingDate(), $this->slot(), $schoolClass->slotsOn($this->bookingDate()))) {
                    $validator->errors()->add('slot', 'Questa pausa non è prenotabile.');

                    return;
                }

                $free = Headset::query()->freeAt($this->bookingDate(), $this->slot(), $this->slotEnd())->count();

                if ($this->quantity() > $free) {
                    $validator->errors()->add('quantity', match ($free) {
                        0 => 'In questa pausa non ci sono più visori liberi.',
                        1 => 'In questa pausa è libero solo 1 visore.',
                        default => "In questa pausa sono liberi solo {$free} visori.",
                    });
                }
            },
        ];
    }

    /**
     * The class booking the break: the one sent with the form, otherwise
     * the one chosen above the calendar.
     */
    public function schoolClass(): ?SchoolClass
    {
        return $this->resolvedClass ??= SchoolClass::selectedFor($this);
    }

    public function bookingDate(): Carbon
    {
        return $this->date('date', 'Y-m-d')->startOfDay();
    }

    public function slot(): string
    {
        return $this->string('slot')->toString();
    }

    public function slotEnd(): string
    {
        return $this->schoolClass()->slotsOn($this->bookingDate())->get($this->slot())['end'];
    }

    public function quantity(): int
    {
        return $this->integer('quantity');
    }
}
