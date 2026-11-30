<?php

namespace App\Http\Requests;

use App\Models\Booking;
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
            'headsets' => ['required', 'array', 'min:1'],
            'headsets.*' => ['integer', 'distinct', Rule::exists('headsets', 'id')->where('is_active', true)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'headsets.required' => 'Scegli almeno un visore.',
            'headsets.min' => 'Scegli almeno un visore.',
            'headsets.*.exists' => 'Uno dei visori scelti non è disponibile.',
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

                if (! app(BookingSchedule::class)->isBookable($this->bookingDate(), $this->string('slot'))) {
                    $validator->errors()->add('slot', 'Questa fascia oraria non è prenotabile.');

                    return;
                }

                $taken = Booking::query()
                    ->whereDate('date', $this->bookingDate())
                    ->where('slot', $this->string('slot'))
                    ->whereIn('headset_id', $this->headsetIds())
                    ->exists();

                if ($taken) {
                    $validator->errors()->add('headsets', 'Uno dei visori scelti è appena stato prenotato da qualcun altro.');
                }
            },
        ];
    }

    public function bookingDate(): Carbon
    {
        return $this->date('date', 'Y-m-d')->startOfDay();
    }

    /**
     * @return array<int, int>
     */
    public function headsetIds(): array
    {
        return array_map('intval', $this->input('headsets', []));
    }
}
