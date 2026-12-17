<?php

use App\Enums\UserRole;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    Filament::setCurrentPanel('admin');
});

function staff(UserRole $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->role = $role;
    $user->save();

    return $user;
}

function invited(): User
{
    return staff(UserRole::Finance, ['password' => null, 'email_verified_at' => null]);
}

function invitationLink(User $user): string
{
    return (new StaffInvitation)->toMail($user)->actionUrl;
}

test('an admin adds a bendahari, who gets an invitation', function () {
    $this->actingAs(staff(UserRole::Admin));

    Livewire::test(ManageUsers::class)
        ->callAction(CreateAction::class, ['name' => 'Puan Salmah', 'email' => 'Salmah@UIS.edu.my', 'role' => 'finance'])
        ->assertHasNoFormErrors();

    $user = User::firstWhere('email', 'salmah@uis.edu.my');
    expect($user->role)->toBe(UserRole::Finance)->and($user->password)->toBeNull()->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, StaffInvitation::class);
});

test('an admin cannot make another admin', function () {
    $this->actingAs(staff(UserRole::Admin));
    $student = User::factory()->create();

    Livewire::test(ManageUsers::class)
        ->callAction(CreateAction::class, ['name' => 'X', 'email' => 'x@uis.edu.my', 'role' => 'admin'])
        ->assertHasFormErrors(['role']);

    Livewire::test(ManageUsers::class)
        ->callAction(TestAction::make('edit')->table($student), ['role' => 'admin'])
        ->assertHasFormErrors(['role']);

    expect(User::where('role', 'admin')->count())->toBe(1);
});

test('an admin cannot change another admin', function () {
    $this->actingAs(staff(UserRole::Admin));
    $other = staff(UserRole::Admin);

    Livewire::test(ManageUsers::class)
        ->assertActionHidden(TestAction::make('edit')->table($other))
        ->assertActionHidden(TestAction::make('invite')->table($other));
});

test('an email that already has an account is refused', function () {
    $this->actingAs(staff(UserRole::Admin));
    User::factory()->create(['email' => 'salmah@uis.edu.my']);

    Livewire::test(ManageUsers::class)
        ->callAction(CreateAction::class, ['name' => 'Salmah', 'email' => 'SALMAH@uis.edu.my', 'role' => 'finance'])
        ->assertHasFormErrors(['email']);
});

test('a google student who becomes staff is asked to choose a password', function () {
    $this->actingAs(staff(UserRole::Admin));
    $google = User::factory()->create(['password' => null]);
    $normal = User::factory()->create();

    foreach ([$google, $normal] as $user) {
        Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($user), ['role' => 'lecturer'])->assertHasNoFormErrors();
    }

    expect($google->fresh()->role)->toBe(UserRole::Lecturer);
    Notification::assertSentTo($google, StaffInvitation::class);
    Notification::assertNotSentTo($normal, StaffInvitation::class);
});

test('an invitation can be sent again until it is used', function () {
    $this->actingAs(staff(UserRole::Admin));
    $user = invited();

    Livewire::test(ManageUsers::class)
        ->assertActionHidden(TestAction::make('invite')->table(staff(UserRole::Lecturer)))
        ->callAction(TestAction::make('invite')->table($user));

    Notification::assertSentTo($user, StaffInvitation::class);
});

test('only an admin opens the users page', function (UserRole $role) {
    $this->actingAs(staff($role))->get('/admin/users')->assertForbidden();
})->with([UserRole::Lecturer, UserRole::Finance, UserRole::Student]);

test('the invited person chooses a password, logs in and lands on payments', function () {
    $user = invited();
    $link = invitationLink($user);

    // Opened on the computer of the admin who is still logged in.
    $reset = $this->actingAs(staff(UserRole::Admin))->get($link)->assertRedirect()->headers->get('Location');
    $this->assertGuest();
    $this->get($reset)->assertOk();

    $this->post(route('password.update'), [
        'token' => basename((string) parse_url($reset, PHP_URL_PATH)),
        'email' => $user->email,
        'password' => 'a-good-password',
        'password_confirmation' => 'a-good-password',
    ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()->and($user->fresh()->needsPassword())->toBeFalse();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'a-good-password'])->assertRedirect(route('dashboard', absolute: false));
    $this->get(route('dashboard'))->assertRedirect(PaymentResource::getUrl(panel: 'admin'));
    $this->get(PaymentResource::getUrl(panel: 'admin'))->assertOk();

    // The link is dead now.
    auth()->logout();
    $this->get($link)->assertRedirect(route('login'))->assertSessionHas('loginError');
});

test('an old or changed invitation does not work', function () {
    $user = invited();
    $link = invitationLink($user);

    $this->get(str_replace("invitation/{$user->id}", 'invitation/'.invited()->id, $link))->assertRedirect(route('login'));
    $this->travel(8)->days();
    $this->get($link)->assertRedirect(route('login'))->assertSessionHas('loginError');

    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});

test('an invited person cannot log in before choosing a password', function () {
    $this->post(route('login.store'), ['email' => invited()->email, 'password' => ''])->assertSessionHasErrors();
    $this->post(route('login.store'), ['email' => invited()->email, 'password' => 'anything'])->assertSessionHasErrors();

    $this->assertGuest();
});

test('lecturers land on the courses and students stay on my courses', function () {
    $this->actingAs(staff(UserRole::Lecturer))->get(route('dashboard'))->assertRedirect(CourseResource::getUrl(panel: 'admin'));
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
});

test('a new password logs out the other devices', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    User::find($user->id)->update(['password' => 'changed-elsewhere']);
    auth()->forgetGuards();

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('the developer creates an admin', function () {
    $this->artisan('user:admin')
        ->expectsQuestion('Email address', 'Firdaus@uis.edu.my')
        ->expectsQuestion('Full name', 'Firdaus')
        ->expectsQuestion('Password', 'a-good-password')
        ->assertSuccessful();

    $user = User::sole();
    expect($user->role)->toBe(UserRole::Admin)->and($user->email)->toBe('firdaus@uis.edu.my')
        ->and($user->hasVerifiedEmail())->toBeTrue()->and(Hash::check('a-good-password', $user->password))->toBeTrue();
});

test('the developer promotes an existing person only after saying yes', function () {
    $user = User::factory()->create(['name' => 'Ali']);
    $question = 'Ali already has an account as Student. Make this person an admin?';

    $this->artisan('user:admin')->expectsQuestion('Email address', $user->email)->expectsConfirmation($question, 'no')->assertFailed();
    expect($user->fresh()->role)->toBe(UserRole::Student);

    $this->artisan('user:admin')->expectsQuestion('Email address', $user->email)->expectsConfirmation($question, 'yes')->assertSuccessful();
    expect($user->fresh()->role)->toBe(UserRole::Admin);
});

test('the developer takes the admin role away', function () {
    $admin = staff(UserRole::Admin);

    $this->artisan('user:admin --remove')->expectsQuestion('Email address', $admin->email)->assertSuccessful();

    expect($admin->fresh()->role)->toBe(UserRole::Student);
    $this->artisan('user:admin --remove')->expectsQuestion('Email address', $admin->email)->assertFailed();
});
