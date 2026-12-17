import { Link } from '@inertiajs/react';
import { Check, ChevronLeft, Menu } from 'lucide-react';
import { useState } from 'react';
import { LessonIcon } from '@/components/lesson-icon';
import { ProgressBar } from '@/components/progress-bar';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { show, topic as topicPage } from '@/routes/learn';
import type { Topic } from '@/types';

export type LearnProps = {
    course: { title: string; slug: string };
    accessUntil: string | null;
    progress: number;
    topics: Topic[];
};

/**
 * The frame around a topic or a lesson: the course outline and the progress.
 */
export default function LearnLayout({
    course,
    accessUntil,
    progress,
    topics,
    currentTopicId,
    currentLessonId,
    children,
}: LearnProps & {
    currentTopicId?: number;
    currentLessonId?: number;
    children: React.ReactNode;
}) {
    const [isMenuOpen, setIsMenuOpen] = useState(false);

    const linkClasses = (isCurrent: boolean) =>
        cn(
            'flex items-start gap-3 rounded-md px-2 py-2 text-sm transition-colors hover:bg-accent hover:text-accent-foreground',
            isCurrent && 'bg-accent font-medium text-accent-foreground',
        );

    const outline = (
        <>
            <nav aria-label="Course contents" className="space-y-6 p-4">
                {topics.map((topic) => (
                    <div key={topic.id}>
                        <Link
                            href={topicPage({
                                course: course.slug,
                                section: topic.id,
                            })}
                            onClick={() => setIsMenuOpen(false)}
                            aria-current={
                                topic.id === currentTopicId ? 'page' : undefined
                            }
                            className={cn(
                                linkClasses(topic.id === currentTopicId),
                                'font-medium',
                            )}
                        >
                            {topic.title}
                        </Link>
                        {topic.groups.map((group, index) => (
                            <div key={index}>
                                {group.title && (
                                    <p className="px-2 pt-3 pb-1 text-xs font-medium text-muted-foreground">
                                        {group.title}
                                    </p>
                                )}
                                <ul className="space-y-0.5">
                                    {group.lessons.map((lesson) => (
                                        <li key={lesson.id}>
                                            <Link
                                                href={show({
                                                    course: course.slug,
                                                    activity: lesson.id,
                                                })}
                                                onClick={() =>
                                                    setIsMenuOpen(false)
                                                }
                                                aria-current={
                                                    lesson.id ===
                                                    currentLessonId
                                                        ? 'page'
                                                        : undefined
                                                }
                                                className={cn(
                                                    'text-muted-foreground',
                                                    linkClasses(
                                                        lesson.id ===
                                                            currentLessonId,
                                                    ),
                                                )}
                                            >
                                                <LessonIcon
                                                    type={lesson.type}
                                                    className="mt-0.5 size-4 shrink-0"
                                                />
                                                <span className="flex-1">
                                                    {lesson.title}
                                                </span>
                                                {lesson.completed && (
                                                    <Check
                                                        aria-label="Done"
                                                        className="mt-0.5 size-4 shrink-0 text-green-600 dark:text-green-500"
                                                    />
                                                )}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>
                ))}
            </nav>
            {accessUntil && (
                <p className="border-t p-4 text-sm text-muted-foreground">
                    Your access ends on {formatDate(accessUntil)}.
                </p>
            )}
        </>
    );

    return (
        <div className="flex min-h-screen flex-col">
            <header className="sticky top-0 z-10 border-b bg-background">
                <div className="flex h-16 items-center gap-3 px-4">
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href={dashboard()}
                            aria-label="Back to my courses"
                        >
                            <ChevronLeft />
                        </Link>
                    </Button>
                    <p className="min-w-0 flex-1 truncate font-medium">
                        {course.title}
                    </p>
                    <div className="hidden w-48 sm:block">
                        <ProgressBar value={progress} />
                    </div>
                    <Sheet open={isMenuOpen} onOpenChange={setIsMenuOpen}>
                        <SheetTrigger asChild>
                            <Button variant="outline" className="lg:hidden">
                                <Menu />
                                Contents
                            </Button>
                        </SheetTrigger>
                        <SheetContent className="gap-0 overflow-y-auto">
                            <SheetHeader>
                                <SheetTitle>Contents</SheetTitle>
                                <SheetDescription>
                                    {progress}% done
                                </SheetDescription>
                            </SheetHeader>
                            {outline}
                        </SheetContent>
                    </Sheet>
                </div>
            </header>

            <div className="flex flex-1">
                <aside className="sticky top-16 hidden h-[calc(100vh-4rem)] w-80 shrink-0 overflow-y-auto border-r lg:block">
                    {outline}
                </aside>
                <main className="min-w-0 flex-1 px-4 py-8 sm:px-8">
                    <article className="mx-auto max-w-4xl">{children}</article>
                </main>
            </div>
        </div>
    );
}
