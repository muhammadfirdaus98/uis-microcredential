import { ChevronDown } from 'lucide-react';
import { RichText } from '@/components/rich-text';
import type { Lesson, Topic, TopicDetails } from '@/types';

function lessonsOf(topic: Topic): Lesson[] {
    return topic.groups.flatMap((group) => group.lessons);
}

export function countLessons(topics: Topic[]): number {
    return topics.flatMap(lessonsOf).length;
}

/** For example "1 video · 2 notes · 1 quiz". */
function describe(topic: Topic): string {
    const lessons = lessonsOf(topic);
    const count = (...types: Lesson['type'][]) =>
        lessons.filter(({ type }) => types.includes(type)).length;
    const videos = count('video');
    const notes = count('pdf', 'reading');
    const quizzes = count('quiz');

    return [
        videos > 0 && `${videos} ${videos === 1 ? 'video' : 'videos'}`,
        notes > 0 && `${notes} ${notes === 1 ? 'note' : 'notes'}`,
        quizzes > 0 && `${quizzes} ${quizzes === 1 ? 'quiz' : 'quizzes'}`,
    ]
        .filter(Boolean)
        .join(' · ');
}

/**
 * The topics of a course. A topic with an introduction opens to show it.
 */
export function CourseOutline({ topics }: { topics: TopicDetails[] }) {
    const firstWithIntro = topics.find(({ intro }) => intro)?.id;

    return (
        <ol className="divide-y overflow-hidden rounded-xl border bg-card">
            {topics.map((topic) => (
                <li key={topic.id}>
                    {topic.intro ? (
                        <details
                            className="group"
                            open={topic.id === firstWithIntro}
                        >
                            <summary className="flex cursor-pointer list-none items-center gap-4 p-5 outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset [&::-webkit-details-marker]:hidden">
                                <TopicTitle topic={topic} />
                                <ChevronDown
                                    aria-hidden
                                    className="size-5 shrink-0 text-primary transition-transform group-open:rotate-180 motion-reduce:transition-none"
                                />
                            </summary>
                            <RichText
                                html={topic.intro}
                                className="px-5 pt-1 pb-6"
                            />
                        </details>
                    ) : (
                        <div className="flex items-center gap-4 p-5">
                            <TopicTitle topic={topic} />
                        </div>
                    )}
                </li>
            ))}
        </ol>
    );
}

function TopicTitle({ topic }: { topic: TopicDetails }) {
    return (
        <>
            {topic.imageUrl && (
                <img
                    src={topic.imageUrl}
                    alt=""
                    loading="lazy"
                    className="aspect-video w-24 shrink-0 rounded-md bg-muted object-cover sm:w-36"
                />
            )}
            <div className="min-w-0 flex-1">
                <h3 className="leading-snug font-semibold">{topic.title}</h3>
                <p className="mt-1 text-sm text-muted-foreground">
                    {describe(topic)}
                </p>
            </div>
        </>
    );
}
