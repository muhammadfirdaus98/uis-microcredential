import { Button } from '@/components/ui/button';
import { redirect } from '@/routes/google';

/**
 * Google has rules for this button: the logo in its own colours on white, so
 * it stays white in dark mode.
 * https://developers.google.com/identity/branding-guidelines
 */
export default function GoogleButton() {
    return (
        <Button
            variant="outline"
            className="w-full gap-2.5 border-[#747775] bg-white text-[#1f1f1f] hover:bg-neutral-100 hover:text-[#1f1f1f] dark:border-[#747775] dark:bg-white dark:hover:bg-neutral-100"
            asChild
        >
            {/* A normal link: the browser has to leave this site for Google. */}
            <a href={redirect.url()}>
                <img
                    src="/images/google-logo.svg"
                    alt=""
                    className="size-4.5"
                />
                Continue with Google
            </a>
        </Button>
    );
}
