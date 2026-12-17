<?php

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;

beforeEach(function () {
    config(['services.google.client_id' => 'id', 'services.google.client_secret' => 'secret']);
});

function comeBackFromGoogle(array $attributes = [])
{
    Socialite::fake('google', GoogleUser::fake([
        'id' => 'google-1',
        'name' => 'Nur Aisyah',
        'email' => 'aisyah@gmail.com',
        'email_verified' => true,
        ...$attributes,
    ]));

    return test()->get(route('google.callback'));
}

test('the button only shows when google is set up', function () {
    $this->get(route('login'))->assertInertia(fn ($page) => $page->where('canUseGoogle', true));
    $this->get(route('register'))->assertInertia(fn ($page) => $page->where('canUseGoogle', true));

    config(['services.google.client_id' => null]);

    $this->get(route('login'))->assertInertia(fn ($page) => $page->where('canUseGoogle', false));
    $this->get(route('google.redirect'))->assertNotFound();
    $this->get(route('google.callback'))->assertNotFound();
});

test('the student is sent to google with our callback address', function () {
    $target = $this->get(route('google.redirect'))->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($target, PHP_URL_QUERY), $query);

    expect($target)->toStartWith('https://accounts.google.com/')
        ->and($query['redirect_uri'])->toBe(route('google.callback'))
        ->and($query['state'])->not->toBeEmpty();
});

test('google gets the address in use on a developer computer, and the official one on the server', function (string $environment, string $expected) {
    config(['app.url' => 'http://microcredential.test']);
    app()->detectEnvironment(fn () => $environment);

    $target = $this->get('http://localhost:8000/auth/google')->headers->get('Location');
    parse_str((string) parse_url($target, PHP_URL_QUERY), $query);

    expect($query['redirect_uri'])->toBe("{$expected}/auth/google/callback");
})->with([
    'developer' => ['local', 'http://localhost:8000'],
    'server' => ['production', 'http://microcredential.test'],
]);

test('a new student gets an account and goes on to the page they wanted', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));

    comeBackFromGoogle(['email' => 'Aisyah@Gmail.com'])->assertRedirect(route('profile.edit'));

    $user = User::sole();
    expect($user->only(['name', 'email', 'google_id', 'password']))->toBe([
        'name' => 'Nur Aisyah', 'email' => 'aisyah@gmail.com', 'google_id' => 'google-1', 'password' => null,
    ])->and($user->role)->toBe(UserRole::Student)->and($user->hasVerifiedEmail())->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

test('the same google account finds the same student, even after their email changed', function () {
    comeBackFromGoogle();
    auth()->logout();

    comeBackFromGoogle(['email' => 'new@gmail.com'])->assertRedirect(route('dashboard'));

    expect(User::count())->toBe(1);
});

test('a student who registered with the same verified email keeps that account', function () {
    $user = User::factory()->create(['email' => 'aisyah@gmail.com']);

    comeBackFromGoogle()->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->google_id)->toBe('google-1')->and($user->fresh()->password)->not->toBeNull();
});

test('an account someone else made with this email is never joined', function () {
    $stranger = User::factory()->unverified()->create(['email' => 'aisyah@gmail.com', 'name' => 'Stranger']);

    comeBackFromGoogle()->assertRedirect(route('dashboard'));

    expect(User::find($stranger->id))->toBeNull()
        ->and(User::sole()->only(['name', 'password']))->toBe(['name' => 'Nur Aisyah', 'password' => null]);
});

test('an unverified account with course records is refused, not deleted', function () {
    $user = User::factory()->unverified()->create(['email' => 'aisyah@gmail.com']);
    $course = Course::create(['code' => 'MC1', 'title' => 'Course', 'slug' => 'course']);
    $enrolment = new Enrolment(['course_id' => $course->id, 'fee' => 50]);
    $enrolment->user_id = $user->id;
    $enrolment->save();

    comeBackFromGoogle()->assertRedirect(route('login'))->assertSessionHas('loginError');

    $this->assertGuest();
    $this->assertModelExists($user);
});

test('a second google account cannot take over a linked email', function () {
    comeBackFromGoogle();
    auth()->logout();

    comeBackFromGoogle(['id' => 'google-2'])->assertRedirect(route('login'))->assertSessionHas('loginError');

    $this->assertGuest();
    expect(User::sole()->google_id)->toBe('google-1');
});

test('google must have checked the email', function (array $attributes) {
    comeBackFromGoogle($attributes)->assertRedirect(route('login'))->assertSessionHas('loginError');

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'not verified' => [['email_verified' => false]],
    'verified as text' => [['email_verified' => 'false']],
    'no email' => [['email' => null]],
]);

test('staff cannot log in with google', function (UserRole $role, bool $linked) {
    $user = User::factory()->create(['email' => 'aisyah@gmail.com']);
    $user->forceFill(['role' => $role, 'google_id' => $linked ? 'google-1' : null])->save();

    comeBackFromGoogle()->assertRedirect(route('login'))->assertSessionHas('loginError');

    $this->assertGuest();
    expect($user->fresh()->google_id)->toBe($linked ? 'google-1' : null);
})->with([UserRole::Admin, UserRole::Lecturer, UserRole::Finance])->with(['linked' => true, 'not linked' => false]);

test('google does not skip the second step', function () {
    $user = User::factory()->withTwoFactor()->create(['email' => 'aisyah@gmail.com']);

    comeBackFromGoogle()->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
    $this->get(route('two-factor.login'))->assertOk();
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

test('cancel and an old google page bring the student back to login', function () {
    $this->get(route('google.callback', ['error' => 'access_denied']))->assertRedirect(route('login'));

    Socialite::fake('google', fn () => throw new InvalidStateException);
    $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHas('loginError');

    $this->get(route('login'))->assertInertia(fn ($page) => $page->where('error', 'The Google login took too long. Please try again.'));
});

test('a real callback with a wrong state is refused', function () {
    $this->get(route('google.callback', ['code' => 'x', 'state' => 'made-up']))
        ->assertRedirect(route('login'))->assertSessionHas('loginError');

    $this->assertGuest();
});

test('a student without a password can use the settings', function () {
    $user = User::factory()->create(['password' => null]);
    $this->actingAs($user);

    $this->get(route('security.edit'))->assertRedirect(route('profile.edit'));
    $this->get(route('profile.edit'))->assertInertia(fn ($page) => $page
        ->where('auth.hasPassword', false)->missing('auth.user.google_id')->missing('auth.user.password'));

    $this->delete(route('profile.destroy'))->assertSessionHasNoErrors();
    $this->assertModelMissing($user);
});

test('a student with a password still has to type it to delete the account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->delete(route('profile.destroy'))->assertSessionHasErrors('password');
    $this->assertModelExists($user);
});
