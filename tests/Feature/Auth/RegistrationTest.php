<?php

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('a visitor who wants to enrol comes back to the course after registering and verifying', function () {
    Notification::fake();
    $course = new Course(['code' => 'MC1', 'title' => 'Course', 'slug' => 'mc1', 'fee' => 0]);
    $course->status = 'published';
    $course->save();
    $enrolPage = route('courses.enrol', $course);

    $this->get($enrolPage)->assertRedirect(route('login'));
    $this->post(route('register.store'), [
        'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'a-good-password', 'password_confirmation' => 'a-good-password',
    ])->assertRedirect($enrolPage);
    $this->get($enrolPage)->assertRedirect(route('verification.notice'));

    // The waiting page stays, until the link is opened on another device.
    $this->get(route('verification.notice'))->assertOk();
    User::sole()->markEmailAsVerified();
    auth()->forgetGuards();

    $this->get(route('verification.notice'))->assertRedirect($enrolPage);
    $this->get($enrolPage)->assertOk();
});
