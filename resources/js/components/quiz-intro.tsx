import { Form, Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatScore } from '@/lib/format';
import { show, store } from '@/routes/learn/attempts';
import type { QuizBlock, QuizSummary } from '@/types';

const blockMessages: Record<QuizBlock, string> = {
    no_questions: 'This quiz has no questions yet.',
    already_passed: 'You have passed this quiz.',
    no_attempts_left: 'You have used all your attempts.',
    lessons_unfinished:
        'Finish all the other lessons first. Then you can take the final exam.',
};

/**
 * What to expect before starting a quiz, and the earlier results.
 */
export function QuizIntro({
    slug,
    lessonId,
    quiz,
}: {
    slug: string;
    lessonId: number;
    quiz: QuizSummary;
}) {
    const facts = [
        ['Questions', String(quiz.questionCount)],
        ['Pass mark', `${quiz.passMark}%`],
        [
            'Time limit',
            quiz.timeLimitMinutes
                ? `${quiz.timeLimitMinutes} minutes`
                : 'No limit',
        ],
        [
            'Attempts',
            quiz.maxAttempts
                ? `${quiz.attempts.length} of ${quiz.maxAttempts} used`
                : 'Unlimited',
        ],
    ];
    const canStart = quiz.hasOpenAttempt || quiz.block === null;

    return (
        <div className="space-y-8">
            <div className="rounded-xl border p-5">
                <dl className="grid grid-cols-2 gap-5 sm:grid-cols-4">
                    {facts.map(([label, value]) => (
                        <div key={label}>
                            <dt className="text-sm text-muted-foreground">
                                {label}
                            </dt>
                            <dd className="mt-1 font-medium">{value}</dd>
                        </div>
                    ))}
                </dl>

                <div className="mt-5 border-t pt-5">
                    {canStart ? (
                        <Form
                            {...store.form({
                                course: slug,
                                activity: lessonId,
                            })}
                            className="flex flex-wrap items-center gap-4"
                        >
                            {({ processing }) => (
                                <>
                                    <Button disabled={processing}>
                                        <StartLabel quiz={quiz} />
                                    </Button>
                                    {quiz.timeLimitMinutes && (
                                        <p className="text-sm text-muted-foreground">
                                            {quiz.hasOpenAttempt
                                                ? 'The time is still running.'
                                                : 'The time starts when you press the button, and does not stop if you leave.'}
                                        </p>
                                    )}
                                </>
                            )}
                        </Form>
                    ) : (
                        quiz.block && <p>{blockMessages[quiz.block]}</p>
                    )}
                </div>
            </div>

            {quiz.attempts.length > 0 && (
                <section>
                    <h2 className="text-lg font-semibold">Your attempts</h2>
                    <ul className="mt-4 divide-y rounded-xl border">
                        {quiz.attempts.map((attempt) => (
                            <li
                                key={attempt.id}
                                className="flex flex-wrap items-center gap-x-6 gap-y-2 p-4 text-sm"
                            >
                                <span className="font-medium">
                                    Attempt {attempt.attemptNo}
                                </span>
                                <span className="text-muted-foreground">
                                    {formatDateTime(attempt.submittedAt)}
                                </span>
                                <span className="ml-auto tabular-nums">
                                    {formatScore(attempt.score)}
                                </span>
                                <Badge
                                    variant={
                                        attempt.passed ? 'default' : 'secondary'
                                    }
                                >
                                    {attempt.passed ? 'Passed' : 'Not passed'}
                                </Badge>
                                <Link
                                    href={show({
                                        course: slug,
                                        activity: lessonId,
                                        attempt: attempt.id,
                                    })}
                                    className="underline underline-offset-4"
                                >
                                    View
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}

function StartLabel({ quiz }: { quiz: QuizSummary }) {
    const name = quiz.isFinalExam ? 'final exam' : 'quiz';

    if (quiz.hasOpenAttempt) {
        return `Continue ${name}`;
    }

    return quiz.attempts.length > 0 ? 'Try again' : `Start ${name}`;
}
