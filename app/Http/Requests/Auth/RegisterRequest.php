<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'ends_with:@'.$this->allowedDomain(), 'unique:'.User::class],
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
            'email.lowercase' => 'L\'email deve essere scritta in minuscolo.',
            'email.ends_with' => 'Usa la tua email della scuola (@'.$this->allowedDomain().').',
            'email.unique' => 'Esiste già un account con questa email.',
            'password.required' => 'Inserisci una password.',
            'password.confirmed' => 'Le due password non coincidono.',
            'password.min' => 'La password deve avere almeno :min caratteri.',
        ];
    }

    protected function allowedDomain(): string
    {
        return config('auth.allowed_email_domain');
    }
}
