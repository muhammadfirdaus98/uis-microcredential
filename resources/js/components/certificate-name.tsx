import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { destroy, update } from '@/routes/certificate-name';
import type { CertificateNameInfo } from '@/types';

/**
 * The input, for use inside a form. The server checks the same limits.
 */
export function CertificateNameField({
    defaultValue,
    error,
}: {
    defaultValue?: string;
    error?: string;
}) {
    return (
        <div className="space-y-2">
            <Label htmlFor="certificate_name">
                Full name, as on your IC or passport
            </Label>
            <Input
                id="certificate_name"
                name="certificate_name"
                defaultValue={defaultValue}
                autoComplete="off"
                maxLength={100}
                required
                aria-invalid={!!error}
                aria-describedby="certificate_name_help"
            />
            <InputError message={error} />
            <p
                id="certificate_name_help"
                className="text-sm text-muted-foreground"
            >
                This name will be printed on your certificate. A certificate
                with a false name will be cancelled. Type only your name, not
                your IC number.
            </p>
        </div>
    );
}

/**
 * Saves the name, or sends it to an admin when it is locked.
 */
export function CertificateNameForm({
    name,
    onDone,
}: {
    name: CertificateNameInfo;
    onDone?: () => void;
}) {
    return (
        <Form
            {...update.form()}
            options={{ preserveScroll: true }}
            onSuccess={onDone}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <CertificateNameField
                        defaultValue={name.current ?? ''}
                        error={errors.certificate_name}
                    />
                    <div className="flex gap-3">
                        <Button disabled={processing}>
                            {processing && <Spinner />}
                            {name.canEdit ? 'Save name' : 'Send correct name'}
                        </Button>
                        {onDone && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={onDone}
                            >
                                Cancel
                            </Button>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * Shown while an admin checks the new name, and after it was not approved.
 */
export function CertificateNameNotice({ name }: { name: CertificateNameInfo }) {
    if (name.requested) {
        return (
            <Alert>
                <AlertTitle>We are checking your new name</AlertTitle>
                <AlertDescription>
                    <p>
                        {name.requested}. You will get an email when it is done.
                    </p>
                    <Form
                        {...destroy.form()}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing }) => (
                            <button
                                disabled={processing}
                                className="text-foreground underline underline-offset-4"
                            >
                                Cancel and keep the old name
                            </button>
                        )}
                    </Form>
                </AlertDescription>
            </Alert>
        );
    }

    if (name.rejectReason) {
        return (
            <Alert variant="destructive">
                <AlertTitle>Your new name was not approved</AlertTitle>
                <AlertDescription>{name.rejectReason}</AlertDescription>
            </Alert>
        );
    }

    return null;
}
