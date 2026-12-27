<?php

namespace Tests\Feature;

use App\Domain\Store\StoreSettings;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Fortify;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_does_not_grant_owner_rights_and_verification_uses_a_signed_link(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Deniz',
            'email' => 'DENIZ@example.org',
            'role' => 'owner',
            'password' => 'somut-parola-6432',
            'password_confirmation' => 'somut-parola-6432',
        ])->assertRedirect(route('account'));

        $user = User::query()->sole();
        $this->assertSame('deniz@example.org', $user->email);
        $this->assertSame('customer', $user->role);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        $parameters = ['id' => $user->id, 'hash' => sha1($user->email)];
        $this->get(route('verification.verify', $parameters))->assertForbidden();
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), $parameters))->assertRedirect();
        $this->assertTrue($user->refresh()->hasVerifiedEmail());

        $this->get(route('admin.settings'))->assertForbidden();
        $this->put(route('admin.settings.update'), ['name' => 'Yetkisiz'])->assertForbidden();
    }

    public function test_owner_must_pass_two_factor_and_confirm_password_to_update_public_settings(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'password' => Hash::make('somut-parola-6432')]);
        $this->actingAs($owner)->get(route('admin.settings'))->assertRedirect(route('account'));

        $code = 'test-recovery-code';
        $owner->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt('test-secret'),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode([$code])),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->get(route('admin.settings'))->assertRedirect(route('account'));
        $this->get(route('account'))->assertOk()->assertDontSee($code);

        $this->post(route('logout'))->assertRedirect();
        $this->app['auth']->forgetGuards();
        $this->post(route('login.store'), [
            'email' => $owner->email,
            'password' => 'somut-parola-6432',
        ])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->post(route('two-factor.login.store'), ['recovery_code' => $code])->assertRedirect();
        $this->assertAuthenticatedAs($owner);
        $this->assertNotContains($code, $owner->refresh()->recoveryCodes());

        $this->put(route('admin.settings.update'), ['name' => 'Yeni Mağaza'])->assertRedirect(route('password.confirm'));
        $this->get(route('admin.settings'))->assertRedirect(route('password.confirm'));
        for ($request = 0; $request < 6; $request++) {
            $this->get(route('account'))->assertOk();
        }
        $this->post(route('password.confirm.store'), ['password' => 'somut-parola-6432'])->assertRedirect(route('admin.settings'));
        $this->get(route('admin.settings'))->assertOk();
        $this->put(route('admin.settings.update'), ['name' => 'Yeni Mağaza', 'contact_email' => 'geçersiz'])->assertSessionHasErrors('contact_email');
        $this->put(route('admin.settings.update'), ['name' => 'Yeni Mağaza', 'contact_email' => 'iletisim@example.org'])
            ->assertRedirect(route('admin.settings'));
        $this->assertSame('Yeni Mağaza', StoreSettings::current()->name);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $owner->id, 'event' => 'store.settings.updated']);
        $this->get(route('home'))->assertOk()->assertSee('Yeni Mağaza')->assertSee('iletisim@example.org');
    }

    public function test_owner_command_creates_exactly_one_owner_without_exposing_password(): void
    {
        $this->artisan('store:create-owner', ['email' => 'OWNER@example.org'])
            ->expectsQuestion('Sahibin adı', 'Deniz')
            ->expectsQuestion('Parola', 'somut-parola-6432')
            ->expectsQuestion('Parolayı doğrulayın', 'somut-parola-6432')
            ->assertSuccessful();

        $owner = User::query()->sole();
        $this->assertTrue($owner->isOwner());
        $this->assertSame('owner@example.org', $owner->email);
        $this->assertTrue(Hash::check('somut-parola-6432', $owner->password));
        $this->assertDatabaseHas('audit_logs', ['user_id' => $owner->id, 'event' => 'owner.created']);
        $this->artisan('store:create-owner', ['email' => 'else@example.org'])->assertFailed();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_setting_blocks_both_routes_and_can_be_reenabled(): void
    {
        StoreSettings::current()->update(['registration_enabled' => false]);
        $this->get(route('home'))->assertDontSee(route('register'));
        $this->get(route('register'))->assertNotFound();
        $this->post(route('register.store'), [
            'name' => 'User', 'email' => 'user@example.org',
            'password' => 'somut-parola-6432', 'password_confirmation' => 'somut-parola-6432',
        ])->assertNotFound();
        $this->assertDatabaseCount('users', 0);

        StoreSettings::current()->update(['registration_enabled' => true]);
        $this->get(route('register'))->assertOk();
    }

    public function test_password_reset_uses_a_single_use_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();
        $reset = Notification::sent($user, ResetPassword::class)->sole();
        $data = [
            'email' => $user->email,
            'token' => $reset->token,
            'password' => 'yeni-somut-parola-6432',
            'password_confirmation' => 'yeni-somut-parola-6432',
        ];

        $this->post(route('password.update'), $data)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($data['password'], $user->refresh()->password));
        $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
    }

    public function test_install_check_accepts_existing_schema_but_requires_its_original_key(): void
    {
        $this->artisan('store:install-check', ['--installed' => true])->assertSuccessful();

        config(['app.key' => null]);

        $this->artisan('store:install-check')
            ->expectsOutput('Mevcut mağaza için özgün APP_KEY gereklidir.')
            ->assertFailed();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson(route('login.store'), ['email' => 'absent@example.org', 'password' => 'incorrect'])->assertUnprocessable();
        }

        $this->postJson(route('login.store'), ['email' => 'absent@example.org', 'password' => 'incorrect'])->assertTooManyRequests();
    }
}
