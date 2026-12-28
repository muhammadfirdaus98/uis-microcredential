import { Head, Link } from '@inertiajs/react';
import { Check, Hourglass } from 'lucide-react';
import { CourseCover } from '@/components/course-cover';
import Heading from '@/components/heading';
import { ProgressBar } from '@/components/progress-bar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate, formatDaysLeft } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as certificates } from '@/routes/certificates';
import { index as courses, payment, show } from '@/routes/courses';
import { index as learn } from '@/routes/learn';
import type { CourseCard, EnrolmentSummary } from '@/types';

type MyEnrolment = EnrolmentSummary & {
    progress: number;
    course: CourseCard;
    courseIsPublic: boolean;
};

export default function Dashboard({
    enrolments,
}: {
    enrolments: MyEnrolment[];
}) {
    return (
        <>
            <Head title="My courses" />

            <div className="p-4 md:p-6">
                <Heading title="My courses" />

                {enrolments.length > 0 ? (
                    <ul className="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        {enrolments.map((enrolment) => (
                            <EnrolmentCard
                                key={enrolment.course.slug}
                                enrolment={enrolment}
                            />
                        ))}
                    </ul>
                ) : (
                    <div className="rounded-xl border border-dashed p-10 text-center">
                        <p className="font-medium">
                            You have not joined a course yet
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Courses you enrol in will appear here.
                        </p>
                        <Button className="mt-4" asChild>
                            <Link href={courses()}>Browse courses</Link>
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}

const paymentStatuses: Partial<
    Record<
        EnrolmentSummary['status'],
        { label: string; action: string; variant: 'default' | 'outline' }
    >
> = {
    pending_payment: {
        label: 'Waiting for your payment',
        action: 'Pay now',
        variant: 'default',
    },
    payment_review: {
        label: 'Checking your payment',
        action: 'See payment',
        variant: 'outline',
    },
};

function EnrolmentCard({ enrolment }: { enrolment: MyEnrolment }) {
    const { course, hasAccess, accessUntil, daysLeft, progress } = enrolment;
    const isCompleted = enrolment.status === 'completed';
    const paymentStatus = paymentStatuses[enrolment.status];

    return (
        <li className="flex flex-col overflow-hidden rounded-xl border bg-card">
            <CourseCover url={course.coverUrl} />
            <div className="flex flex-1 flex-col gap-4 p-5">
                <div className="space-y-1">
                    <p className="text-xs text-muted-foreground">
                        {course.code}
                    </p>
                    <h3 className="leading-snug font-semibold">
                        {course.title}
                    </h3>
                </div>

                {isCompleted && (
                    <Badge>
                        <Check />
                        Completed
                    </Badge>
                )}
                {paymentStatus && (
                    <Badge variant="secondary">{paymentStatus.label}</Badge>
                )}
                {daysLeft !== null && daysLeft <= 7 && (
                    <Badge variant="destructive">
                        <Hourglass />
                        {formatDaysLeft(daysLeft)}
                    </Badge>
                )}
                {!isCompleted && !paymentStatus && (
                    <ProgressBar value={progress} />
                )}

                <div className="mt-auto space-y-3">
                    {accessUntil && (
                        <p className="text-sm text-muted-foreground">
                            {hasAccess ? 'Access ends on ' : 'Access ended on '}
                            {formatDate(accessUntil)}
                        </p>
                    )}

                    {hasAccess && (
                        <Button className="w-full" asChild>
                            <Link href={learn(course.slug)}>
                                {isCompleted
                                    ? 'Review course'
                                    : progress === 0
                                      ? 'Start'
                                      : 'Continue'}
                            </Link>
                        </Button>
                    )}

                    {isCompleted && (
                        <Button variant="outline" className="w-full" asChild>
                            <Link href={certificates()}>Get certificate</Link>
                        </Button>
                    )}

                    {paymentStatus && (
                        <Button
                            className="w-full"
                            variant={paymentStatus.variant}
                            asChild
                        >
                            <Link href={payment(course.slug)}>
                                {paymentStatus.action}
                            </Link>
                        </Button>
                    )}

                    {!hasAccess &&
                        !isCompleted &&
                        !paymentStatus &&
                        enrolment.courseIsPublic && (
                            <Button
                                variant="outline"
                                className="w-full"
                                asChild
                            >
                                <Link href={show(course.slug)}>
                                    See course page
                                </Link>
                            </Button>
                        )}
                </div>
            </div>
        </li>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'My courses',
            href: dashboard(),
        },
    ],
};
