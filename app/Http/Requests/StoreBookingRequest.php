<?php

namespace App\Http\Requests;

use App\Models\BreakSession;
use App\Models\Headset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('headsets.max')],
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
            'quantity.max' => 'Il laboratorio ha al massimo '.config('headsets.max').' visori.',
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

                $session = $this->breakSession();

                if ($session->hasStarted()) {
                    $validator->errors()->add('quantity', 'Questa pausa è già iniziata.');

                    return;
                }

                $free = Headset::query()->freeAt($session->date, $session->start, $session->end)->count();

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

    public function breakSession(): BreakSession
    {
        return $this->route('breakSession');
    }

    public function quantity(): int
    {
        return $this->integer('quantity');
    }
}
