<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\BreakSession;
use App\Models\Headset;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A student books one headset for themselves, in one break per day.
 */
class StoreBookingRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $session = $this->breakSession();

                if ($session->hasStarted()) {
                    $validator->errors()->add('booking', 'Questa pausa è già iniziata.');

                    return;
                }

                if ($message = self::dayLimitMessage($this->user(), $session)) {
                    $validator->errors()->add('booking', $message);

                    return;
                }

                if (Headset::query()->freeAt($session->date, $session->start, $session->end)->doesntExist()) {
                    $validator->errors()->add('booking', 'In questa pausa non ci sono più visori liberi.');
                }
            },
        ];
    }

    public function breakSession(): BreakSession
    {
        return $this->route('breakSession');
    }

    /**
     * Why the user cannot book another break on the day of the given one,
     * or null when they still can.
     */
    public static function dayLimitMessage(User $user, BreakSession $session): ?string
    {
        $bookedThatDay = Booking::query()
            ->whereBelongsTo($user)
            ->whereDate('date', $session->date)
            ->orderBy('slot')
            ->get();

        if ($bookedThatDay->contains('break_session_id', $session->id)) {
            return 'Hai già un visore in questa pausa: ogni studente ne prenota uno.';
        }

        if ($bookedThatDay->pluck('break_session_id')->unique()->count() < (int) config('booking.breaks_per_day')) {
            return null;
        }

        $day = $session->date->isToday() ? 'oggi' : $session->date->translatedFormat('l j F');

        return "Hai già un visore {$day} nella pausa {$bookedThatDay->first()->slotLabel()}: si può prenotare una sola pausa al giorno. Se vuoi cambiarla, annulla prima quella.";
    }
}
