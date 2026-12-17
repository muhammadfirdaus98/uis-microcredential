<?php

use App\Actions\IssueCertificate;
use App\Enums\EnrolmentStatus;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\AttemptAnswer;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Small helpers, so each test shows only the rule it checks.
 */
function makeCourse(string $code = 'MC1'): Course
{
    return Course::create([
        'code' => $code,
        'title' => "Course {$code}",
        'slug' => strtolower($code),
        'fee' => 50,
        'duration_weeks' => 8,
    ]);
}

function makeQuiz(Course $course): Quiz
{
    $section = $course->sections()->create(['title' => 'Module 1']);
    $activity = $section->activities()->create(['type' => 'quiz', 'title' => 'Final exam']);
    $quiz = $activity->quiz()->create(['is_final_exam' => true, 'pass_mark' => 60]);

    $question = $quiz->questions()->create(['question' => '1 + 1 = 2?']);
    $question->options()->create(['option_text' => 'True', 'is_correct' => true]);
    $question->options()->create(['option_text' => 'False']);

    return $quiz;
}

function enrol(User $user, Course $course): Enrolment
{
    return Enrolment::create(['user_id' => $user->id, 'course_id' => $course->id, 'fee' => $course->fee]);
}

test('new users are students and cannot give themselves a role', function () {
    $user = User::create([
        'name' => 'Ali',
        'email' => 'ali@example.com',
        'password' => 'password',
        'role' => 'admin',
    ]);

    expect($user->fresh()->role)->toBe(UserRole::Student);
});

test('a user can exist without a password for google login', function () {
    $user = User::factory()->create(['password' => null, 'google_id' => '123']);

    expect($user->fresh()->password)->toBeNull();
});

test('a student can only have one open enrolment per course', function () {
    $user = User::factory()->create();
    $course = makeCourse();

    enrol($user, $course);

    expect(fn () => enrol($user, $course))->toThrow(UniqueConstraintViolationException::class);
});

test('a student can enrol in different courses at the same time', function () {
    $user = User::factory()->create();

    enrol($user, makeCourse('MC1'));
    enrol($user, makeCourse('MC2'));

    expect($user->enrolments()->open()->count())->toBe(2);
});

test('a student can pay again after the enrolment expires, and the old one stays', function () {
    $user = User::factory()->create();
    $course = makeCourse();

    foreach (range(1, 2) as $i) {
        $enrolment = enrol($user, $course);
        $enrolment->status = EnrolmentStatus::Expired;
        $enrolment->save();
    }

    enrol($user, $course);

    expect($user->enrolments()->count())->toBe(3)
        ->and($user->enrolments()->open()->count())->toBe(1);
});

test('access follows the status and the end date', function () {
    $enrolment = enrol(User::factory()->create(), makeCourse());
    expect($enrolment->hasAccess())->toBeFalse();

    $enrolment->status = EnrolmentStatus::Active;
    expect($enrolment->hasAccess())->toBeTrue(); // no end date = never expires

    $enrolment->access_until = now()->addDay();
    expect($enrolment->hasAccess())->toBeTrue();

    $enrolment->access_until = now()->subMinute();
    expect($enrolment->hasAccess())->toBeFalse();
});

test('the same gateway payment cannot be recorded twice', function () {
    $enrolment = enrol(User::factory()->create(), makeCourse());

    $pay = function () use ($enrolment) {
        $payment = new Payment(['enrolment_id' => $enrolment->id, 'amount' => 50, 'method' => 'online']);
        $payment->gateway_ref = 'BILL-1';
        $payment->save();
    };

    $pay();

    expect($pay)->toThrow(UniqueConstraintViolationException::class);
});

test('browser data cannot confirm a payment or set a quiz score', function () {
    $payment = new Payment(['amount' => 50, 'status' => 'verified', 'reviewed_by' => 1]);
    $attempt = new QuizAttempt(['attempt_no' => 1, 'score' => 100, 'passed' => true]);

    expect($payment->status->value)->toBe('pending')
        ->and($payment->reviewed_by)->toBeNull()
        ->and($attempt->score)->toBeNull()
        ->and($attempt->passed)->toBeNull();
});

test('the correct answer is not sent to the browser', function () {
    $quiz = makeQuiz(makeCourse())->load('questions.options');

    expect($quiz->toJson())->toContain('True')->not->toContain('is_correct');
});

test('a quiz with attempts is locked and its course content cannot be deleted', function () {
    $course = makeCourse();
    $quiz = makeQuiz($course);
    expect($quiz->isLocked())->toBeFalse();

    $enrolment = enrol(User::factory()->create(), $course);
    $attempt = QuizAttempt::create(['quiz_id' => $quiz->id, 'enrolment_id' => $enrolment->id, 'attempt_no' => 1]);
    AttemptAnswer::create([
        'quiz_attempt_id' => $attempt->id,
        'question_id' => $quiz->questions->first()->id,
        'question_option_id' => null,
    ]);

    expect($quiz->isLocked())->toBeTrue()
        ->and(fn () => $course->sections->first()->delete())->toThrow(QueryException::class)
        ->and(Activity::count())->toBe(1);
});

test('users, courses and enrolments with records cannot be deleted', function () {
    $user = User::factory()->create();
    $course = makeCourse();
    $enrolment = enrol($user, $course);
    $enrolment->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
    app(IssueCertificate::class)($enrolment);

    expect(fn () => $user->delete())->toThrow(QueryException::class)
        ->and(fn () => $course->delete())->toThrow(QueryException::class)
        ->and(fn () => $enrolment->delete())->toThrow(QueryException::class)
        ->and($enrolment->certificate->isValid())->toBeTrue();
});

test('lecturers are linked to courses with a role', function () {
    $lecturer = User::factory()->create();
    $course = makeCourse();
    $course->staff()->attach($lecturer, ['role' => 'coordinator']);

    expect($course->staff->first()->pivot->role->value)->toBe('coordinator')
        ->and($lecturer->taughtCourses->first()->is($course))->toBeTrue();
});

test('only published courses with open enrolment accept students', function () {
    $course = makeCourse();
    expect($course->acceptsEnrolments())->toBeFalse()
        ->and(Course::published()->count())->toBe(0);

    $course->status = 'published';
    $course->save();

    expect($course->acceptsEnrolments())->toBeTrue()
        ->and(Course::published()->count())->toBe(1);
});
