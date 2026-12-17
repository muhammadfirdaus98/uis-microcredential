import { Head, Link } from '@inertiajs/react';
import { Check, ChevronRight } from 'lucide-react';
import { LessonIcon, lessonLabels } from '@/components/lesson-icon';
import { RichText } from '@/components/rich-text';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import LearnLayout from '@/layouts/learn-layout';
import type { LearnProps } from '@/layouts/learn-layout';
import { cn } from '@/lib/utils';
import { show } from '@/routes/learn';
import type { Lesson, Topic } from '@/types';

type TopicLesson = Lesson & {
    description: string | null;
    isRequired: boolean;
};

type Props = LearnProps & {
    topic: Topic<TopicLesson> & {
        intro: string | null;
        badge: { imageUrl: string; isEarned: boolean } | null;
    };
    startUrl: string;
    isStarted: boolean;
};

export default function LearnTopic({
    topic,
    startUrl,
    isStarted,
    ...learn
}: Props) {
    return (
        <LearnLayout {...learn} currentTopicId={topic.id}>
            <Head title={`${topic.title} - ${learn.course.title}`} />

            <h1 className="text-2xl font-semibold tracking-tight text-balance">
                {topic.title}
            </h1>
            {topic.intro && <RichText html={topic.intro} className="mt-4" />}

            <Button className="mt-6" asChild>
                <Link href={startUrl}>
                    {isStarted ? 'Continue topic' : 'Start topic'}
                    <ChevronRight />
                </Link>
            </Button>

            {topic.badge && (
                <div className="mt-8 flex items-center gap-4 rounded-xl border p-4">
                    <img
                        src={topic.badge.imageUrl}
                        alt=""
                        className={cn(
                            'h-20 rounded-lg bg-white p-1',
                            !topic.badge.isEarned && 'opacity-50 grayscale',
                        )}
                    />
                    <p className="text-sm">
                        {topic.badge.isEarned
                            ? 'You earned the badge for this topic.'
                            : 'Finish this topic to earn this badge.'}
                    </p>
                </div>
            )}

            <div className="mt-10 space-y-10">
                {topic.groups.map((group, index) => (
                    <section key={index}>
                        {group.title && (
                            <h2 className="mb-4 text-lg font-semibold">
                                {group.title}
                            </h2>
                        )}
                        <ul className="divide-y rounded-xl border">
                            {group.lessons.map((lesson) => (
                                <LessonItem
                                    key={lesson.id}
                                    slug={learn.course.slug}
                                    lesson={lesson}
                                />
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </LearnLayout>
    );
}

function LessonItem({ slug, lesson }: { slug: string; lesson: TopicLesson }) {
    return (
        <li className="flex gap-4 p-5">
            <LessonIcon
                type={lesson.type}
                className="mt-0.5 size-5 shrink-0 text-muted-foreground"
            />
            <div className="min-w-0 flex-1">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <h3 className="font-medium">
                            <Link
                                href={show({
                                    course: slug,
                                    activity: lesson.id,
                                })}
                                className="underline-offset-4 hover:underline"
                            >
                                {lesson.title}
                            </Link>
                        </h3>
                        <p className="text-sm text-muted-foreground">
                            {lessonLabels[lesson.type]}
                            {!lesson.isRequired && ' · Optional'}
                        </p>
                    </div>
                    {lesson.completed && (
                        <Badge variant="secondary">
                            <Check />
                            Done
                        </Badge>
                    )}
                </div>
                {lesson.description && (
                    <RichText
                        html={lesson.description}
                        className="mt-3 text-sm leading-6"
                    />
                )}
            </div>
        </li>
    );
}
