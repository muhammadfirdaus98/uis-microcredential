import { Head, Link, router } from '@inertiajs/react';
import { Clock, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { formatCountdown, useCountdown } from '@/hooks/use-countdown';
import { useSaveAnswers } from '@/hooks/use-save-answers';
import type { Answers } from '@/hooks/use-save-answers';
import { cn } from '@/lib/utils';
import { show as showLesson } from '@/routes/learn';
import { submit, update } from '@/routes/learn/attempts';
import type { QuizQuestion } from '@/types';

type Props = {
    course: { title: string; slug: string };
    lesson: { id: number; title: string };
    attempt: { id: number; secondsLeft: number | null };
    questions: QuizQuestion[];
};

export default function LearnAttempt({
    course,
    lesson,
    attempt,
    questions,
}: Props) {
    const params = {
        course: course.slug,
        activity: lesson.id,
        attempt: attempt.id,
    };

    const [answers, setAnswers] = useState<Answers>(() =>
        Object.fromEntries(
            questions
                .filter((question) => question.chosenId !== null)
                .map((question) => [question.id, question.chosenId as number]),
        ),
    );
    const [isConfirming, setIsConfirming] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const { save, hasFailed } = useSaveAnswers(update.url(params));

    const unanswered = questions.length - Object.keys(answers).length;

    const choose = (questionId: number, optionId: number) => {
        const next = { ...answers, [questionId]: optionId };
        setAnswers(next);
        void save(next);
    };

    const finish = () => {
        router.post(
            submit.url(params),
            { answers },
            {
                onStart: () => setIsSubmitting(true),
                onFinish: () => setIsSubmitting(false),
            },
        );
    };

    const secondsLeft = useCountdown(
        `quiz-attempt-${attempt.id}`,
        attempt.secondsLeft,
        finish,
    );
    const isTimeUp = secondsLeft === 0;

    return (
        <div className="min-h-screen">
            <Head title={lesson.title} />

            <header className="sticky top-0 z-10 border-b bg-background">
                <div className="mx-auto flex h-16 max-w-3xl items-center gap-4 px-4">
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href={showLesson({
                                course: course.slug,
                                activity: lesson.id,
                            })}
                            aria-label="Leave, and continue later"
                        >
                            <X />
                        </Link>
                    </Button>
                    <div className="min-w-0 flex-1">
                        <p className="truncate font-medium">{lesson.title}</p>
                        <p className="text-xs text-muted-foreground">
                            {questions.length - unanswered} of{' '}
                            {questions.length} answered
                        </p>
                    </div>
                    {secondsLeft !== null && (
                        <p
                            role="timer"
                            aria-label="Time left"
                            className={cn(
                                'flex items-center gap-2 rounded-md border px-3 py-1.5 font-medium tabular-nums',
                                secondsLeft <= 60 &&
                                    'border-destructive text-destructive dark:text-red-400',
                            )}
                        >
                            <Clock className="size-4" />
                            {formatCountdown(secondsLeft)}
                        </p>
                    )}
                </div>
                {hasFailed && (
                    <p
                        role="alert"
                        className="border-t bg-muted px-4 py-2 text-center text-sm"
                    >
                        Your last answer is not saved yet. Check your internet
                        connection, and keep this page open.
                    </p>
                )}
            </header>

            <main className="mx-auto max-w-3xl space-y-6 px-4 py-8">
                <h1 className="sr-only">{lesson.title}</h1>

                {questions.map((question, index) => (
                    <Question
                        key={question.id}
                        number={index + 1}
                        question={question}
                        chosenId={answers[question.id] ?? null}
                        disabled={isTimeUp || isSubmitting}
                        onChoose={(optionId) => choose(question.id, optionId)}
                    />
                ))}

                <div className="flex justify-end border-t pt-6">
                    <Button
                        size="lg"
                        disabled={isSubmitting}
                        onClick={() =>
                            isTimeUp ? finish() : setIsConfirming(true)
                        }
                    >
                        {isSubmitting && <Spinner />}
                        Finish and see result
                    </Button>
                </div>
            </main>

            <Dialog open={isConfirming} onOpenChange={setIsConfirming}>
                <DialogContent>
                    <DialogTitle>Finish this attempt?</DialogTitle>
                    <DialogDescription>
                        {unanswered > 0 && (
                            <strong className="font-medium text-foreground">
                                {unanswered === 1
                                    ? 'One question has no answer. '
                                    : `${unanswered} questions have no answer. `}
                            </strong>
                        )}
                        You cannot change your answers after this.
                    </DialogDescription>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary">Go back</Button>
                        </DialogClose>
                        <Button disabled={isSubmitting} onClick={finish}>
                            {isSubmitting && <Spinner />}
                            Finish
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

function Question({
    number,
    question,
    chosenId,
    disabled,
    onChoose,
}: {
    number: number;
    question: QuizQuestion;
    chosenId: number | null;
    disabled: boolean;
    onChoose: (optionId: number) => void;
}) {
    return (
        <fieldset disabled={disabled} className="rounded-xl border p-5">
            <legend className="sr-only">Question {number}</legend>
            <div className="flex items-start justify-between gap-4">
                <p className="font-medium whitespace-pre-line">
                    {number}. {question.question}
                </p>
                <p className="shrink-0 text-sm text-muted-foreground">
                    {question.marks} {question.marks === 1 ? 'mark' : 'marks'}
                </p>
            </div>
            <div className="mt-4 space-y-2">
                {question.options.map((option) => (
                    <label
                        key={option.id}
                        className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors hover:bg-accent has-checked:border-primary has-checked:bg-accent has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50"
                    >
                        <input
                            type="radio"
                            name={`question-${question.id}`}
                            value={option.id}
                            checked={chosenId === option.id}
                            onChange={() => onChoose(option.id)}
                            className="mt-1 size-4 shrink-0 accent-primary outline-none"
                        />
                        <span>{option.text}</span>
                    </label>
                ))}
            </div>
        </fieldset>
    );
}
