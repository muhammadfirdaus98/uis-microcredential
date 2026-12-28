import { Head, Link, usePage } from '@inertiajs/react';
import { Check, ChevronLeft } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { CourseCover } from '@/components/course-cover';
import { CourseOutline, countLessons } from '@/components/course-outline';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';
import { formatDate, formatFee, formatWeeks } from '@/lib/format';
import { enrol, index as courses, payment, show } from '@/routes/courses';
import { index as certificates } from '@/routes/certificates';
import { index as learn } from '@/routes/learn';
import type { CourseDetails, EnrolmentSummary } from '@/types';

type Props = {
    course: CourseDetails;
    enrolment: EnrolmentSummary | null;
};

export default function CourseShow({ course, enrolment }: Props) {
    const { auth } = usePage().props;
    const hasAbout = course.outcomes.length > 0 || !!course.description;

    return (
        <>
            <Head title={course.title} />

            {/* Students have the breadcrumbs for this. */}
            {!auth.user && (
                <Link
                    href={courses()}
                    className="mb-6 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ChevronLeft className="size-4" />
                    All courses
                </Link>
            )}

            <CourseHero course={course} enrolment={enrolment} />
            <CourseFacts course={course} />

            <nav
                aria-label="On this page"
                className="mt-8 flex flex-wrap gap-x-8 border-b font-medium"
            >
                {hasAbout && <SectionLink id="about">About</SectionLink>}
                <SectionLink id="content">Course content</SectionLink>
                {course.lecturers.length > 0 && (
                    <SectionLink id="lecturers">
                        {lecturersTitle(course)}
                    </SectionLink>
                )}
            </nav>

            <div className="mt-10 grid gap-10 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-12">
                <div className="min-w-0 space-y-12">
                    {hasAbout && (
                        <div id="about" className="scroll-mt-6 space-y-10">
                            {course.outcomes.length > 0 && (
                                <section>
                                    <SectionTitle>
                                        What you will learn
                                    </SectionTitle>
                                    <ul className="mt-5 grid gap-x-10 gap-y-4 sm:grid-cols-2">
                                        {course.outcomes.map((outcome) => (
                                            <li
                                                key={outcome.id}
                                                className="flex gap-3"
                                            >
                                                <Check
                                                    aria-hidden
                                                    className="mt-1 size-4 shrink-0 text-primary"
                                                />
                                                {outcome.description}
                                            </li>
                                        ))}
                                    </ul>
                                </section>
                            )}
                            {course.description && (
                                <section>
                                    <SectionTitle>
                                        About this course
                                    </SectionTitle>
                                    <p className="mt-4 max-w-prose leading-7 whitespace-pre-line">
                                        {course.description}
                                    </p>
                                </section>
                            )}
                        </div>
                    )}

                    <section id="content" className="scroll-mt-6">
                        <SectionTitle>Course content</SectionTitle>
                        <p className="mt-1 mb-5 text-muted-foreground">
                            {summarise(course)}
                        </p>
                        <CourseOutline topics={course.topics} />
                    </section>
                </div>

                <aside
                    id="lecturers"
                    className="scroll-mt-6 divide-y self-start rounded-xl border bg-card px-6"
                >
                    {course.lecturers.length > 0 && (
                        <Lecturers course={course} />
                    )}
                    <section className="py-6">
                        <h2 className="text-lg font-semibold">Offered by</h2>
                        <div className="mt-4 flex items-center gap-4">
                            <AppLogoIcon className="h-12 w-auto" />
                            <div>
                                <p className="leading-snug font-medium">
                                    Universiti Islam Selangor
                                </p>
                                <a
                                    href="https://www.uis.edu.my"
                                    target="_blank"
                                    rel="noreferrer"
                                    className="text-sm text-primary underline-offset-4 hover:underline"
                                >
                                    About the university
                                </a>
                            </div>
                        </div>
                    </section>
                </aside>
            </div>
        </>
    );
}

CourseShow.layout = ({ course }: Props) => ({
    breadcrumbs: [
        { title: 'Browse courses', href: courses() },
        { title: course.title, href: show(course.slug) },
    ],
});

function plural(count: number, one: string): string {
    return `${count} ${one}${count === 1 ? '' : 's'}`;
}

function summarise(course: CourseDetails): string {
    return `${plural(course.topics.length, 'topic')} with ${plural(countLessons(course.topics), 'lesson')}`;
}

function lecturersTitle(course: CourseDetails): string {
    return course.lecturers.length === 1 ? 'Lecturer' : 'Lecturers';
}

function CourseHero({ course, enrolment }: Props) {
    return (
        <section className="rounded-2xl bg-brand-subtle px-5 pt-7 pb-20 sm:px-10 sm:pt-10 sm:pb-24">
            <div className="grid items-center gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] lg:gap-14">
                <div className="min-w-0">
                    <div className="flex items-center gap-3">
                        <AppLogoIcon className="h-10 w-auto" />
                        <p className="text-sm leading-snug">
                            <span className="font-medium">
                                Universiti Islam Selangor
                            </span>
                            <br />
                            <span className="text-muted-foreground">
                                {course.code}
                            </span>
                        </p>
                    </div>
                    <h1 className="mt-6 text-3xl leading-tight font-semibold tracking-tight text-balance sm:text-4xl">
                        {course.title}
                    </h1>
                    {course.description && (
                        <p className="mt-4 line-clamp-2 max-w-prose text-pretty">
                            {course.description}
                        </p>
                    )}
                    {course.lecturers.length > 0 && (
                        <TaughtBy lecturers={course.lecturers} />
                    )}
                    <p className="mt-7 text-2xl font-semibold">
                        {formatFee(course.fee)}
                    </p>
                    <div className="mt-3 max-w-xs">
                        <EnrolBox course={course} enrolment={enrolment} />
                    </div>
                </div>
                <CourseCover
                    url={course.coverUrl}
                    className="rounded-xl max-lg:order-first lg:aspect-7/5"
                />
            </div>
        </section>
    );
}

function TaughtBy({ lecturers }: { lecturers: CourseDetails['lecturers'] }) {
    const getInitials = useInitials();
    const [first, second] = lecturers;
    const others = lecturers.length - 1;

    return (
        <div className="mt-5 flex items-center gap-3">
            <div aria-hidden className="flex shrink-0 -space-x-2">
                {lecturers.slice(0, 3).map(({ name }, index) => (
                    <Avatar
                        key={index}
                        className="size-9 border-2 border-brand-subtle"
                    >
                        <AvatarFallback className="bg-primary text-xs text-primary-foreground">
                            {getInitials(name)}
                        </AvatarFallback>
                    </Avatar>
                ))}
            </div>
            <p className="min-w-0 text-sm">
                Taught by{' '}
                <a
                    href="#lecturers"
                    className="font-medium underline underline-offset-4"
                >
                    {first.name}
                    {others === 1 && ` and ${second.name}`}
                    {others > 1 && ` and ${others} others`}
                </a>
            </p>
        </div>
    );
}

function SectionTitle({ children }: { children: React.ReactNode }) {
    return <h2 className="text-xl font-semibold tracking-tight">{children}</h2>;
}

function SectionLink({
    id,
    children,
}: {
    id: string;
    children: React.ReactNode;
}) {
    return (
        <a
            href={`#${id}`}
            className="-mb-px border-b-2 border-transparent py-3 outline-none hover:border-primary hover:text-primary focus-visible:border-primary"
        >
            {children}
        </a>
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

function Lecturers({ course }: { course: CourseDetails }) {
    const getInitials = useInitials();

    return (
        <section className="py-6">
            <h2 className="text-lg font-semibold">{lecturersTitle(course)}</h2>
            <ul className="mt-4 space-y-4">
                {course.lecturers.map((lecturer, index) => (
                    <li key={index} className="flex items-center gap-3">
                        <Avatar className="size-11">
                            <AvatarFallback className="bg-accent text-accent-foreground">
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

/**
 * The most important facts, in a card over the edge of the coloured block.
 */
function CourseFacts({ course }: { course: CourseDetails }) {
    const facts = [
        {
            title: plural(course.topics.length, 'topic'),
            text: `${plural(countLessons(course.topics), 'lesson')} in total`,
        },
        {
            title: course.learningHours
                ? plural(course.learningHours, 'learning hour')
                : 'Flexible',
            text: 'Learn at your own pace',
        },
        {
            title: course.durationWeeks
                ? `${formatWeeks(course.durationWeeks)} of access`
                : 'No time limit',
            text: course.durationWeeks
                ? course.isFree
                    ? 'From the day you enrol'
                    : 'After your payment is approved'
                : 'Access does not expire',
        },
        { title: 'Certificate', text: 'When you pass the final exam' },
    ];

    return (
        <ul className="relative mx-3 -mt-12 grid gap-x-6 gap-y-5 rounded-xl border bg-card p-6 shadow-md sm:mx-8 sm:-mt-14 sm:grid-cols-2 lg:grid-cols-4 lg:gap-0 lg:divide-x lg:px-0">
            {facts.map(({ title, text }) => (
                <li key={title} className="lg:px-7">
                    <p className="text-lg font-semibold">{title}</p>
                    <p className="text-sm text-muted-foreground">{text}</p>
                </li>
            ))}
        </ul>
    );
}
