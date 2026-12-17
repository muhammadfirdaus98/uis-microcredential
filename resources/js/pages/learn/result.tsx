import { Form, Head, Link } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatScore } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as certificates } from '@/routes/certificates';
import { index as learn, show as showLesson } from '@/routes/learn';
import { store } from '@/routes/learn/attempts';
import type { QuizBlock } from '@/types';

type ReviewItem = {
    id: number;
    question: string;
    isCorrect: boolean;
    chosen: string | null;
    correct: string | null;
};

type Props = {
    course: { title: string; slug: string };
    lesson: { id: number; title: string };
    result: {
        attemptNo: number;
        score: number;
        passed: boolean;
        passMark: number;
        isFinalExam: boolean;
        isCourseCompleted: boolean;
        block: QuizBlock | null;
        badge: { title: string; imageUrl: string } | null;
    };
    review: ReviewItem[] | null;
};

export default function LearnResult({ course, lesson, result, review }: Props) {
    return (
        <main className="mx-auto max-w-3xl px-4 py-10">
            <Head title={`Result - ${lesson.title}`} />

            <p className="text-sm text-muted-foreground">
                {course.title} · Attempt {result.attemptNo}
            </p>
            <h1 className="mt-1 text-2xl font-semibold tracking-tight text-balance">
                {lesson.title}
            </h1>

            <div
                className={cn(
                    'mt-6 rounded-xl border p-8 text-center',
                    result.passed &&
                        'border-green-600/40 bg-green-50 dark:bg-green-950/30',
                )}
            >
                <p className="text-5xl font-semibold tracking-tight tabular-nums">
                    {formatScore(result.score)}
                </p>
                <p className="mt-3 text-lg font-medium">
                    {result.passed ? 'You passed' : 'Not passed this time'}
                </p>
                <p className="mt-1 text-sm text-muted-foreground">
                    {resultMessage(result)}
                </p>
                {result.badge && (
                    <div className="mt-6">
                        <img
                            src={result.badge.imageUrl}
                            alt=""
                            className="mx-auto h-40 rounded-lg bg-white p-2"
                        />
                        <p className="mt-2 text-sm font-medium">
                            You earned the badge for {result.badge.title}
                        </p>
                    </div>
                )}
                <div className="mt-6 flex flex-wrap justify-center gap-3">
                    <NextSteps
                        slug={course.slug}
                        lessonId={lesson.id}
                        result={result}
                    />
                </div>
            </div>

            {review && (
                <section className="mt-10">
                    <h2 className="text-lg font-semibold">Your answers</h2>
                    <ol className="mt-4 divide-y rounded-xl border">
                        {review.map((item, index) => (
                            <ReviewRow
                                key={item.id}
                                number={index + 1}
                                item={item}
                            />
                        ))}
                    </ol>
                </section>
            )}
        </main>
    );
}

function resultMessage(result: Props['result']): string {
    if (result.passed) {
        return result.isFinalExam && result.isCourseCompleted
            ? 'Congratulations, you have completed the course.'
            : `The pass mark is ${result.passMark}%.`;
    }

    if (result.block === 'no_attempts_left') {
        return `You need ${result.passMark}% to pass, and you have used all your attempts. Please contact us.`;
    }

    return `You need ${result.passMark}% to pass.`;
}

function NextSteps({
    slug,
    lessonId,
    result,
}: {
    slug: string;
    lessonId: number;
    result: Props['result'];
}) {
    if (result.isCourseCompleted) {
        return (
            <Button asChild>
                <Link href={certificates()}>Get your certificate</Link>
            </Button>
        );
    }

    if (result.passed) {
        return (
            <Button asChild>
                <Link href={learn(slug)}>Continue course</Link>
            </Button>
        );
    }

    return (
        <>
            {result.block === null && (
                <Form {...store.form({ course: slug, activity: lessonId })}>
                    {({ processing }) => (
                        <Button disabled={processing}>Try again</Button>
                    )}
                </Form>
            )}
            <Button variant="outline" asChild>
                <Link href={showLesson({ course: slug, activity: lessonId })}>
                    Back to course
                </Link>
            </Button>
        </>
    );
}

function ReviewRow({ number, item }: { number: number; item: ReviewItem }) {
    return (
        <li className="flex gap-4 p-5">
            {item.isCorrect ? (
                <Check
                    aria-label="Correct"
                    className="mt-0.5 size-5 shrink-0 text-green-600 dark:text-green-500"
                />
            ) : (
                <X
                    aria-label="Wrong"
                    className="mt-0.5 size-5 shrink-0 text-destructive dark:text-red-400"
                />
            )}
            <div className="min-w-0 flex-1">
                <p className="font-medium whitespace-pre-line">
                    {number}. {item.question}
                </p>
                <p className="mt-1 text-sm text-muted-foreground">
                    {item.chosen === null
                        ? 'You did not answer.'
                        : `Your answer: ${item.chosen}`}
                </p>
                {!item.isCorrect && item.correct !== null && (
                    <p className="mt-1 text-sm">
                        Correct answer: {item.correct}
                    </p>
                )}
            </div>
        </li>
    );
}
