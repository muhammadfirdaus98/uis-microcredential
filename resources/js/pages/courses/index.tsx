import { Form, Head, Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { CourseCover } from '@/components/course-cover';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatFee, formatWeeks } from '@/lib/format';
import { home } from '@/routes';
import { show } from '@/routes/courses';
import type { CourseCard } from '@/types';

type Props = {
    courses: {
        data: CourseCard[];
        total: number;
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    search: string;
};

export default function CourseIndex({ courses, search }: Props) {
    return (
        <>
            <Head title="Courses" />

            <div className="max-w-2xl space-y-3">
                <h1 className="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">
                    Short courses with a certificate
                </h1>
                <p className="text-muted-foreground">
                    Learn online at your own pace with Universiti Islam
                    Selangor. Open to everyone aged 18 and above.
                </p>
            </div>

            <Form
                {...home.form()}
                key={search}
                className="mt-8 flex max-w-xl gap-2"
            >
                <div className="relative flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        type="search"
                        name="search"
                        defaultValue={search}
                        placeholder="Search by title or code"
                        aria-label="Search courses"
                        className="pl-9"
                    />
                </div>
                <Button type="submit" variant="outline">
                    Search
                </Button>
            </Form>

            {courses.data.length > 0 ? (
                <ul className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {courses.data.map((course) => (
                        <CourseListItem key={course.slug} course={course} />
                    ))}
                </ul>
            ) : (
                <div className="mt-8 rounded-xl border border-dashed p-10 text-center">
                    <p className="font-medium">
                        {search
                            ? 'No courses match your search'
                            : 'No courses yet'}
                    </p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {search
                            ? 'Try another word, or look at all courses.'
                            : 'New courses will appear here.'}
                    </p>
                    {search && (
                        <Button variant="outline" className="mt-4" asChild>
                            <Link href={home()}>Show all courses</Link>
                        </Button>
                    )}
                </div>
            )}

            {courses.last_page > 1 && (
                <nav
                    aria-label="Pages"
                    className="mt-8 flex items-center justify-between"
                >
                    <PageLink href={courses.prev_page_url}>Previous</PageLink>
                    <span className="text-sm text-muted-foreground">
                        Page {courses.current_page} of {courses.last_page}
                    </span>
                    <PageLink href={courses.next_page_url}>Next</PageLink>
                </nav>
            )}
        </>
    );
}

function CourseListItem({ course }: { course: CourseCard }) {
    const details = [
        course.learningHours && `${course.learningHours} learning hours`,
        course.durationWeeks && `${formatWeeks(course.durationWeeks)} access`,
    ].filter(Boolean);

    return (
        <li className="group relative flex flex-col overflow-hidden rounded-xl border bg-card transition-shadow focus-within:ring-[3px] focus-within:ring-ring/50 hover:shadow-md">
            <CourseCover url={course.coverUrl} />
            <div className="flex flex-1 flex-col gap-2 p-5">
                <p className="text-xs text-muted-foreground">{course.code}</p>
                <h2 className="leading-snug font-semibold">
                    {/* The link covers the whole card. */}
                    <Link
                        href={show(course.slug)}
                        className="outline-none after:absolute after:inset-0"
                    >
                        {course.title}
                    </Link>
                </h2>
                <div className="mt-auto flex items-end justify-between gap-3 pt-3">
                    <p className="text-xs text-muted-foreground">
                        {details.join(' · ')}
                    </p>
                    <Badge variant={course.fee === 0 ? 'default' : 'secondary'}>
                        {formatFee(course.fee)}
                    </Badge>
                </div>
            </div>
        </li>
    );
}

function PageLink({
    href,
    children,
}: {
    href: string | null;
    children: React.ReactNode;
}) {
    if (!href) {
        return (
            <Button variant="outline" disabled>
                {children}
            </Button>
        );
    }

    return (
        <Button variant="outline" asChild>
            <Link href={href}>{children}</Link>
        </Button>
    );
}
