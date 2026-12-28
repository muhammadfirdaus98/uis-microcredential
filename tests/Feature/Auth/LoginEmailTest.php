<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => config(['services.google.client_id' => 'google-id']));

function loginMethod(string $email): string
{
    return test()->postJson(route('login.email'), ['email' => $email])->assertOk()->json('method');
}

test('step 1 of the login says how each account logs in', function () {
    User::factory()->create(['email' => 'password@example.com']);

    $google = User::factory()->make(['email' => 'google@example.com', 'password' => null]);
    $google->google_id = '123';
    $google->save();

    $staff = User::factory()->make(['email' => 'staff@example.com', 'password' => null]);
    $staff->role = UserRole::Lecturer;
    $staff->google_id = '456';
    $staff->save();

    expect(loginMethod('password@example.com'))->toBe('password')
        ->and(loginMethod(' PASSWORD@example.com '))->toBe('password')
        ->and(loginMethod('google@example.com'))->toBe('google')
        ->and(loginMethod('staff@example.com'))->toBe('no-password')
        ->and(loginMethod('nobody@example.com'))->toBe('none');

    config(['services.google.client_id' => null]);
    expect(loginMethod('google@example.com'))->toBe('no-password');

    $this->assertGuest();
});

test('step 1 tells nothing else about the account', function () {
    User::factory()->create(['email' => 'a@example.com']);

    $this->postJson(route('login.email'), ['email' => 'a@example.com'])->assertExactJson(['method' => 'password']);
});

test('step 1 needs a real email address', function () {
    $this->postJson(route('login.email'), ['email' => 'not-an-email'])->assertJsonValidationErrorFor('email');
});

test('the email is filled in again on the sign up and forgot password pages', function () {
    loginMethod('New@example.com');

    foreach (['register', 'password.request'] as $page) {
        $this->get(route($page))->assertInertia(fn (Assert $page) => $page->where('email', 'new@example.com'));
    }
});

test('nobody can check many emails in a short time', function () {
    foreach (range(1, 30) as $number) {
        loginMethod("user{$number}@example.com");
    }

    $this->postJson(route('login.email'), ['email' => 'user31@example.com'])->assertJsonValidationErrorFor('email');
});
