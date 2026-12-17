import { Head, Link, usePage } from '@inertiajs/react';
import { Check, ChevronLeft, Clock, Hourglass, ScrollText } from 'lucide-react';
import { LessonIcon, lessonLabels } from '@/components/lesson-icon';
import { CourseCover } from '@/components/course-cover';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';
import { formatDate, formatFee, formatWeeks } from '@/lib/format';
import { home } from '@/routes';
import { enrol, payment } from '@/routes/courses';
import { index as certificates } from '@/routes/certificates';
import { index as learn } from '@/routes/learn';
import type { CourseDetails, EnrolmentSummary, Topic } from '@/types';

type Props = {
    course: CourseDetails;
    enrolment: EnrolmentSummary | null;
};

export default function CourseShow({ course, enrolment }: Props) {
    return (
        <>
            <Head title={course.title} />

            <Link
                href={home()}
                className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
            >
                <ChevronLeft className="size-4" />
                All courses
            </Link>

            <div className="mt-6 grid gap-10 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div className="space-y-3 lg:col-start-1 lg:row-start-1">
                    <p className="text-sm text-muted-foreground">
                        {course.code}
                    </p>
                    <h1 className="text-3xl font-semibold tracking-tight text-balance">
                        {course.title}
                    </h1>
                    {course.description && (
                        <p className="max-w-prose leading-7 whitespace-pre-line">
                            {course.description}
                        </p>
                    )}
                </div>

                <aside className="lg:col-start-2 lg:row-span-2 lg:row-start-1">
                    <div className="overflow-hidden rounded-xl border bg-card lg:sticky lg:top-6">
                        <CourseCover url={course.coverUrl} />
                        <div className="space-y-5 p-5">
                            <p className="text-2xl font-semibold">
                                {formatFee(course.fee)}
                            </p>
                            <EnrolBox course={course} enrolment={enrolment} />
                            <CourseFacts course={course} />
                        </div>
                    </div>
                </aside>

                <div className="space-y-10 lg:col-start-1 lg:row-start-2">
                    {course.outcomes.length > 0 && (
                        <section>
                            <h2 className="text-lg font-semibold">
                                What you will learn
                            </h2>
                            <ul className="mt-4 space-y-3">
                                {course.outcomes.map((outcome) => (
                                    <li
                                        key={outcome.id}
                                        className="flex max-w-prose gap-3"
                                    >
                                        <Check className="mt-1 size-4 shrink-0" />
                                        {outcome.description}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}

                    {course.lecturers.length > 0 && (
                        <Lecturers lecturers={course.lecturers} />
                    )}

                    <section>
                        <h2 className="text-lg font-semibold">
                            Course content
                        </h2>
                        <Outline topics={course.topics} />
                    </section>
                </div>
            </div>
        </>
    );
}

function EnrolBox({ course, enrolment }: Props) {
    const { auth } = usePage().props;

    if (enrolment?.hasAccess) {
        return (
            <div className="space-y-2">
                <Button className="w-full" size="lg" asChild>
                    <Link href={learn(course.slug)}>Continue learning</Link>
                </Button>
                {enrolment.accessUntil && (
                    <p className="text-sm text-muted-foreground">
                        Your access ends on {formatDate(enrolment.accessUntil)}.
                    </p>
                )}
            </div>
        );
    }

    if (enrolment?.status === 'completed') {
        return (
            <div className="space-y-2">
                <Button className="w-full" size="lg" asChild>
                    <Link href={certificates()}>See your certificate</Link>
                </Button>
                <p className="text-sm text-muted-foreground">
                    You have completed this course.
                </p>
            </div>
        );
    }

    if (
        enrolment?.status === 'pending_payment' ||
        enrolment?.status === 'payment_review'
    ) {
        const isInReview = enrolment.status === 'payment_review';

        return (
            <div className="space-y-2">
                <Button
                    className="w-full"
                    size="lg"
                    variant={isInReview ? 'outline' : 'default'}
                    asChild
                >
                    <Link href={payment(course.slug)}>
                        {isInReview ? 'See payment' : 'Pay now'}
                    </Link>
                </Button>
                <p className="text-sm text-muted-foreground">
                    {isInReview
                        ? 'We are checking your payment.'
                        : 'The course opens after your payment is approved.'}
                </p>
            </div>
        );
    }

    if (!course.acceptsEnrolments) {
        return <EnrolmentClosed>Enrolment is closed for now.</EnrolmentClosed>;
    }

    if (!course.canBeJoined) {
        return (
            <EnrolmentClosed>
                Enrolment for paid courses opens soon.
            </EnrolmentClosed>
        );
    }

    return (
        <div className="space-y-2">
            <Button className="w-full" size="lg" asChild>
                <Link href={enrol(course.slug)}>
                    {enrolment?.status === 'expired' ||
                    enrolment?.status === 'active'
                        ? 'Enrol again'
                        : 'Enrol'}
                </Link>
            </Button>
            {!auth.user && (
                <p className="text-sm text-muted-foreground">
                    You log in or create an account first.
                </p>
            )}
        </div>
    );
}

function EnrolmentClosed({ children }: { children: React.ReactNode }) {
    return (
        <div className="space-y-2">
            <Button className="w-full" size="lg" disabled>
                Enrol
            </Button>
            <p className="text-sm text-muted-foreground">{children}</p>
        </div>
    );
}

function Lecturers({ lecturers }: { lecturers: CourseDetails['lecturers'] }) {
    const getInitials = useInitials();

    return (
        <section>
            <h2 className="text-lg font-semibold">
                {lecturers.length === 1 ? 'Your lecturer' : 'Your lecturers'}
            </h2>
            <ul className="mt-4 grid gap-4 sm:grid-cols-2">
                {lecturers.map((lecturer, index) => (
                    <li key={index} className="flex items-center gap-3">
                        <Avatar className="size-11">
                            <AvatarFallback className="bg-muted text-foreground">
                                {getInitials(lecturer.name)}
                            </AvatarFallback>
                        </Avatar>
                        <div className="min-w-0">
                            <p className="leading-snug font-medium">
                                {lecturer.name}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {lecturer.isCoordinator
                                    ? 'Course coordinator'
                                    : 'Lecturer'}
                            </p>
                        </div>
                    </li>
                ))}
            </ul>
        </section>
    );
}

function CourseFacts({ course }: { course: CourseDetails }) {
    return (
        <ul className="space-y-3 border-t pt-5 text-sm">
            {course.learningHours && (
                <li className="flex gap-3">
                    <Clock className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                    {course.learningHours} learning hours, at your own pace
                </li>
            )}
            <li className="flex gap-3">
                <Hourglass className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                {course.durationWeeks
                    ? `${formatWeeks(course.durationWeeks)} of access`
                    : 'Access does not expire'}
            </li>
            <li className="flex gap-3">
                <ScrollText className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                Certificate when you pass the final exam
            </li>
        </ul>
    );
}

function Outline({ topics }: { topics: Topic[] }) {
    return (
        <ol className="mt-4 divide-y rounded-xl border">
            {topics.map((topic) => (
                <li key={topic.id} className="p-5">
                    <h3 className="font-medium">{topic.title}</h3>
                    {topic.groups.map((group, index) => (
                        <div key={index} className="mt-3">
                            {group.title && (
                                <h4 className="text-sm font-medium">
                                    {group.title}
                                </h4>
                            )}
                            <ul className="mt-2 space-y-2">
                                {group.lessons.map((lesson) => (
                                    <li
                                        key={lesson.id}
                                        className="flex items-start gap-3 text-sm text-muted-foreground"
                                    >
                                        <LessonIcon
                                            type={lesson.type}
                                            className="mt-0.5 size-4 shrink-0"
                                        />
                                        <span className="flex-1">
                                            {lesson.title}
                                        </span>
                                        <span aria-hidden>
                                            {lessonLabels[lesson.type]}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </li>
            ))}
        </ol>
    );
}
