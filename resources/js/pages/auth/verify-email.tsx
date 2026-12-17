import { Form, Head, usePage, usePoll } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    const { auth } = usePage().props;

    // Many people open the email on their phone. Once the address is verified,
    // the server sends this page on to where the student wanted to go.
    usePoll(5000, { only: ['auth'] });

    return (
        <>
            <Head title="Check your email" />

            {status === 'verification-link-sent' && (
                <p
                    role="status"
                    className="text-center text-sm font-medium text-green-600 dark:text-green-500"
                >
                    We sent a new link.
                </p>
            )}

            <div className="space-y-2 text-center text-sm">
                <p>
                    We sent a link to{' '}
                    <span className="font-medium break-all">
                        {auth.user.email}
                    </span>
                    . Open it to continue.
                </p>
                <p className="text-muted-foreground">
                    Nothing there? Look in your spam folder too.
                </p>
            </div>

            <Form {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <Button disabled={processing} variant="secondary">
                            {processing && <Spinner />}
                            Send the link again
                        </Button>

                        <div className="flex justify-center gap-6 text-sm">
                            <TextLink href={editProfile()}>
                                Change email address
                            </TextLink>
                            <TextLink href={logout()}>Log out</TextLink>
                        </div>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Check your email',
    description: 'One last step before you can enrol',
};
