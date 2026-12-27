<?php

namespace Tests\Feature\Auth;

use App\Models\SavedBuild;
use App\Models\User;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['themes.frontend' => 'computer_components', 'services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
        $this->withoutVite();
    }

    public function test_without_the_keys_there_is_no_button(): void
    {
        config(['services.google.client_id' => null]);
        foreach (['/sign-in', '/auth/google', '/auth/google/callback'] as $page) {
            $this->get($page)->assertNotFound();
        }
        $this->get('/support')->assertOk()->assertDontSee('ign in');
        $this->get('/builds/mine')->assertRedirect('/login');
    }

    public function test_the_button_leads_to_google(): void
    {
        $this->get('/support')->assertSee('href="'.route('sign-in').'"', false);
        $this->get('/sign-in')->assertOk()->assertSee('href="'.route('google.redirect').'"', false)->assertSee('noindex');
        $to = $this->get('/auth/google')->assertRedirect()->headers->get('Location');
        parse_str(parse_url($to, PHP_URL_QUERY), $query);
        $this->assertSame('accounts.google.com', parse_url($to, PHP_URL_HOST));
        $this->assertSame([route('google.callback'), 'openid profile email'], [$query['redirect_uri'], $query['scope']]);
        $this->assertNotEmpty($query['state']);
        $this->get('/auth/google/callback?code=1&state=wrong')->assertRedirect('/sign-in');
        $this->assertGuest();
    }

    public function test_the_first_time_makes_an_account_and_later_ones_find_it(): void
    {
        $this->google('7', 'Ann@Example.com', 'Ann');
        $this->get('/auth/google/callback')->assertRedirect('/builds/mine');
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(['7', 'ann@example.com', 'Ann', null, false], [$user->google_id, $user->email, $user->name, $user->password, (bool) $user->fresh()->is_admin]);
        $this->get('/builds/mine')->assertOk()->assertSee('Signed in as Ann')->assertSee('not saved a build yet')->assertSee('Sign out');
        $this->get('/sign-in')->assertRedirect('/builds/mine');
        $this->get('/login')->assertRedirect('/builds/mine');
        $this->get('/profile')->assertForbidden();
        $this->get('/dashboard')->assertForbidden();
        $this->patch('/profile', ['name' => 'Ann', 'email' => 'owner@example.com'])->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->google('7', 'new@example.com', 'Ann');
        $this->get('/auth/google/callback');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
    }

    public function test_it_does_not_open_an_account_with_a_password(): void
    {
        User::factory()->create(['email' => 'admin@example.com']);
        $this->google('8', 'Admin@example.com');
        $this->get('/auth/google/callback')->assertRedirect('/sign-in');
        $this->get('/sign-in')->assertSee('already another account');
        $this->assertGuest();
        $this->assertNull(User::sole()->google_id);
    }

    public function test_only_the_command_makes_an_admin_and_google_still_opens_the_account(): void
    {
        $this->google('7', 'ann@example.com');
        $this->get('/auth/google/callback');
        $this->get('/builds/mine')->assertDontSee('Admin panel');
        $this->get('/admin/manufacturers')->assertForbidden();
        $this->post('/logout');
        $this->artisan('app:make-admin', ['email' => 'Ann@example.com'])->expectsOutputToContain('signs in with Google')->assertSuccessful();
        $ann = User::sole();
        $this->assertSame([true, null], [$ann->is_admin, $ann->password]);

        $this->get('/auth/google/callback')->assertRedirect('/builds/mine');
        $this->assertAuthenticatedAs($ann);
        $this->get('/builds/mine')->assertSee('Admin panel');
        $this->get('/admin/manufacturers')->assertOk();
        $spam = SavedBuild::create(['title' => 'Spam', 'parts' => ['cpu' => ['id' => 1, 'name' => 'A part that is gone']], 'fingerprint' => 'f']);
        $this->get($spam->url())->assertSee('>Delete<', false);
        $this->delete(route('builds.destroy', $spam->id))->assertRedirect('/builds');
        $this->assertModelMissing($spam);

        $this->post('/logout');
        $this->google('8', 'bob@example.com');
        $this->get('/auth/google/callback');
        $this->assertFalse((bool) User::firstWhere('email', 'bob@example.com')->is_admin);
        $this->get('/admin/manufacturers')->assertForbidden();
    }

    public function test_an_account_with_both_a_password_and_google_needs_the_password(): void
    {
        User::factory()->create(['email' => 'ann@example.com'])->forceFill(['google_id' => '7'])->save();
        foreach (['ann@example.com', 'new@example.com'] as $email) {
            $this->google('7', $email);
            $this->get('/auth/google/callback')->assertRedirect('/sign-in');
            $this->assertGuest();
        }
        $this->assertSame(1, User::count());
    }

    public function test_there_is_no_password_to_reset(): void
    {
        $this->google('7', 'ann@example.com');
        $this->get('/auth/google/callback');
        $this->post('/logout');
        $this->post('/forgot-password', ['email' => 'ann@example.com'])->assertSessionHasErrors('email');
        $this->assertDatabaseEmpty('password_reset_tokens');
        $this->post('/login', ['email' => 'ann@example.com', 'password' => ''])->assertSessionHasErrors();
        $this->post('/login', ['email' => 'ann@example.com', 'password' => 'null'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_what_google_does_not_confirm_is_refused(): void
    {
        $this->google('9', 'ann@example.com', verified: false);
        $this->get('/auth/google/callback')->assertRedirect('/sign-in');
        $this->google('9', '');
        $this->get('/auth/google/callback')->assertRedirect('/sign-in');
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect('/sign-in');
        $this->get('/sign-in')->assertSee('You did not sign in.');
        foreach ([new InvalidStateException, new Exception('no answer')] as $error) {
            Socialite::fake('google', fn () => throw $error);
            $this->get('/auth/google/callback')->assertRedirect('/sign-in');
            $this->get('/sign-in')->assertSee('did not confirm the sign-in');
        }
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_it_goes_back_to_the_build_but_not_to_other_sites(): void
    {
        $this->google('7', 'ann@example.com');
        $this->get('/sign-in?'.http_build_query(['to' => '/builds/new?cpu=1&board=2']));
        $this->get('/auth/google/callback')->assertRedirect('/builds/new?cpu=1&board=2');
        foreach (['https://evil.test', '//evil.test', '/builds/new?x=//evil.test', '/logout', '/builds/new?cpu=1/../../logout'] as $to) {
            $this->post('/logout');
            $this->get('/sign-in?'.http_build_query(['to' => $to]))->assertOk();
            $this->get('/auth/google/callback')->assertRedirect('/builds/mine');
        }
        $this->post('/logout');
        $this->get('/sign-in?to[]=a')->assertOk();
    }

    public function test_deleting_the_account_deletes_its_builds(): void
    {
        $user = User::factory()->create()->forceFill(['google_id' => '7', 'password' => null]);
        $user->save();
        foreach ([$user->id, null] as $owner) {
            SavedBuild::create(['title' => 'A build', 'parts' => [], 'fingerprint' => "f$owner", 'user_id' => $owner]);
        }
        $this->delete('/account')->assertRedirect('/sign-in');
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'phone', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($user)->delete('/account')->assertRedirect('/sign-in');
        $this->assertGuest();
        $this->assertDatabaseMissing('sessions', ['id' => 'phone']);
        $this->assertSame([0, null], [User::count(), SavedBuild::sole()->user_id]);
        $this->actingAs(User::factory()->create())->delete('/account')->assertForbidden();
        $this->assertSame(1, User::count());
    }

    public function test_the_privacy_policy(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('How to delete it')->assertDontSee('mailto:');
        config(['app.contact_email' => 'help@example.com']);
        $this->get('/privacy')->assertSee('mailto:help@example.com');
        $this->get('/support')->assertSee('href="'.route('privacy').'"', false);
    }

    private function google(string $id, string $email, string $name = 'Ann', bool $verified = true): void
    {
        Socialite::fake('google', (new GoogleUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'email' => $email, 'name' => $name]));
    }
}
