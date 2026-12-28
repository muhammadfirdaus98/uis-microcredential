import { Form, Head, Link, useHttp } from '@inertiajs/react';
import { useState } from 'react';
import AuthSeparator from '@/components/auth-separator';
import GoogleButton from '@/components/google-button';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import { register } from '@/routes';
import { email as checkEmail, store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    error?: string;
    canUseGoogle: boolean;
    canResetPassword: boolean;
};

/** How this person logs in. "none": there is no account with the email. */
type Method = 'password' | 'google' | 'no-password' | 'none';

type Account = { email: string; method: Exclude<Method, 'none'> };

export default function Login({
    status,
    error,
    canUseGoogle,
    canResetPassword,
}: Props) {
    const [email, setEmail] = useState('');
    const [account, setAccount] = useState<Account | null>(null);

    return (
        <>
            <Head title="Log in" />

            {error && !account && (
                <Alert variant="destructive">
                    <AlertDescription>{error}</AlertDescription>
                </Alert>
            )}

            {account ? (
                <div className="grid gap-6">
                    <Steps current={2} />
                    <div className="flex items-center justify-between gap-4 rounded-md bg-muted px-3 py-2.5 text-sm">
                        <span className="min-w-0 truncate">
                            {account.email}
                        </span>
                        <button
                            type="button"
                            className="shrink-0 cursor-pointer rounded-sm font-medium text-primary underline underline-offset-4 outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            onClick={() => setAccount(null)}
                        >
                            Change
                        </button>
                    </div>
                    {account.method === 'password' && (
                        <PasswordStep
                            email={account.email}
                            canResetPassword={canResetPassword}
                        />
                    )}
                    {account.method === 'google' && (
                        <>
                            <p className="text-sm text-muted-foreground">
                                You made this account with Google, so it has no
                                password.
                            </p>
                            <GoogleButton />
                            {canResetPassword && (
                                <p className="text-center text-sm text-muted-foreground">
                                    Or{' '}
                                    <TextLink href={request()}>
                                        set a password
                                    </TextLink>
                                </p>
                            )}
                        </>
                    )}
                    {account.method === 'no-password' && (
                        <>
                            <p className="text-sm text-muted-foreground">
                                This account has no password yet. We can send
                                you an email with a link to set one.
                            </p>
                            {canResetPassword && (
                                <Button className="w-full" asChild>
                                    <Link href={request()}>Set a password</Link>
                                </Button>
                            )}
                        </>
                    )}
                </div>
            ) : (
                <>
                    {canUseGoogle ? (
                        <>
                            <div className="grid gap-3">
                                <GoogleButton />
                                <PasskeyVerify separator={false} />
                            </div>
                            <AuthSeparator />
                        </>
                    ) : (
                        <PasskeyVerify />
                    )}
                    <EmailStep
                        email={email}
                        onFound={(found) => {
                            setEmail(found.email);
                            setAccount(found);
                        }}
                    />
                </>
            )}

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </>
    );
}

function EmailStep({
    email,
    onFound,
}: {
    email: string;
    onFound: (account: Account) => void;
}) {
    const [notFound, setNotFound] = useState(false);
    const form = useHttp<{ email: string }, { method: Method }>({ email });

    function submit(event: React.FormEvent) {
        event.preventDefault();
        setNotFound(false);

        const failed = () => {
            form.setError('email', 'Something went wrong. Please try again.');
        };

        form.post(checkEmail.url(), {
            onSuccess: ({ method }) => {
                if (method === 'none') {
                    setNotFound(true);
                } else {
                    onFound({ email: form.data.email.trim(), method });
                }
            },
            onHttpException: failed,
            onNetworkError: failed,
        }).catch(() => {}); // The message is already on the page.
    }

    return (
        <form onSubmit={submit} className="grid gap-6">
            <Steps current={1} />
            <div className="grid gap-2">
                <Label htmlFor="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autoFocus
                    autoComplete="username"
                    placeholder="email@example.com"
                    value={form.data.email}
                    onChange={(event) => {
                        form.setData('email', event.target.value);
                        form.clearErrors();
                        setNotFound(false);
                    }}
                    aria-invalid={notFound || form.hasErrors}
                    aria-describedby="email-error"
                />
                <div id="email-error" role="alert">
                    <InputError message={form.errors.email} />
                    {notFound && (
                        <InputError message="We can't find an account with this email. Check the spelling, or sign up." />
                    )}
                </div>
            </div>

            <Button
                type="submit"
                className="w-full"
                disabled={form.processing}
                data-test="continue-button"
            >
                {form.processing && <Spinner />}
                Continue
            </Button>

            <p className="text-center text-sm text-muted-foreground">
                Don't have an account?{' '}
                <TextLink href={register()}>Sign up</TextLink>
            </p>
        </form>
    );
}

function PasswordStep({
    email,
    canResetPassword,
}: {
    email: string;
    canResetPassword: boolean;
}) {
    return (
        <Form
            {...store.form()}
            resetOnSuccess={['password']}
            resetOnError={['password']}
            className="grid gap-6"
        >
            {({ processing, errors }) => (
                <>
                    {/* Sent with the password, and read by password managers. */}
                    <input
                        type="email"
                        name="email"
                        value={email}
                        readOnly
                        autoComplete="username"
                        tabIndex={-1}
                        aria-hidden
                        className="sr-only"
                    />
                    <div className="grid gap-2">
                        <div className="flex items-center">
                            <Label htmlFor="password">Password</Label>
                            {canResetPassword && (
                                <TextLink
                                    href={request()}
                                    className="ml-auto text-sm"
                                    tabIndex={5}
                                >
                                    Forgot your password?
                                </TextLink>
                            )}
                        </div>
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            autoFocus
                            tabIndex={1}
                            autoComplete="current-password"
                            placeholder="Password"
                        />
                        {/* Fortify reports a wrong password under "email". */}
                        <InputError
                            message={
                                errors.password ??
                                (errors.email &&
                                    'This password is not correct. Please try again.')
                            }
                        />
                    </div>

                    <div className="flex items-center space-x-3">
                        <Checkbox id="remember" name="remember" tabIndex={2} />
                        <Label htmlFor="remember">Remember me</Label>
                    </div>

                    <Button
                        type="submit"
                        className="w-full"
                        tabIndex={3}
                        disabled={processing}
                        data-test="login-button"
                    >
                        {processing && <Spinner />}
                        Log in
                    </Button>
                </>
            )}
        </Form>
    );
}

function Steps({ current }: { current: 1 | 2 }) {
    return (
        <div className="flex items-center justify-between text-sm text-muted-foreground">
            <span>
                Step {current} of 2: {current === 1 ? 'your email' : 'log in'}
            </span>
            <span aria-hidden className="flex items-center gap-2 text-xs">
                {[1, 2].map((step) => (
                    <span key={step} className="contents">
                        {step === 2 && <span className="h-px w-4 bg-border" />}
                        <span
                            className={cn(
                                'grid size-6 place-items-center rounded-full border font-medium',
                                step === current &&
                                    'border-primary bg-primary text-primary-foreground',
                            )}
                        >
                            {step}
                        </span>
                    </span>
                ))}
            </span>
        </div>
    );
}

Login.layout = {
    title: 'Log in to your account',
    description: 'Continue to your courses',
};
