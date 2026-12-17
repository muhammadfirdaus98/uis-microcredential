<?php

use App\Enums\EnrolmentStatus;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use App\Notifications\AccessEnded;
use App\Notifications\AccessEndsSoon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->withoutVite();
    $this->freezeSecond();
    Notification::fake();

    $this->course = new Course(['code' => 'MC1', 'title' => 'Course', 'slug' => 'mc1', 'fee' => 0, 'duration_weeks' => 8]);
    $this->course->status = 'published';
    $this->course->save();
    $topic = $this->course->sections()->create(['title' => 'Topic 1']);
    $this->lesson = $topic->activities()->create(['type' => 'reading', 'title' => 'Text', 'body' => 'x', 'sort_order' => 1]);
    $this->exam = $topic->activities()->create(['type' => 'quiz', 'title' => 'Exam', 'sort_order' => 2])->quiz()->create(['pass_mark' => 50, 'is_final_exam' => true]);
    $question = $this->exam->questions()->create(['question' => '1 + 1?', 'marks' => 1]);
    $this->right = $question->options()->create(['option_text' => '2', 'is_correct' => true]);

    $this->student = User::factory()->create();
    $this->enrolment = beginCourse();
});

function beginCourse(): Enrolment
{
    $enrolment = new Enrolment(['course_id' => test()->course->id, 'fee' => 0]);
    $enrolment->user()->associate(test()->student)->activate();

    return $enrolment;
}

function runExpiry(): void
{
    test()->artisan('enrolments:expire')->assertSuccessful();
}

test('the student is warned once at 7 days and once at 1 day', function () {
    $this->travelTo($this->enrolment->access_until->subDays(8));
    runExpiry();
    Notification::assertNothingSent();

    $this->travelTo($this->enrolment->access_until->subDays(7));
    runExpiry();
    runExpiry();
    $this->travelTo($this->enrolment->access_until->subDays(3));
    runExpiry();
    Notification::assertSentToTimes($this->student, AccessEndsSoon::class, 1);

    $this->travelTo($this->enrolment->access_until->subDay());
    runExpiry();
    runExpiry();
    Notification::assertSentToTimes($this->student, AccessEndsSoon::class, 2);
    Notification::assertNotSentTo($this->student, AccessEnded::class);
});

test('after the scheduler was off, only the 1 day warning is sent', function () {
    $this->travelTo($this->enrolment->access_until->subHours(5));
    runExpiry();

    Notification::assertSentToTimes($this->student, AccessEndsSoon::class, 1);
    expect($this->enrolment->fresh()->warned_days_left)->toBe(1);
});

test('a one week course does not warn right after the start', function () {
    $this->enrolment->forceFill(['access_until' => now()->addWeek()])->save();

    runExpiry();
    Notification::assertNothingSent();

    $this->travel(6)->days();
    runExpiry();
    Notification::assertSentToTimes($this->student, AccessEndsSoon::class, 1);
});

test('the access closes at the exact time, and the enrolment is closed once', function () {
    $this->actingAs($this->student);

    $this->travelTo($this->enrolment->access_until->subSecond());
    $this->get("/learn/mc1/{$this->lesson->id}")->assertOk();

    // The lessons do not wait for the command.
    $this->travelTo($this->enrolment->access_until);
    $this->get("/learn/mc1/{$this->lesson->id}")->assertRedirect(route('dashboard'));

    runExpiry();
    runExpiry();

    expect($this->enrolment->fresh()->status)->toBe(EnrolmentStatus::Expired);
    Notification::assertSentToTimes($this->student, AccessEnded::class, 1);
});

test('a completed course is never warned about or closed', function () {
    $this->enrolment->complete();

    $this->travelTo($this->enrolment->access_until->subDay());
    runExpiry();
    $this->travelTo($this->enrolment->access_until->addDay());
    runExpiry();

    expect($this->enrolment->fresh()->status)->toBe(EnrolmentStatus::Completed);
    Notification::assertNotSentTo($this->student, AccessEndsSoon::class);
    Notification::assertNotSentTo($this->student, AccessEnded::class);
});

test('access without an end date stays open', function () {
    $this->enrolment->forceFill(['access_until' => null])->save();
    $this->travel(5)->years();
    runExpiry();

    expect($this->enrolment->fresh()->status)->toBe(EnrolmentStatus::Active);
    Notification::assertNothingSent();
});

test('an exam that was still open is scored before the enrolment is closed', function (bool $passes) {
    $this->actingAs($this->student)->post("/learn/mc1/{$this->lesson->id}/complete");
    $this->travelTo($this->enrolment->access_until->subMinutes(5));
    $this->post("/learn/mc1/{$this->exam->activity_id}/attempts");
    $attempt = $this->exam->attempts()->sole();

    if ($passes) {
        $this->put("/learn/mc1/{$this->exam->activity_id}/attempts/{$attempt->id}", ['answers' => [$this->right->question_id => $this->right->id]]);
    }

    $this->travelTo($this->enrolment->access_until->addMinutes(5));
    runExpiry();
    expect($this->enrolment->fresh()->status)->toBe(EnrolmentStatus::Active);

    $this->artisan('quiz:close-overdue');
    runExpiry();

    expect($this->enrolment->fresh()->status)->toBe($passes ? EnrolmentStatus::Completed : EnrolmentStatus::Expired);
    Notification::assertSentToTimes($this->student, AccessEnded::class, $passes ? 0 : 1);
})->with(['passed' => true, 'not answered' => false]);

test('enrolling again starts from zero and gets its own warnings', function () {
    $this->enrolment->markLessonDone($this->lesson->id);
    $this->travelTo($this->enrolment->access_until->addDay());
    runExpiry();

    $new = beginCourse();
    $this->actingAs($this->student)->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->has('enrolments', 1)->where('enrolments.0.progress', 0)->where('enrolments.0.daysLeft', 56));

    $this->travelTo($new->access_until->subDays(7));
    runExpiry();
    Notification::assertSentToTimes($this->student, AccessEndsSoon::class, 1);
});

test('a late warning email is not sent any more', function () {
    $mail = new AccessEndsSoon($this->enrolment, 0);
    expect($mail->shouldSend($this->student, 'mail'))->toBeTrue();

    $this->enrolment->complete();
    expect($mail->shouldSend($this->student, 'mail'))->toBeFalse();
});

test('the emails say what happens next', function (int $fee, string $text) {
    config(['payment.bank' => ['name' => 'Bank', 'account_name' => 'UIS', 'account_number' => '1']]);
    $this->course->update(['fee' => $fee]);
    $this->enrolment->refresh();

    $warning = (new AccessEndsSoon($this->enrolment, 40))->toMail($this->student)->render()->toHtml();
    expect($warning)->toContain('40%')->toContain($text);
    expect((new AccessEnded($this->enrolment))->toMail($this->student)->render()->toHtml())->toContain($text);
})->with([
    'free' => [0, 'start from the beginning'],
    'paid' => [50, 'pay the full fee again'],
]);
