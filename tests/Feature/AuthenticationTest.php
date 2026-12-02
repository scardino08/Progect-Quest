<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_shown_to_guests(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Email della scuola')->assertSee('Password');
    }

    public function test_user_can_log_in_with_correct_credentials(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_is_case_insensitive_at_login(): void
    {
        $user = User::factory()->create(['email' => 'mario.rossi@donboscosandona.it']);

        $this->post(route('login'), ['email' => 'Mario.Rossi@donboscosandona.it', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_log_in_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'sbagliata'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Email o password non corretti.']);

        $this->assertGuest();
    }

    public function test_accounts_without_a_password_cannot_log_in_with_a_password(): void
    {
        $user = User::factory()->create(['password' => null, 'google_id' => 'google-123']);

        $this->post(route('login'), ['email' => $user->email, 'password' => ''])->assertSessionHasErrors('password');
        $this->post(route('login'), ['email' => $user->email, 'password' => 'qualcosa'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_blocked_after_too_many_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'sbagliata']);
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_new_user_can_register_with_a_school_email(): void
    {
        $this->post(route('register'), [
            'name' => 'Mario Rossi',
            'email' => 'mario.rossi@donboscosandona.it',
            'password' => 'password-sicura',
            'password_confirmation' => 'password-sicura',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'mario.rossi@donboscosandona.it', 'is_admin' => false]);
    }

    public function test_school_email_is_saved_in_lowercase_without_spaces(): void
    {
        $this->post(route('register'), [
            'name' => 'Mario Rossi',
            'email' => '  Mario.Rossi@DonBoscoSandona.IT ',
            'password' => 'password-sicura',
            'password_confirmation' => 'password-sicura',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'mario.rossi@donboscosandona.it']);
    }

    public function test_accounts_outside_the_school_domain_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'vecchio@gmail.com']);

        $this->post(route('login'), ['email' => 'vecchio@gmail.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Usa la tua email della scuola (@donboscosandona.it).']);

        $this->assertGuest();
    }

    public function test_the_register_form_says_only_school_emails_are_accepted(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Possono registrarsi solo gli indirizzi <strong>@donboscosandona.it</strong>.', false)
            ->assertSee('pattern="[^@\\s]+@donboscosandona\\.it"', false);
    }

    public function test_registration_rejects_emails_outside_the_school_domain(): void
    {
        foreach (['mario@gmail.com', 'mario@donboscosandona.it.example.com', 'mario@altro.donboscosandona.it', 'mario@fakedonboscosandona.it', 'mario@donboscosandona.it@gmail.com', '@donboscosandona.it'] as $email) {
            $this->post(route('register'), [
                'name' => 'Mario Rossi',
                'email' => $email,
                'password' => 'password-sicura',
                'password_confirmation' => 'password-sicura',
            ])->assertSessionHasErrors(['email' => 'Usa la tua email della scuola (@donboscosandona.it).']);
        }

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_cannot_grant_admin_rights(): void
    {
        $this->post(route('register'), [
            'name' => 'Mario Rossi',
            'email' => 'mario.rossi@donboscosandona.it',
            'password' => 'password-sicura',
            'password_confirmation' => 'password-sicura',
            'is_admin' => 1,
        ]);

        $this->assertFalse(User::first()->is_admin);
    }

    public function test_registration_requires_matching_passwords(): void
    {
        $this->post(route('register'), [
            'name' => 'Mario Rossi',
            'email' => 'mario.rossi@donboscosandona.it',
            'password' => 'password-sicura',
            'password_confirmation' => 'altra-password',
        ])->assertSessionHasErrors(['password' => 'Le due password non coincidono.']);

        $this->assertGuest();
    }

    public function test_logged_in_user_is_redirected_away_from_login_and_register(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('login'))->assertRedirect(route('home'));
        $this->get(route('register'))->assertRedirect(route('home'));
    }

    public function test_guests_are_sent_back_to_the_page_they_wanted_after_login(): void
    {
        $user = User::factory()->create();

        $this->get(route('bookings.index'))->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('bookings.index'));
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_navigation_shows_the_logged_in_user_name(): void
    {
        $user = User::factory()->create(['name' => 'Anna Bianchi']);

        $this->actingAs($user)->get(route('home'))->assertSee('Anna Bianchi')->assertSee('Esci');
    }
}
