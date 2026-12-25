<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MakeAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_makes_an_admin_and_changes_the_password(): void
    {
        $ask = 'Password, at least 12 characters';
        $this->artisan('app:make-admin me@example.com')->expectsQuestion($ask, 'short')->assertFailed();
        $this->assertSame(0, User::count());
        foreach (['first-long-password', 'second-long-password'] as $password) {
            $this->artisan('app:make-admin Me@example.com')->expectsQuestion($ask, $password)->assertSuccessful();
            $this->assertTrue(Hash::check($password, User::sole()->password));
        }
        $this->assertTrue(User::sole()->is_admin);
    }
}
