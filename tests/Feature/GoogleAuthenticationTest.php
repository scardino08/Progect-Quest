<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.enabled' => true]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function fakeGoogleUser(array $overrides = []): SocialiteUser
    {
        $data = array_merge([
            'id' => 'google-123',
            'name' => 'Mario Rossi',
            'email' => 'mario.rossi@donboscosandona.it',
            'picture' => 'https://example.com/avatar.jpg',
            'email_verified' => true,
        ], $overrides);

        $user = (new SocialiteUser)->setRaw($data)->map([
            'id' => $data['id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'avatar' => $data['picture'],
        ]);

        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        return $user;
    }

    public function test_login_page_shows_the_google_button_when_enabled(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Accedi con Google')
            ->assertSee(route('auth.google.redirect'));
    }

    public function test_redirect_sends_the_user_to_google_limited_to_the_school_domain(): void
    {
        config(['services.google.client_id' => 'test-client-id', 'services.google.client_secret' => 'secret']);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString('hd=donboscosandona.it', $location);
    }

    public function test_redirect_shows_an_error_when_google_is_not_configured(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
    }

    public function test_school_account_is_created_and_logged_in(): void
    {
        $this->fakeGoogleUser();

        $this->get(route('auth.google.callback'))->assertRedirect(route('home'));

        $user = User::firstWhere('email', 'mario.rossi@donboscosandona.it');
        $this->assertNotNull($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame('Mario Rossi', $user->name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_returning_user_is_logged_into_the_same_account(): void
    {
        $existing = User::factory()->create([
            'email' => 'mario.rossi@donboscosandona.it',
            'google_id' => 'google-123',
            'name' => 'Vecchio Nome',
        ]);
        $this->fakeGoogleUser();

        $this->get(route('auth.google.callback'));

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Mario Rossi', $existing->fresh()->name);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_existing_account_with_same_email_is_linked_to_google(): void
    {
        $existing = User::factory()->create(['email' => 'mario.rossi@donboscosandona.it']);
        $this->fakeGoogleUser();

        $this->get(route('auth.google.callback'));

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('google-123', $existing->fresh()->google_id);
        $this->assertAuthenticatedAs($existing);
    }

    public function test_accounts_outside_the_school_domain_are_rejected(): void
    {
        foreach (['mario@gmail.com', 'mario@altro.donboscosandona.it', 'mario@donboscosandona.it.example.com'] as $email) {
            $this->fakeGoogleUser(['email' => $email]);

            $this->get(route('auth.google.callback'))
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['google' => 'Usa il tuo account Google della scuola (@donboscosandona.it).']);
        }

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_unverified_google_emails_are_rejected(): void
    {
        $this->fakeGoogleUser(['email_verified' => false]);

        $this->get(route('auth.google.callback'))->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_failed_google_callback_shows_an_error(): void
    {
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['google' => 'Accesso con Google non riuscito. Riprova.']);

        $this->assertGuest();
    }

    public function test_google_login_is_hidden_and_unreachable_when_disabled(): void
    {
        config(['services.google.enabled' => false]);

        $this->get(route('login'))->assertOk()->assertDontSee('Accedi con Google');
        $this->get(route('auth.google.redirect'))->assertNotFound();
        $this->get(route('auth.google.callback'))->assertNotFound();
    }
}
