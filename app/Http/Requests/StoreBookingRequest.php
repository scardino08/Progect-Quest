<?php

namespace App\Http\Requests;

use App\Models\Headset;
use App\Support\BookingSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'slot' => ['required', 'string', Rule::in(app(BookingSchedule::class)->slots()->keys())],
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
            'slot.in' => 'Fascia oraria non valida.',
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

                if (! app(BookingSchedule::class)->isBookable($this->bookingDate(), $this->slot())) {
                    $validator->errors()->add('slot', 'Questa fascia oraria non è prenotabile.');

                    return;
                }

                $free = Headset::query()->freeAt($this->bookingDate(), $this->slot())->count();

                if ($this->quantity() > $free) {
                    $validator->errors()->add('quantity', $free === 0
                        ? 'In questa pausa non ci sono più visori liberi.'
                        : "In questa pausa sono liberi solo {$free} visori.");
                }
            },
        ];
    }

    public function bookingDate(): Carbon
    {
        return $this->date('date', 'Y-m-d')->startOfDay();
    }

    public function slot(): string
    {
        return $this->string('slot')->toString();
    }

    public function quantity(): int
    {
        return $this->integer('quantity');
    }
}
