<?php

namespace App\Http\Controllers;

use App\Actions\StartQuizAttempt;
use App\Actions\SubmitQuizAttempt;
use App\Enums\ActivityType;
use App\Enums\EnrolmentStatus;
use App\Models\Activity;
use App\Models\AttemptAnswer;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Taking a quiz. Every route is behind EnsureCourseAccess. The correct answers
 * never leave the server while the student can still use them.
 */
class QuizAttemptController extends Controller
{
    /**
     * Start an attempt, or continue the open one.
     */
    public function store(Request $request, Course $course, Activity $activity, StartQuizAttempt $start): RedirectResponse
    {
        $attempt = $start($this->enrolment($request), $this->quiz($activity));

        return $attempt === null
            ? to_route('learn.show', [$course, $activity])
            : to_route('learn.attempts.show', [$course, $activity, $attempt]);
    }

    /**
     * Show the questions, or the result once the attempt is submitted.
     */
    public function show(Request $request, Course $course, Activity $activity, int $attempt, SubmitQuizAttempt $submit): Response
    {
        $attempt = $this->attempt($request, $activity, $attempt);

        if ($attempt->isOverdue()) {
            $attempt = $submit($attempt);
        }

        return $attempt->isInProgress()
            ? $this->questionsPage($course, $activity, $attempt)
            : $this->resultPage($course, $activity, $attempt);
    }

    /**
     * Save answers while the student works, so a lost connection loses nothing.
     */
    public function update(Request $request, Course $course, Activity $activity, int $attempt): HttpResponse
    {
        $attempt = $this->attempt($request, $activity, $attempt);
        $choices = $this->choices($request);

        $isSaved = DB::transaction(function () use ($attempt, $choices): bool {
            $attempt = QuizAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if (! $attempt->acceptsAnswers()) {
                return false;
            }

            $attempt->saveChoices($choices);

            return true;
        });

        return response()->noContent($isSaved ? 204 : 409);
    }

    /**
     * Finish the attempt and show the result.
     */
    public function submit(Request $request, Course $course, Activity $activity, int $attempt, SubmitQuizAttempt $submit): RedirectResponse
    {
        $attempt = $submit($this->attempt($request, $activity, $attempt), $this->choices($request));

        return to_route('learn.attempts.show', [$course, $activity, $attempt]);
    }

    private function questionsPage(Course $course, Activity $activity, QuizAttempt $attempt): Response
    {
        $chosen = $attempt->answers()->pluck('question_option_id', 'question_id');

        return Inertia::render('learn/attempt', [
            'course' => $course->only('title', 'slug'),
            'lesson' => $activity->only('id', 'title'),
            'attempt' => [
                'id' => $attempt->id,
                'secondsLeft' => $this->secondsLeft($attempt),
            ],
            'questions' => $attempt->quiz->questions()->with('options')->get()->map(fn (Question $question): array => [
                'id' => $question->id,
                'question' => $question->question,
                'marks' => (float) $question->marks,
                'options' => $question->options->map(fn (QuestionOption $option): array => [
                    'id' => $option->id,
                    'text' => $option->option_text,
                ]),
                'chosenId' => $chosen->get($question->id),
            ]),
        ]);
    }

    /**
     * For the clock on the page. Seconds, not a time, because the clock on the
     * student's computer can be wrong. An attempt without a time limit ends with
     * the course access, so there is no clock until that is less than a day away.
     */
    private function secondsLeft(QuizAttempt $attempt): ?int
    {
        if ($attempt->due_at === null || $attempt->due_at->isAfter(now()->addDay())) {
            return null;
        }

        return max(0, (int) now()->diffInSeconds($attempt->due_at));
    }

    private function resultPage(Course $course, Activity $activity, QuizAttempt $attempt): Response
    {
        $quiz = $attempt->quiz;
        $block = $quiz->blockFor($attempt->enrolment);

        // The final exam stays secret until it is passed. Other quizzes show what was right
        // or wrong, and the correct answers once there is nothing left to try.
        $isSettled = $block?->isSettled() ?? false;
        $hasPassed = $attempt->enrolment->quizAttempts()->whereBelongsTo($quiz)->where('passed', true)->exists();
        $showReview = ! $quiz->is_final_exam || $hasPassed;

        return Inertia::render('learn/result', [
            'course' => $course->only('title', 'slug'),
            'lesson' => $activity->only('id', 'title'),
            'result' => [
                'attemptNo' => $attempt->attempt_no,
                'score' => (float) $attempt->score,
                'passed' => $attempt->passed,
                'passMark' => $quiz->pass_mark,
                'isFinalExam' => $quiz->is_final_exam,
                'isCourseCompleted' => $attempt->enrolment->status === EnrolmentStatus::Completed,
                'badge' => $attempt->passed && $activity->section->badge_path !== null && $attempt->enrolment->badges()->whereBelongsTo($activity->section)->exists()
                    ? ['title' => $activity->section->title, 'imageUrl' => $activity->section->badgeUrl()]
                    : null,
                'block' => $block,
            ],
            'review' => $showReview ? $this->review($attempt, $isSettled) : null,
        ]);
    }

    /**
     * @return array<int, array{id: int, question: string, isCorrect: bool, chosen: string|null, correct: string|null}>
     */
    private function review(QuizAttempt $attempt, bool $showCorrectAnswers): array
    {
        $answers = $attempt->answers()->with('option')->get()->keyBy('question_id');

        return $attempt->quiz->questions()->with('options')->get()
            ->map(function (Question $question) use ($answers, $showCorrectAnswers): array {
                /** @var AttemptAnswer|null $answer */
                $answer = $answers->get($question->id);

                return [
                    'id' => $question->id,
                    'question' => $question->question,
                    'isCorrect' => $answer?->option->is_correct ?? false,
                    'chosen' => $answer?->option?->option_text,
                    'correct' => $showCorrectAnswers ? $question->options->firstWhere('is_correct', true)?->option_text : null,
                ];
            })
            ->all();
    }

    /**
     * A hidden quiz is not found, the same as other hidden lessons.
     */
    private function quiz(Activity $activity): Quiz
    {
        abort_unless($activity->isLesson() && $activity->type === ActivityType::Quiz && $activity->quiz !== null, 404);

        return $activity->quiz;
    }

    /**
     * Students can only reach attempts from their own current enrolment.
     */
    private function attempt(Request $request, Activity $activity, int $id): QuizAttempt
    {
        return $this->enrolment($request)->quizAttempts()->whereBelongsTo($this->quiz($activity))->findOrFail($id);
    }

    private function enrolment(Request $request): Enrolment
    {
        return $request->attributes->get('enrolment');
    }

    /**
     * @return array<int|string, mixed>
     */
    private function choices(Request $request): array
    {
        $data = $request->validate(['answers' => ['sometimes', 'array', 'max:500'], 'answers.*' => ['nullable', 'integer']]);

        return $data['answers'] ?? [];
    }
}
