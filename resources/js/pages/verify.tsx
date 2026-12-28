import { Form, Head } from '@inertiajs/react';
import { CircleCheck, CircleX, Info } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index } from '@/routes/verify';

type Certificate = {
    studentName: string;
    courseTitle: string;
    serialNo: string;
    issuedAt: string;
    isValid: boolean;
};

export default function Verify({
    code,
    isNumber,
    certificate,
}: {
    code: string | null;
    /** They typed the certificate number, not the check code. */
    isNumber: boolean;
    certificate: Certificate | null;
}) {
    return (
        <div className="mx-auto max-w-lg">
            <Head title="Check a certificate">
                <meta name="robots" content="noindex" />
            </Head>

            <h1 className="text-2xl font-semibold tracking-tight">
                Check a certificate
            </h1>
            <p className="mt-2 text-muted-foreground">
                See if a micro-credential certificate was really issued by
                Universiti Islam Selangor.
            </p>

            {isNumber && <NumberTyped />}
            {code && !isNumber && <Result certificate={certificate} />}

            <Form {...index.form()} className="mt-8 space-y-2">
                <Label htmlFor="code">Check code on the certificate</Label>
                <div className="flex gap-2">
                    <Input
                        key={code}
                        id="code"
                        name="code"
                        defaultValue={code ?? ''}
                        placeholder="ABCD-EFGH-JKLM"
                        autoComplete="off"
                        maxLength={30}
                        required
                    />
                    <Button>Check</Button>
                </div>
            </Form>
        </div>
    );
}

function NumberTyped() {
    return (
        <section className="mt-8 rounded-xl border border-info/40 bg-info-subtle p-6">
            <h2 className="flex items-center gap-2 text-lg font-semibold">
                <Info className="size-6 shrink-0 text-info" />
                This is the certificate number
            </h2>
            <p className="mt-2 text-sm">
                Please type the check code printed below it. It has 12 letters
                and numbers, like ABCD-EFGH-JKLM.
            </p>
        </section>
    );
}

function Result({ certificate }: { certificate: Certificate | null }) {
    const isValid = certificate?.isValid ?? false;
    const Icon = isValid ? CircleCheck : CircleX;

    return (
        <section
            className={cn(
                'mt-8 rounded-xl border p-6',
                isValid
                    ? 'border-success/40 bg-success-subtle'
                    : 'border-destructive/40 bg-destructive/5',
            )}
        >
            <h2 className="flex items-center gap-2 text-lg font-semibold">
                <Icon
                    className={cn(
                        'size-6 shrink-0',
                        isValid ? 'text-success' : 'text-error',
                    )}
                />
                {title(certificate)}
            </h2>

            {certificate ? (
                <dl className="mt-4 space-y-3 text-sm">
                    <Detail label="Name" value={certificate.studentName} />
                    <Detail label="Course" value={certificate.courseTitle} />
                    <Detail
                        label="Issued on"
                        value={formatDate(certificate.issuedAt)}
                    />
                    <Detail label="Number" value={certificate.serialNo} />
                </dl>
            ) : (
                <p className="mt-2 text-sm">
                    Check the code for typing mistakes. If it is correct, this
                    certificate was not issued by us.
                </p>
            )}
        </section>
    );
}

function title(certificate: Certificate | null): string {
    if (certificate === null) {
        return 'No certificate has this code';
    }

    return certificate.isValid
        ? 'This certificate is valid'
        : 'This certificate was cancelled and is not valid';
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex justify-between gap-6">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="text-right font-medium">{value}</dd>
        </div>
    );
}
