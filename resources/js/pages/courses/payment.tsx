import { Form, Head, Link } from '@inertiajs/react';
import { Clock, Upload } from 'lucide-react';
import { useState } from 'react';
import { CopyButton } from '@/components/copy-button';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime, formatFee, formatWeeks } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as courses, payment, show } from '@/routes/courses';
import { destroy, store } from '@/routes/courses/payment';
import { receipt as receiptUrl } from '@/routes/payments';

const MAX_BYTES = 5 * 1024 * 1024;

type Props = {
    course: { title: string; slug: string; code: string };
    amount: number;
    durationWeeks: number | null;
    reference: string;
    bank: {
        bankName: string;
        accountName: string;
        accountNumber: string;
    } | null;
    certificateName: string;
    isInReview: boolean;
    lastPayment: {
        id: number;
        sentAt: string;
        rejectReason: string | null;
    } | null;
};

export default function Payment(props: Props) {
    return (
        <div className="mx-auto max-w-lg">
            <Head title={`Payment for ${props.course.title}`} />

            <p className="text-sm text-muted-foreground">Payment for</p>
            <h1 className="mt-1 text-2xl font-semibold tracking-tight text-balance">
                {props.course.title}
            </h1>

            <p className="mt-2 text-sm text-muted-foreground">
                Name on certificate: {props.certificateName}
            </p>

            {props.isInReview ? <InReview {...props} /> : <PayNow {...props} />}
        </div>
    );
}

Payment.layout = ({ course }: Props) => ({
    breadcrumbs: [
        { title: 'Browse courses', href: courses() },
        { title: course.title, href: show(course.slug) },
        { title: 'Payment', href: payment(course.slug) },
    ],
});

function InReview({ amount, durationWeeks, lastPayment }: Props) {
    return (
        <div className="mt-6 rounded-xl border p-6">
            <Clock className="size-6 text-muted-foreground" />
            <h2 className="mt-3 text-lg font-medium">
                We are checking your payment
            </h2>
            <p className="mt-1 text-muted-foreground">
                You will get an email when it is approved. Then the course opens
                {durationWeeks &&
                    `, and your ${formatWeeks(durationWeeks)} of access start`}
                .
            </p>
            {lastPayment && (
                <p className="mt-4 text-sm text-muted-foreground">
                    {formatFee(amount)}, receipt sent on{' '}
                    {formatDateTime(lastPayment.sentAt)}.{' '}
                    <a
                        href={receiptUrl.url(lastPayment.id)}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="text-foreground underline underline-offset-4"
                    >
                        View receipt
                    </a>
                </p>
            )}
            <Button variant="outline" className="mt-6" asChild>
                <Link href={dashboard()}>Go to my courses</Link>
            </Button>
        </div>
    );
}

function PayNow({ course, amount, reference, bank, lastPayment }: Props) {
    if (!bank) {
        return (
            <p className="mt-6 rounded-xl border border-dashed p-10 text-center text-muted-foreground">
                The payment details are not available right now. Please contact
                us.
            </p>
        );
    }

    return (
        <>
            {lastPayment?.rejectReason && (
                <Alert variant="destructive" className="mt-6">
                    <AlertTitle>Your last receipt was not approved</AlertTitle>
                    <AlertDescription>
                        {lastPayment.rejectReason}
                    </AlertDescription>
                </Alert>
            )}

            <section className="mt-6">
                <h2 className="font-medium">
                    1. Transfer {formatFee(amount)} to this account
                </h2>
                <dl className="mt-3 divide-y rounded-xl border text-sm">
                    <Detail label="Bank" value={bank.bankName} />
                    <Detail label="Account name" value={bank.accountName} />
                    <Detail
                        label="Account number"
                        value={bank.accountNumber}
                        canCopy
                    />
                    <Detail label="Reference" value={reference} canCopy />
                </dl>
                <p className="mt-2 text-sm text-muted-foreground">
                    Write the reference in your transfer, so we can find your
                    payment.
                </p>
            </section>

            <section className="mt-8">
                <h2 className="font-medium">2. Send your receipt</h2>
                <ReceiptForm slug={course.slug} />
            </section>

            <Form
                {...destroy.form(course.slug)}
                className="mt-10 border-t pt-4"
            >
                {({ processing }) => (
                    <p className="text-sm text-muted-foreground">
                        Changed your mind and not paid yet?{' '}
                        <button
                            disabled={processing}
                            className="text-foreground underline underline-offset-4"
                        >
                            Cancel enrolment
                        </button>
                    </p>
                )}
            </Form>
        </>
    );
}

function Detail({
    label,
    value,
    canCopy = false,
}: {
    label: string;
    value: string;
    canCopy?: boolean;
}) {
    return (
        <div className="flex min-h-13 items-center justify-between gap-6 px-4 py-2">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="flex items-center gap-1 text-right font-medium">
                {value}
                {canCopy && <CopyButton value={value} label={label} />}
            </dd>
        </div>
    );
}

function ReceiptForm({ slug }: { slug: string }) {
    const [isTooBig, setIsTooBig] = useState(false);

    return (
        <Form {...store.form(slug)} className="mt-3 space-y-4">
            {({ processing, progress, errors }) => (
                <>
                    <div className="space-y-2">
                        <Label htmlFor="receipt">
                            PDF, JPG or PNG, up to 5 MB
                        </Label>
                        <Input
                            id="receipt"
                            type="file"
                            name="receipt"
                            accept=".pdf,.jpg,.jpeg,.png"
                            required
                            aria-invalid={isTooBig || !!errors.receipt}
                            aria-describedby="receipt_help"
                            onChange={(event) => {
                                const file = event.target.files?.[0];
                                setIsTooBig(!!file && file.size > MAX_BYTES);
                            }}
                        />
                        <InputError
                            message={
                                isTooBig
                                    ? 'The receipt must be 5 MB or smaller.'
                                    : errors.receipt
                            }
                        />
                        <p
                            id="receipt_help"
                            className="text-sm text-muted-foreground"
                        >
                            Please cover your IC number if it is on the receipt.
                        </p>
                    </div>
                    <Button disabled={processing || isTooBig}>
                        {processing ? <Spinner /> : <Upload />}
                        {processing && progress?.percentage
                            ? `Sending ${progress.percentage}%`
                            : 'Send receipt'}
                    </Button>
                </>
            )}
        </Form>
    );
}
