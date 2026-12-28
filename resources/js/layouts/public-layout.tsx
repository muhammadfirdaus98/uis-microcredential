import { Link, usePage } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { PublicFooter } from '@/components/public-footer';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { dashboard, home, login, register } from '@/routes';
import { index as courses } from '@/routes/courses';

/**
 * For the pages that anyone can open, logged in or not.
 */
export default function PublicLayout({
    children,
    fullWidth = false,
}: {
    children: React.ReactNode;
    /** For pages that set the width of each section themselves. */
    fullWidth?: boolean;
}) {
    const { auth } = usePage().props;
    const getInitials = useInitials();

    return (
        <div className="flex min-h-screen flex-col">
            <header className="border-b">
                <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <Link href={home()} className="flex min-w-0 items-center">
                        <AppLogo />
                    </Link>

                    <div className="flex shrink-0 items-center gap-2">
                        <Button
                            variant="ghost"
                            className="max-sm:hidden"
                            asChild
                        >
                            <Link href={courses()}>Browse courses</Link>
                        </Button>
                        {auth.user ? (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href={dashboard()}>My courses</Link>
                                </Button>
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            className="rounded-full"
                                            aria-label="Open your account menu"
                                        >
                                            <Avatar className="size-8">
                                                <AvatarFallback className="bg-muted text-foreground">
                                                    {getInitials(
                                                        auth.user.name,
                                                    )}
                                                </AvatarFallback>
                                            </Avatar>
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        className="w-56"
                                        align="end"
                                    >
                                        <UserMenuContent user={auth.user} />
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </>
                        ) : (
                            <>
                                <Button variant="ghost" asChild>
                                    <Link href={login()}>Log in</Link>
                                </Button>
                                <Button asChild>
                                    <Link href={register()}>Register</Link>
                                </Button>
                            </>
                        )}
                    </div>
                </div>
            </header>

            <main
                className={cn(
                    'flex-1',
                    !fullWidth &&
                        'mx-auto w-full max-w-6xl px-4 py-8 sm:px-6 sm:py-12',
                )}
            >
                {children}
            </main>

            <PublicFooter />
        </div>
    );
}
