<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

/**
 * Mark the session as password-confirmed (required by the 2FA and passkey routes).
 */
function confirmPassword($test): mixed
{
    return $test->withSession(['auth.password_confirmed_at' => time()]);
}

it('renders the guest authentication pages with the site template', function (string $routeName) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee('SmartPC')
        ->assertSee('csrf-token', false);
})->with(['login', 'register', 'password.request']);

it('shows the passkey button and forgot password link on the login page', function () {
    $this->get(route('login'))
        ->assertSee('Se connecter avec une clé d\'accès', false)
        ->assertSee(route('password.request'));
});

it('redirects guests away from the account page', function () {
    $this->get(route('account.show'))->assertRedirect(route('login'));
});

it('registers a new user and logs them in without email verification', function () {
    $this->post(route('register.store'), [
        'name' => 'Awa Diop',
        'email' => 'awa@example.com',
        'password' => 'Str0ng-Passw0rd!',
        'password_confirmation' => 'Str0ng-Passw0rd!',
    ])->assertRedirect('/');

    $user = User::where('email', 'awa@example.com')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    expect($user->email_verified_at)->toBeNull();
    expect(Route::has('verification.notice'))->toBeFalse();
});

it('shows validation errors on the register form', function () {
    $this->from(route('register'))
        ->post(route('register.store'), ['email' => 'not-an-email'])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors(['name', 'email', 'password']);

    $this->followingRedirects()
        ->from(route('register'))
        ->post(route('register.store'), ['email' => 'not-an-email'])
        ->assertSee('is-invalid', false);
});

it('logs a user in and out', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/');
    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
});

it('rejects invalid credentials and shows the error', function () {
    $user = User::factory()->create();

    $this->followingRedirects()
        ->from(route('login'))
        ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong'])
        ->assertSee('is-invalid', false);

    $this->assertGuest();
});

it('shows the user menu in the header only when authenticated', function () {
    $this->get(route('product.index'))->assertSee('Connexion')->assertDontSee('Se déconnecter');

    $this->actingAs(User::factory()->create(['name' => 'Moussa']))
        ->get(route('product.index'))
        ->assertSee('Moussa')
        ->assertSee('Se déconnecter')
        ->assertSee(route('account.show'));
});

it('sends a reset link and resets the password', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');
    Notification::assertSentTo($user, ResetPassword::class);

    $token = Password::createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertSee($token, false)
        ->assertSee($user->email);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'N3w-Passw0rd-Ok!',
        'password_confirmation' => 'N3w-Passw0rd-Ok!',
    ])->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'N3w-Passw0rd-Ok!']);
    $this->assertAuthenticatedAs($user);
});

it('confirms the password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('password.confirm'))->assertOk()->assertSee('Zone sécurisée');

    $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertSessionHas('auth.password_confirmed_at');
});

it('updates the profile information', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('account.show'))->assertOk()->assertSee($user->email);

    $this->actingAs($user)->put(route('user-profile-information.update'), [
        'name' => 'Nouveau Nom',
        'email' => 'nouveau@example.com',
    ])->assertSessionHas('status', 'profile-information-updated');

    expect($user->fresh())->name->toBe('Nouveau Nom')->email->toBe('nouveau@example.com');
});

it('updates the password and rejects a wrong current password', function () {
    $user = User::factory()->create();
    $payload = ['password' => 'N3w-Passw0rd-Ok!', 'password_confirmation' => 'N3w-Passw0rd-Ok!'];

    $this->actingAs($user)->from(route('account.show'))
        ->put(route('user-password.update'), $payload + ['current_password' => 'wrong'])
        ->assertSessionHasErrorsIn('updatePassword', 'current_password');

    $this->actingAs($user)->put(route('user-password.update'), $payload + ['current_password' => 'password'])
        ->assertSessionHas('status', 'password-updated');
});

it('requires password confirmation before enabling two-factor authentication', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('password.confirm'));
});

it('walks through the full two-factor setup, display and disabling', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('account.show'))->assertSee('Activer la double authentification');

    confirmPassword($this->actingAs($user))->post(route('two-factor.enable'))
        ->assertSessionHas('status', 'two-factor-authentication-enabled');

    $this->actingAs($user->fresh())->get(route('account.show'))
        ->assertSee('<svg', false)
        ->assertSee('Code de confirmation')
        ->assertSee('En attente de confirmation');

    $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->fresh()->two_factor_secret));

    confirmPassword($this->actingAs($user->fresh()))->post(route('two-factor.confirm'), ['code' => $code])
        ->assertSessionHas('status', 'two-factor-authentication-confirmed');

    $this->actingAs($user->fresh())->get(route('account.show'))
        ->assertSee('Activée')
        ->assertSee($user->fresh()->recoveryCodes()[0]);

    confirmPassword($this->actingAs($user->fresh()))->post(route('two-factor.regenerate-recovery-codes'))
        ->assertSessionHas('status', 'recovery-codes-generated');

    confirmPassword($this->actingAs($user->fresh()))->delete(route('two-factor.disable'))
        ->assertSessionHas('status', 'two-factor-authentication-disabled');
    expect($user->fresh()->two_factor_secret)->toBeNull();
});

it('rejects a wrong two-factor confirmation code and displays the error', function () {
    $user = User::factory()->create();
    app(EnableTwoFactorAuthentication::class)($user);

    $this->followingRedirects()
        ->from(route('account.show'))
        ->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.confirm'), ['code' => '000000'])
        ->assertSee('is-invalid', false);
});

function userWithTwoFactor(): User
{
    $user = User::factory()->create();
    app(EnableTwoFactorAuthentication::class)($user);
    $user->forceFill(['two_factor_confirmed_at' => now()])->save();

    return $user->fresh();
}

it('challenges a two-factor user at login and accepts a TOTP code', function () {
    $user = userWithTwoFactor();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('two-factor.login'));
    $this->assertGuest();

    $this->get(route('two-factor.login'))->assertOk()->assertSee('Double authentification')->assertSee('code de récupération');

    $this->post(route('two-factor.login.store'), [
        'code' => app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret)),
    ])->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});

it('accepts a recovery code at the two-factor challenge and rejects a bad one', function () {
    $user = userWithTwoFactor();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    $this->post(route('two-factor.login.store'), ['recovery_code' => 'invalid'])
        ->assertSessionHasErrors('recovery_code');
    $this->assertGuest();

    $this->post(route('two-factor.login.store'), ['recovery_code' => $user->recoveryCodes()[0]])
        ->assertRedirect('/');
    $this->assertAuthenticatedAs($user);
});

it('lists and deletes passkeys on the account page', function () {
    $user = User::factory()->create();
    $passkey = $user->passkeys()->create([
        'name' => 'Windows Hello',
        'credential_id' => 'abc123',
        'credential' => ['id' => 'abc123'],
    ]);

    $this->actingAs($user)->get(route('account.show'))
        ->assertSee('Windows Hello')
        ->assertSee(route('passkey.destroy', $passkey));

    confirmPassword($this->actingAs($user))->delete(route('passkey.destroy', $passkey))
        ->assertSessionHas('status', 'passkey-deleted');
    expect($user->passkeys()->count())->toBe(0);
});

it('exposes passkey options to guests on login and to users for registration', function () {
    $this->getJson(route('passkey.login-options'))->assertOk()->assertJsonStructure(['options' => ['challenge']]);

    confirmPassword($this->actingAs(User::factory()->create()))
        ->getJson(route('passkey.registration-options'))
        ->assertOk()
        ->assertJsonStructure(['options' => ['challenge', 'user']]);
});

it('sends the user through password confirmation before returning to the account page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('account.confirm-password'))
        ->assertRedirect(route('password.confirm'))
        ->assertSessionHas('url.intended', route('account.show'));
});
