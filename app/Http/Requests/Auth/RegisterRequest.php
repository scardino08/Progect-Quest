<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Only people with an email of the school domain can register.
 */
class RegisterRequest extends FormRequest
{
    /**
     * "  Mario.Rossi@DonBoscoSandona.it " becomes "mario.rossi@donboscosandona.it".
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $this->schoolDomainRule(), 'unique:'.User::class],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Inserisci il tuo nome.',
            'email.required' => 'Inserisci la tua email.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'email.unique' => 'Esiste già un account con questa email.',
            'password.required' => 'Inserisci una password.',
            'password.confirmed' => 'Le due password non coincidono.',
            'password.min' => 'La password deve avere almeno :min caratteri.',
        ];
    }

    protected function schoolDomainRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            if (! is_string($value) || ! User::isSchoolEmail($value)) {
                $fail('Usa la tua email della scuola (@'.$this->allowedDomain().').');
            }
        };
    }

    protected function allowedDomain(): string
    {
        return config('auth.allowed_email_domain');
    }
}
