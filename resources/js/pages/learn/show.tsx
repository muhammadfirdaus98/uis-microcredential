import { Form, Head, Link } from '@inertiajs/react';
import { Check, ChevronLeft, ChevronRight, ExternalLink } from 'lucide-react';
import { lessonLabels } from '@/components/lesson-icon';
import { QuizIntro } from '@/components/quiz-intro';
import { RichText } from '@/components/rich-text';
import { Button } from '@/components/ui/button';
import LearnLayout from '@/layouts/learn-layout';
import type { LearnProps } from '@/layouts/learn-layout';
import { dashboard } from '@/routes';
import { complete, file } from '@/routes/learn';
import type { Lesson, QuizSummary } from '@/types';

type OpenLesson = Lesson & {
    description: string | null;
    isRequired: boolean;
    body: string | null;
    youtubeId: string | null;
    hasVideoFile: boolean;
};

type Props = LearnProps & {
    lesson: OpenLesson;
    quiz: QuizSummary | null;
    previousUrl: string | null;
    nextUrl: string | null;
};

export default function LearnShow({
    lesson,
    quiz,
    previousUrl,
    nextUrl,
    ...learn
}: Props) {
    const { slug, title } = learn.course;

    return (
        <LearnLayout {...learn} currentLessonId={lesson.id}>
            <Head title={`${lesson.title} - ${title}`} />

            <p className="text-sm text-muted-foreground">
                {lessonLabels[lesson.type]}
                {!lesson.isRequired && ' · Optional'}
            </p>
            <h1 className="mt-1 text-2xl font-semibold tracking-tight text-balance">
                {lesson.title}
            </h1>
            {lesson.description && (
                <RichText html={lesson.description} className="mt-4" />
            )}

            <div className="mt-6">
                <LessonContent slug={slug} lesson={lesson} quiz={quiz} />
            </div>

            <footer className="mt-10 flex flex-wrap items-center justify-between gap-3 border-t pt-6">
                {previousUrl ? (
                    <Button variant="ghost" asChild>
                        <Link href={previousUrl}>
                            <ChevronLeft />
                            Previous
                        </Link>
                    </Button>
                ) : (
                    <span />
                )}
                <NextStep slug={slug} lesson={lesson} nextUrl={nextUrl} />
            </footer>
        </LearnLayout>
    );
}

function LessonContent({
    slug,
    lesson,
    quiz,
}: {
    slug: string;
    lesson: OpenLesson;
    quiz: QuizSummary | null;
}) {
    switch (lesson.type) {
        case 'reading':
            return <RichText html={lesson.body ?? ''} />;

        case 'video':
            if (lesson.hasVideoFile) {
                return (
                    <video
                        key={lesson.id}
                        src={file.url({ course: slug, activity: lesson.id })}
                        title={lesson.title}
                        controls
                        controlsList="nodownload"
                        playsInline
                        preload="metadata"
                        className="aspect-video w-full rounded-xl border bg-black"
                    />
                );
            }

            if (!lesson.youtubeId) {
                return <Notice>This video is not available right now.</Notice>;
            }

            return (
                <iframe
                    key={lesson.id}
                    src={`https://www.youtube-nocookie.com/embed/${lesson.youtubeId}?rel=0`}
                    title={lesson.title}
                    allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                    // YouTube refuses to play without knowing which site shows the video.
                    referrerPolicy="strict-origin-when-cross-origin"
                    className="aspect-video w-full rounded-xl border bg-muted"
                />
            );

        case 'pdf': {
            const url = file.url({ course: slug, activity: lesson.id });

            return (
                <div className="space-y-4">
                    {/* Phones cannot show a PDF inside a page, so they only get the button. */}
                    <iframe
                        key={lesson.id}
                        src={url}
                        title={lesson.title}
                        className="hidden h-[75vh] w-full rounded-xl border bg-muted md:block"
                    />
                    <Button variant="outline" asChild>
                        <a href={url} target="_blank" rel="noopener noreferrer">
                            <ExternalLink />
                            Open PDF in a new tab
                        </a>
                    </Button>
                </div>
            );
        }

        case 'quiz':
            return quiz ? (
                <QuizIntro slug={slug} lessonId={lesson.id} quiz={quiz} />
            ) : (
                <Notice>This quiz is not available right now.</Notice>
            );
    }
}

function Notice({ children }: { children: React.ReactNode }) {
    return (
        <p className="rounded-xl border border-dashed p-10 text-center text-muted-foreground">
            {children}
        </p>
    );
}

/**
 * Finish this lesson, or just move on when it is already done.
 */
function NextStep({
    slug,
    lesson,
    nextUrl,
}: {
    slug: string;
    lesson: OpenLesson;
    nextUrl: string | null;
}) {
    if (!lesson.completed && lesson.type !== 'quiz') {
        return (
            <Form {...complete.form({ course: slug, activity: lesson.id })}>
                {({ processing }) => (
                    <Button disabled={processing}>
                        <Check />
                        {nextUrl ? 'Mark as done and continue' : 'Mark as done'}
                    </Button>
                )}
            </Form>
        );
    }

    if (nextUrl) {
        return (
            // Before a quiz is passed, its own start button is the main one.
            <Button variant={lesson.completed ? 'default' : 'outline'} asChild>
                <Link href={nextUrl}>
                    Next
                    <ChevronRight />
                </Link>
            </Button>
        );
    }

    return (
        <Button variant="outline" asChild>
            <Link href={dashboard()}>Back to my courses</Link>
        </Button>
    );
}
