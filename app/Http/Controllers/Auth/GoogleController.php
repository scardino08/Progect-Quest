<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        $this->ensureEnabled();

        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            Log::error('Accesso con Google non configurato: mancano GOOGLE_CLIENT_ID o GOOGLE_CLIENT_SECRET nel file .env.');

            return $this->failed('L\'accesso con Google non è ancora configurato. Contatta l\'amministratore del sito.');
        }

        return Socialite::driver('google')
            ->with(['hd' => $this->allowedDomain(), 'prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $this->ensureEnabled();

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::warning('Accesso con Google non riuscito.', ['exception' => $exception->getMessage()]);

            return $this->failed('Accesso con Google non riuscito. Riprova.');
        }

        $email = Str::lower((string) $googleUser->getEmail());

        if (! Str::endsWith($email, '@'.$this->allowedDomain()) || ! ($googleUser->user['email_verified'] ?? false)) {
            return $this->failed('Usa il tuo account Google della scuola (@'.$this->allowedDomain().').');
        }

        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first() ?? new User;

        $user->fill([
            'name' => $googleUser->getName() ?: $email,
            'email' => $email,
            'google_id' => $googleUser->getId(),
            'avatar' => $googleUser->getAvatar(),
        ]);
        $user->email_verified_at ??= now();
        $user->save();

        Auth::login($user, remember: true);

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    protected function ensureEnabled(): void
    {
        abort_unless(config('services.google.enabled'), 404);
    }

    protected function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }

    protected function allowedDomain(): string
    {
        return config('auth.allowed_email_domain');
    }
}
