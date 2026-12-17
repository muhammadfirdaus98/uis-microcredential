import { Button } from '@/components/ui/button';
import { redirect } from '@/routes/google';

export default function GoogleButton() {
    return (
        <Button variant="outline" className="w-full" asChild>
            {/* A normal link: the browser has to leave this site for Google. */}
            <a href={redirect.url()}>Continue with Google</a>
        </Button>
    );
}
