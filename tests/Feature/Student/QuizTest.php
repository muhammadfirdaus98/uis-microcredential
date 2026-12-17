<?php

use App\Enums\EnrolmentStatus;
use App\Enums\QuizBlock;
use App\Enums\UserRole;
use App\Filament\Resources\Quizzes\Pages\ViewQuiz;
use App\Filament\Resources\Quizzes\RelationManagers\AttemptsRelationManager;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->freezeSecond();

    $this->course = new Course(['code' => 'MC1', 'title' => 'Course', 'slug' => 'mc1', 'fee' => 0, 'duration_weeks' => 8]);
    $this->course->status = 'published';
    $this->course->save();
    $topic = $this->course->sections()->create(['title' => 'Topic 1']);
    $this->reading = $topic->activities()->create(['type' => 'reading', 'title' => 'Text', 'body' => 'x', 'sort_order' => 1]);
    $this->quiz = addQuiz($topic, 'Quiz 1', ['pass_mark' => 50]);
    $this->exam = addQuiz($topic, 'Final exam', ['pass_mark' => 50, 'is_final_exam' => true]);

    $this->student = User::factory()->create();
    $this->enrolment = new Enrolment(['course_id' => $this->course->id, 'fee' => 0]);
    $this->enrolment->user()->associate($this->student)->activate();
    $this->actingAs($this->student);
});

/**
 * A quiz with two questions, worth 1 and 3 marks.
 *
 * @param  array<string, mixed>  $settings
 */
function addQuiz(object $topic, string $title, array $settings): Quiz
{
    $quiz = $topic->activities()->create(['type' => 'quiz', 'title' => $title, 'sort_order' => 9])->quiz()->create($settings);

    foreach ([1, 3] as $marks) {
        $question = $quiz->questions()->create(['question' => "Worth {$marks}", 'marks' => $marks, 'sort_order' => $marks]);
        $question->options()->create(['option_text' => "Right {$marks}", 'is_correct' => true]);
        $question->options()->create(['option_text' => "Wrong {$marks}"]);
    }

    return $quiz;
}

function quizUrl(Quiz $quiz, string $path = ''): string
{
    return "/learn/mc1/{$quiz->activity_id}{$path}";
}

function start(Quiz $quiz): QuizAttempt
{
    test()->post(quizUrl($quiz, '/attempts'));

    return $quiz->attempts()->latest('id')->firstOrFail();
}

/**
 * Answers for the two questions: true is right, false is wrong, null is skipped.
 *
 * @return array<int, int>
 */
function choices(Quiz $quiz, ?bool $first, ?bool $second): array
{
    return $quiz->questions()->with('options')->get()->values()
        ->mapWithKeys(fn ($question, int $index) => [
            $question->id => [$first, $second][$index] === null
                ? null
                : $question->options->firstWhere('is_correct', [$first, $second][$index])->id,
        ])
        ->filter()
        ->all();
}

function submitAttempt(QuizAttempt $attempt, array $answers): QuizAttempt
{
    test()->post(quizUrl($attempt->quiz, "/attempts/{$attempt->id}/submit"), ['answers' => $answers])
        ->assertRedirect(quizUrl($attempt->quiz, "/attempts/{$attempt->id}"));

    return $attempt->fresh();
}

function finishLessons(): void
{
    test()->post('/learn/mc1/'.test()->reading->id.'/complete');
    submitAttempt(start(test()->quiz), choices(test()->quiz, true, true));
}

// ---------------------------------------------------------------- scoring

test('marks decide the score', function (?bool $first, ?bool $second, string $score, bool $passed) {
    $attempt = submitAttempt(start($this->quiz), choices($this->quiz, $first, $second));

    expect($attempt->score)->toBe($score)->and($attempt->passed)->toBe($passed);
})->with([
    'all right' => [true, true, '100.00', true],
    'only the 3 mark question' => [false, true, '75.00', true],
    'only the 1 mark question' => [true, false, '25.00', false],
    'skipped' => [null, null, '0.00', false],
]);

test('two of three right is 66.66%, below a pass mark of 67', function () {
    $answers = choices($this->quiz, true, true);
    $this->quiz->questions()->update(['marks' => 1]);
    $this->quiz->questions()->create(['question' => 'Third', 'sort_order' => 5])->options()->create(['option_text' => 'Right', 'is_correct' => true]);
    $this->quiz->update(['pass_mark' => 67]);

    $attempt = submitAttempt(start($this->quiz), $answers);

    expect($attempt->score)->toBe('66.66')->and($attempt->passed)->toBeFalse();
});

test('exactly the pass mark is a pass', function () {
    $this->quiz->update(['pass_mark' => 75]);

    expect(submitAttempt(start($this->quiz), choices($this->quiz, false, true))->passed)->toBeTrue();
});

test('passing finishes the lesson, failing does not', function () {
    submitAttempt(start($this->quiz), choices($this->quiz, false, false));
    expect($this->enrolment->completions()->count())->toBe(0);

    submitAttempt(start($this->quiz), choices($this->quiz, true, true));
    expect($this->enrolment->completions()->pluck('activity_id')->all())->toBe([$this->quiz->activity_id]);
});

// ---------------------------------------------------------------- cheating

test('the questions page never contains the correct answers', function () {
    $attempt = start($this->quiz);

    $this->get(quizUrl($this->quiz, "/attempts/{$attempt->id}"))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('learn/attempt')
            ->has('questions', 2)
            ->where('questions.0.options.0', fn ($option) => collect($option)->keys()->all() === ['id', 'text']))
        ->assertDontSee('is_correct')->assertDontSee('isCorrect');
});

test('the browser cannot send a score, or choices from another question or quiz', function () {
    $attempt = start($this->quiz);
    [$first, $second] = $this->quiz->questions()->with('options')->get()->all();
    $other = $this->exam->questions()->with('options')->first();

    $this->post(quizUrl($this->quiz, "/attempts/{$attempt->id}/submit"), [
        'score' => 100, 'passed' => true, 'status' => 'submitted',
        'answers' => [
            $first->id => $second->options[0]->id, // right option, wrong question
            $other->id => $other->options[0]->id, // another quiz
        ],
    ]);

    expect($attempt->fresh()->score)->toBe('0.00')
        ->and($attempt->fresh()->passed)->toBeFalse()
        ->and($attempt->answers()->whereNotNull('question_option_id')->count())->toBe(0);
});

test('a submitted attempt cannot be changed', function () {
    $attempt = submitAttempt(start($this->quiz), choices($this->quiz, false, false));

    $this->put(quizUrl($this->quiz, "/attempts/{$attempt->id}"), ['answers' => choices($this->quiz, true, true)])->assertStatus(409);
    expect(submitAttempt($attempt, choices($this->quiz, true, true))->score)->toBe('0.00');
});

test('a student cannot open the attempt of another student or another quiz', function () {
    $attempt = start($this->quiz);
    $this->get(quizUrl($this->exam, "/attempts/{$attempt->id}"))->assertNotFound();

    $other = User::factory()->create();
    (new Enrolment(['course_id' => $this->course->id, 'fee' => 0]))->user()->associate($other)->activate();
    $this->actingAs($other);

    $this->get(quizUrl($this->quiz, "/attempts/{$attempt->id}"))->assertNotFound();
    $this->put(quizUrl($this->quiz, "/attempts/{$attempt->id}"), ['answers' => []])->assertNotFound();
    $this->post(quizUrl($this->quiz, "/attempts/{$attempt->id}/submit"))->assertNotFound();
});

test('a hidden quiz and a normal lesson cannot be started', function () {
    $this->quiz->activity->update(['is_visible' => false]);

    $this->post(quizUrl($this->quiz, '/attempts'))->assertNotFound();
    $this->post("/learn/mc1/{$this->reading->id}/attempts")->assertNotFound();
    expect(QuizAttempt::count())->toBe(0);
});

// ---------------------------------------------------------------- time

test('answers are saved while working and come back after leaving', function () {
    $attempt = start($this->quiz);
    $this->put(quizUrl($this->quiz, "/attempts/{$attempt->id}"), ['answers' => choices($this->quiz, true, null)])->assertNoContent();

    expect(start($this->quiz)->id)->toBe($attempt->id); // continue, not a second attempt
    $this->get(quizUrl($this->quiz, "/attempts/{$attempt->id}"))->assertInertia(fn (Assert $page) => $page
        ->where('questions.0.chosenId', array_values(choices($this->quiz, true, null))[0])
        ->where('questions.1.chosenId', null));
});

test('after the time is up only the saved answers count', function () {
    $this->quiz->update(['time_limit_minutes' => 10]);
    $attempt = start($this->quiz);
    $this->get(quizUrl($this->quiz, "/attempts/{$attempt->id}"))->assertInertia(fn (Assert $page) => $page->where('attempt.secondsLeft', 600));
    $this->put(quizUrl($this->quiz, "/attempts/{$attempt->id}"), ['answers' => choices($this->quiz, true, null)]);

    $this->travel(11)->minutes();

    $this->put(quizUrl($this->quiz, "/attempts/{$attempt->id}"), ['answers' => choices($this->quiz, true, true)])->assertStatus(409);
    $late = submitAttempt($attempt, choices($this->quiz, true, true));
    expect($late->score)->toBe('25.00')
        ->and($late->submitted_at->equalTo($attempt->due_at))->toBeTrue();
});

test('answers sent at the last second still count', function () {
    $this->quiz->update(['time_limit_minutes' => 10]);
    $attempt = start($this->quiz);
    $this->travel(603)->seconds();

    expect(submitAttempt($attempt, choices($this->quiz, true, true))->score)->toBe('100.00');
});

test('an abandoned attempt is scored when the student returns', function () {
    $this->quiz->update(['time_limit_minutes' => 10]);
    $attempt = start($this->quiz);
    $this->travel(1)->hours();

    $this->get(quizUrl($this->quiz))->assertInertia(fn (Assert $page) => $page
        ->where('quiz.hasOpenAttempt', false)->has('quiz.attempts', 1));
    expect($attempt->fresh()->submitted_at)->not->toBeNull();
});

test('an abandoned attempt is also scored by the scheduled command', function () {
    $this->quiz->update(['time_limit_minutes' => 10]);
    $abandoned = start($this->quiz);
    $this->put(quizUrl($this->quiz, "/attempts/{$abandoned->id}"), ['answers' => choices($this->quiz, true, true)]);

    $this->artisan('quiz:close-overdue')->expectsOutputToContain('Closed 0');
    $this->travel(12)->minutes();
    $this->artisan('quiz:close-overdue')->expectsOutputToContain('Closed 1');

    expect($abandoned->fresh()->passed)->toBeTrue()
        ->and($this->enrolment->completions()->count())->toBe(1);
});

test('a quiz without a time limit shows no clock until the access is nearly over', function () {
    $clock = fn (QuizAttempt $attempt) => $this->get(quizUrl($this->quiz, "/attempts/{$attempt->id}"))->inertiaProps('attempt.secondsLeft');

    expect($clock(start($this->quiz)))->toBeNull();

    $this->travelTo($this->enrolment->access_until->subHour());
    expect($clock(start($this->quiz)))->toBe(3570);
});

test('an attempt ends when the course access ends', function () {
    $this->quiz->update(['time_limit_minutes' => 60]);
    $this->enrolment->forceFill(['access_until' => now()->addMinutes(10)])->save();

    expect(start($this->quiz)->due_at->equalTo(now()->addMinutes(10)->subSeconds(30)))->toBeTrue();
});

// ---------------------------------------------------------------- attempts

test('the number of attempts is limited', function () {
    $this->quiz->update(['max_attempts' => 2]);
    submitAttempt(start($this->quiz), choices($this->quiz, false, false));
    submitAttempt(start($this->quiz), choices($this->quiz, false, false));

    $this->post(quizUrl($this->quiz, '/attempts'))->assertRedirect(quizUrl($this->quiz));
    expect($this->quiz->attempts()->count())->toBe(2);
    $this->get(quizUrl($this->quiz))->assertInertia(fn (Assert $page) => $page->where('quiz.block', QuizBlock::NoAttemptsLeft->value));
});

test('a passed quiz cannot be taken again', function () {
    submitAttempt(start($this->quiz), choices($this->quiz, true, true));

    $this->post(quizUrl($this->quiz, '/attempts'));
    expect($this->quiz->attempts()->count())->toBe(1);
});

test('correct answers are only shown when there is nothing left to try', function () {
    $this->quiz->update(['max_attempts' => 2]);
    $first = submitAttempt(start($this->quiz), choices($this->quiz, false, true));
    expect($first->passed)->toBeTrue();
    $this->get(quizUrl($this->quiz, "/attempts/{$first->id}"))->assertInertia(fn (Assert $page) => $page
        ->component('learn/result')->where('review.0.isCorrect', false)->where('review.0.correct', 'Right 1'));
});

test('a failed quiz shows what was wrong, without the correct answer', function () {
    $attempt = submitAttempt(start($this->quiz), choices($this->quiz, true, false));

    $this->get(quizUrl($this->quiz, "/attempts/{$attempt->id}"))
        ->assertInertia(fn (Assert $page) => $page
            ->where('review.0.isCorrect', true)
            ->where('review.1.isCorrect', false)->where('review.1.chosen', 'Wrong 3')->where('review.1.correct', null))
        ->assertDontSee('Right 3');
});

// ---------------------------------------------------------------- final exam

test('the final exam opens after all other required lessons', function () {
    $this->post(quizUrl($this->exam, '/attempts'))->assertRedirect(quizUrl($this->exam));
    expect($this->exam->attempts()->count())->toBe(0);

    finishLessons();

    expect(start($this->exam)->isInProgress())->toBeTrue();
});

test('passing the final exam completes the course', function () {
    finishLessons();
    submitAttempt(start($this->exam), choices($this->exam, true, true));

    expect($this->enrolment->fresh()->status)->toBe(EnrolmentStatus::Completed)
        ->and($this->enrolment->fresh()->completed_at)->not->toBeNull();
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('enrolments.0.status', 'completed')->where('enrolments.0.progress', 100));
    $this->get(quizUrl($this->quiz))->assertOk(); // can still read the course
});

test('a failed final exam shows only the score', function () {
    finishLessons();
    $attempt = submitAttempt(start($this->exam), choices($this->exam, true, false));

    $this->get(quizUrl($this->exam, "/attempts/{$attempt->id}"))->assertInertia(fn (Assert $page) => $page
        ->where('result.score', 25)->where('review', null));
    expect($this->enrolment->fresh()->status)->toBe(EnrolmentStatus::Active);
});

test('a course cannot be published with an optional final exam', function () {
    $this->exam->activity->update(['is_required' => false]);

    expect($this->course->publishingProblems())->toHaveCount(1);
});

// ---------------------------------------------------------------- results for staff

test('an admin sees the results and can delete an attempt, which undoes the pass', function () {
    finishLessons();
    $attempt = submitAttempt(start($this->exam), choices($this->exam, true, true));
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->forceFill(['role' => UserRole::Admin])->save()));
    Filament::setCurrentPanel('admin');

    $this->get("/admin/quizzes/{$this->exam->id}")->assertOk()->assertSee('Results');
    $this->get("/admin/quizzes/{$this->exam->id}?relation=0")->assertOk()->assertSeeLivewire(AttemptsRelationManager::class);
    Livewire::test(AttemptsRelationManager::class, ['ownerRecord' => $this->exam, 'pageClass' => ViewQuiz::class])
        ->assertCanSeeTableRecords([$attempt])
        ->assertSee($this->student->email)
        ->assertSee($attempt->submitted_at->timezone('Asia/Kuala_Lumpur')->format('j M Y, g:i A'))
        ->callAction(TestAction::make('deleteAttempt')->table($attempt));

    expect(QuizAttempt::find($attempt->id))->toBeNull()
        ->and($this->enrolment->fresh()->status)->toBe(EnrolmentStatus::Active)
        ->and($this->enrolment->completions()->where('activity_id', $this->exam->activity_id)->exists())->toBeFalse()
        ->and($this->exam->fresh()->isLocked())->toBeFalse();
});

test('a lecturer sees the results of their course but cannot delete them', function () {
    $attempt = submitAttempt(start($this->quiz), choices($this->quiz, true, true));
    $lecturer = tap(User::factory()->create(), fn (User $user) => $user->forceFill(['role' => UserRole::Lecturer])->save());
    $this->course->staff()->attach($lecturer, ['role' => 'coordinator']);
    $this->actingAs($lecturer);
    Filament::setCurrentPanel('admin');

    Livewire::test(AttemptsRelationManager::class, ['ownerRecord' => $this->quiz, 'pageClass' => ViewQuiz::class])
        ->assertCanSeeTableRecords([$attempt])
        ->assertActionHidden(TestAction::make('deleteAttempt')->table($attempt));
});
