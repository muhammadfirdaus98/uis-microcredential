import { Form, Head, Link } from '@inertiajs/react';
import { CertificateNameField } from '@/components/certificate-name';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatFee, formatWeeks } from '@/lib/format';
import { enrol, index as courses, show } from '@/routes/courses';
import { store } from '@/routes/courses/enrol';
import { edit as editProfile } from '@/routes/profile';
import type { CertificateNameInfo, CourseCard } from '@/types';

type Props = {
    course: CourseCard;
    certificateName: CertificateNameInfo;
    needsAgeConfirmation: boolean;
};

export default function Enrol({
    course,
    certificateName,
    needsAgeConfirmation,
}: Props) {
    const isFree = course.fee === 0;

    return (
        <div className="mx-auto max-w-lg">
            <Head title={`Enrol in ${course.title}`} />

            <p className="text-sm text-muted-foreground">Enrol in</p>
            <h1 className="mt-1 text-2xl font-semibold tracking-tight text-balance">
                {course.title}
            </h1>

            <dl className="mt-6 divide-y rounded-xl border text-sm">
                <div className="flex justify-between gap-6 p-4">
                    <dt className="text-muted-foreground">Fee</dt>
                    <dd className="font-medium">{formatFee(course.fee)}</dd>
                </div>
                <div className="flex justify-between gap-6 p-4">
                    <dt className="text-muted-foreground">Access</dt>
                    <dd className="text-right font-medium">
                        {course.durationWeeks
                            ? `${formatWeeks(course.durationWeeks)}, starting ${isFree ? 'today' : 'when your payment is approved'}`
                            : 'Does not expire'}
                    </dd>
                </div>
                {!certificateName.canEdit && (
                    <div className="flex justify-between gap-6 p-4">
                        <dt className="text-muted-foreground">
                            Name on certificate
                        </dt>
                        <dd className="text-right">
                            <span className="font-medium">
                                {certificateName.current}
                            </span>
                            <Link
                                href={editProfile()}
                                className="ml-2 underline underline-offset-4"
                            >
                                Not correct?
                            </Link>
                        </dd>
                    </div>
                )}
            </dl>

            {course.durationWeeks && (
                <p className="mt-4 text-sm text-muted-foreground">
                    If you don&apos;t finish in{' '}
                    {formatWeeks(course.durationWeeks)}, you can enrol again,
                    but you will {!isFree && 'pay the full fee again and '}start
                    from the beginning.
                </p>
            )}

            <Form {...store.form(course.slug)} className="mt-6 space-y-6">
                {({ processing, errors }) => (
                    <>
                        {certificateName.canEdit && (
                            <CertificateNameField
                                defaultValue={certificateName.current ?? ''}
                                error={errors.certificate_name}
                            />
                        )}

                        {needsAgeConfirmation && (
                            <Confirmation
                                name="age_confirmed"
                                error={errors.age_confirmed}
                            >
                                I am 18 or above
                            </Confirmation>
                        )}

                        {!isFree && (
                            <Confirmation
                                name="no_refund_accepted"
                                error={errors.no_refund_accepted}
                            >
                                I understand that the fee is not refunded, even
                                if I stop or do not finish the course
                            </Confirmation>
                        )}

                        <div className="flex gap-3">
                            <Button disabled={processing}>
                                {processing && <Spinner />}
                                {isFree
                                    ? 'Enrol and start'
                                    : 'Continue to payment'}
                            </Button>
                            <Button variant="ghost" asChild>
                                <Link href={show(course.slug)}>Cancel</Link>
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}

Enrol.layout = ({ course }: Props) => ({
    breadcrumbs: [
        { title: 'Browse courses', href: courses() },
        { title: course.title, href: show(course.slug) },
        { title: 'Enrol', href: enrol(course.slug) },
    ],
});

function Confirmation({
    name,
    error,
    children,
}: {
    name: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="space-y-2">
            <div className="flex items-start gap-3">
                <Checkbox
                    id={name}
                    name={name}
                    value="1"
                    aria-invalid={!!error}
                    className="mt-0.5"
                />
                <Label htmlFor={name} className="leading-5">
                    {children}
                </Label>
            </div>
            <InputError message={error} />
        </div>
    );
}
