import { Form, Head, Link } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';
import {
    CertificateNameForm,
    CertificateNameNotice,
} from '@/components/certificate-name';
import { CopyButton } from '@/components/copy-button';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatDate } from '@/lib/format';
import { dashboard } from '@/routes';
import { index, show, store } from '@/routes/certificates';
import type { CertificateNameInfo } from '@/types';

type Certificate = {
    id: number;
    courseTitle: string;
    studentName: string;
    serialNo: string;
    issuedAt: string;
    isValid: boolean;
    verifyUrl: string;
};

type WaitingCourse = { id: number; courseTitle: string };

type TopicBadge = {
    id: number;
    title: string;
    courseTitle: string;
    imageUrl: string;
    earnedAt: string;
};

export default function Certificates({
    certificateName,
    waiting,
    certificates,
    badges,
}: {
    certificateName: CertificateNameInfo;
    waiting: WaitingCourse[];
    certificates: Certificate[];
    badges: TopicBadge[];
}) {
    return (
        <div className="p-4 md:p-6">
            <Head title="My certificates" />
            <Heading title="My certificates" />

            {waiting.length > 0 && (
                <ConfirmName name={certificateName} waiting={waiting} />
            )}

            {certificates.length > 0 ? (
                <ul className="grid gap-4 lg:grid-cols-2">
                    {certificates.map((certificate) => (
                        <CertificateCard
                            key={certificate.id}
                            certificate={certificate}
                        />
                    ))}
                </ul>
            ) : waiting.length > 0 ? null : (
                <div className="rounded-xl border border-dashed p-10 text-center">
                    <p className="font-medium">No certificate yet</p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        You get one after passing the final exam of a course.
                    </p>
                    <Button className="mt-4" asChild>
                        <Link href={dashboard()}>Go to my courses</Link>
                    </Button>
                </div>
            )}

            {badges.length > 0 && (
                <section className="mt-10">
                    <Heading title="My badges" variant="small" />
                    <ul className="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                        {badges.map((badge) => (
                            <li
                                key={badge.id}
                                className="rounded-xl border bg-card p-4 text-center"
                            >
                                {/* The designs have a white background, also in dark mode. */}
                                <img
                                    src={badge.imageUrl}
                                    alt=""
                                    loading="lazy"
                                    className="mx-auto h-32 w-full rounded-lg bg-white object-contain p-2"
                                />
                                <p className="mt-3 text-sm leading-snug font-medium">
                                    {badge.title}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {badge.courseTitle}
                                </p>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}

/**
 * The last step after the exam. The certificate is made when the student says
 * that the name is correct.
 */
function ConfirmName({
    name,
    waiting,
}: {
    name: CertificateNameInfo;
    waiting: WaitingCourse[];
}) {
    const [isCorrecting, setIsCorrecting] = useState(false);

    return (
        <section className="mb-6 max-w-xl space-y-5 rounded-xl border bg-card p-6">
            <p className="text-sm text-muted-foreground">
                You completed{' '}
                {waiting.map((course) => course.courseTitle).join(', ')}
            </p>
            <div>
                <h2 className="font-medium">Is this name correct?</h2>
                <p className="mt-1 text-2xl font-semibold tracking-tight text-balance">
                    {name.current}
                </p>
            </div>

            <CertificateNameNotice name={name} />

            {isCorrecting && !name.requested && (
                <CertificateNameForm
                    name={name}
                    onDone={() => setIsCorrecting(false)}
                />
            )}

            {!isCorrecting && !name.requested && (
                <div className="flex flex-wrap gap-3">
                    {waiting.map((course) => (
                        <Form
                            key={course.id}
                            {...store.form(course.id)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button disabled={processing}>
                                    {processing && <Spinner />}
                                    {waiting.length === 1
                                        ? 'Yes, make my certificate'
                                        : `Yes, for ${course.courseTitle}`}
                                </Button>
                            )}
                        </Form>
                    ))}
                    <Button
                        variant="outline"
                        onClick={() => setIsCorrecting(true)}
                    >
                        No, correct it
                    </Button>
                </div>
            )}
        </section>
    );
}

function CertificateCard({ certificate }: { certificate: Certificate }) {
    return (
        <li className="flex flex-col gap-4 rounded-xl border bg-card p-5">
            <div>
                <h2 className="leading-snug font-semibold">
                    {certificate.courseTitle}
                </h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    {certificate.studentName} · {certificate.serialNo} ·{' '}
                    {formatDate(certificate.issuedAt)}
                </p>
            </div>

            {certificate.isValid ? (
                <div className="mt-auto flex flex-wrap items-center gap-2">
                    <Button asChild>
                        <a
                            href={show.url(certificate.id)}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <Download />
                            Open certificate
                        </a>
                    </Button>
                    <span className="ml-auto flex items-center text-sm text-muted-foreground">
                        Link to prove it is real
                        <CopyButton
                            value={certificate.verifyUrl}
                            label="Verify link"
                        />
                    </span>
                </div>
            ) : (
                <div className="mt-auto space-y-2">
                    <Badge variant="destructive">Cancelled</Badge>
                    <p className="text-sm text-muted-foreground">
                        This certificate is no longer valid. Please contact us
                        if you think this is a mistake.
                    </p>
                </div>
            )}
        </li>
    );
}

Certificates.layout = {
    breadcrumbs: [{ title: 'My certificates', href: index() }],
};
