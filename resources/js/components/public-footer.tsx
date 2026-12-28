import { Link } from '@inertiajs/react';
import { Facebook, Globe, Instagram, Mail, MapPin, Phone } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { home } from '@/routes';
import { index as courses } from '@/routes/courses';
import { index as verify } from '@/routes/verify';

const contacts: { icon: LucideIcon; label: string; href: string }[] = [
    {
        icon: Mail,
        label: 'pusatpembelajaran@uis.edu.my',
        href: 'mailto:pusatpembelajaran@uis.edu.my',
    },
    { icon: Phone, label: '+603 8911 7000', href: 'tel:+60389117000' },
    {
        icon: Globe,
        label: 'learningcenter.uis.edu.my',
        href: 'https://learningcenter.uis.edu.my',
    },
    {
        icon: MapPin,
        label: 'Bandar Seri Putra, 43000 Kajang, Selangor',
        href: 'https://www.google.com/maps/search/?api=1&query=Universiti+Islam+Selangor+Kajang',
    },
];

const socials: { icon: LucideIcon; label: string; href: string }[] = [
    {
        icon: Facebook,
        label: 'UIS on Facebook',
        href: 'https://www.facebook.com/UISrasmi',
    },
    {
        icon: Instagram,
        label: 'UIS on Instagram',
        href: 'https://www.instagram.com/UISrasmi/',
    },
];

const linkClass =
    'rounded-sm underline-offset-4 outline-none hover:underline focus-visible:ring-2 focus-visible:ring-brand-foreground';

/**
 * The footer of the pages that anyone can open.
 */
export function PublicFooter() {
    return (
        <footer className="bg-brand text-brand-foreground">
            <div className="mx-auto w-full max-w-6xl px-4 sm:px-6">
                <div className="grid gap-10 py-12 sm:grid-cols-2 sm:py-14 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,0.8fr)_minmax(0,1.5fr)_auto] lg:gap-12">
                    <div>
                        <img
                            src="/images/uis-logo-white.png"
                            alt="Universiti Islam Selangor"
                            width={700}
                            height={360}
                            className="h-24 w-auto"
                        />
                        <p className="mt-5 max-w-xs text-sm leading-relaxed text-pretty text-brand-muted">
                            Flexible learning to build your skills and help you
                            stay competitive at work.
                        </p>
                    </div>

                    <nav aria-labelledby="footer-explore">
                        <FooterTitle id="footer-explore">Explore</FooterTitle>
                        <ul className="mt-3 text-sm">
                            <li>
                                <Link
                                    href={courses()}
                                    className={`inline-block py-1.5 ${linkClass}`}
                                >
                                    Browse courses
                                </Link>
                            </li>
                            <li>
                                {/* A normal link, because the browser scrolls to the section. */}
                                <a
                                    href={`${home.url()}#how-it-works`}
                                    className={`inline-block py-1.5 ${linkClass}`}
                                >
                                    How it works
                                </a>
                            </li>
                            <li>
                                <Link
                                    href={verify()}
                                    className={`inline-block py-1.5 ${linkClass}`}
                                >
                                    Check a certificate
                                </Link>
                            </li>
                        </ul>
                    </nav>

                    <div>
                        <FooterTitle>Contact us</FooterTitle>
                        <ul className="mt-3 text-sm">
                            {contacts.map(({ icon: Icon, label, href }) => (
                                <li key={href}>
                                    <a
                                        href={href}
                                        {...externalProps(href)}
                                        className={`inline-flex items-start gap-3 py-1.5 ${linkClass}`}
                                    >
                                        <Icon
                                            aria-hidden
                                            className="mt-0.5 size-4 shrink-0 text-brand-muted"
                                        />
                                        <span className="min-w-0 wrap-anywhere">
                                            {label}
                                        </span>
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div>
                        <FooterTitle>Follow us</FooterTitle>
                        <ul className="mt-4 flex gap-3">
                            {socials.map(({ icon: Icon, label, href }) => (
                                <li key={href}>
                                    <a
                                        href={href}
                                        {...externalProps(href)}
                                        aria-label={label}
                                        className="flex size-11 items-center justify-center rounded-full border border-brand-muted/50 outline-none hover:bg-brand-foreground hover:text-brand focus-visible:ring-2 focus-visible:ring-brand-foreground"
                                    >
                                        <Icon aria-hidden className="size-5" />
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </div>
                </div>

                <p className="border-t border-brand-muted/25 py-6 text-sm text-brand-muted">
                    &copy; {new Date().getFullYear()} UIS Micro-credential. All
                    rights reserved.
                </p>
            </div>
        </footer>
    );
}

function FooterTitle({
    id,
    children,
}: {
    id?: string;
    children: React.ReactNode;
}) {
    return (
        <h2 id={id} className="font-semibold">
            {children}
        </h2>
    );
}

/** Websites open in a new tab. Email and phone links do not. */
function externalProps(href: string) {
    return href.startsWith('https:')
        ? { target: '_blank', rel: 'noreferrer' }
        : {};
}
