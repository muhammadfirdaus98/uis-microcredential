import { Link, router } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { CourseCover } from '@/components/course-cover';
import { CourseSearch } from '@/components/course-search';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatFee, formatWeeks } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/courses';
import type { BrowseCourse, CourseListItem, CourseListProps } from '@/types';

const prices: { value: CourseListProps['price']; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'free', label: 'Free' },
    { value: 'paid', label: 'Paid' },
];

const sorts: { value: CourseListProps['sort']; label: string }[] = [
    { value: 'title', label: 'Title, A to Z' },
    { value: 'newest', label: 'Newest first' },
    { value: 'fee', label: 'Lowest fee first' },
];

/**
 * The filters for the address bar. The normal choices are left out.
 */
function toQuery({
    search,
    price,
    sort,
}: Omit<CourseListProps, 'courses'>): Record<string, string> {
    return {
        ...(search && { search }),
        ...(price !== 'all' && { price }),
        ...(sort !== 'title' && { sort }),
    };
}

/**
 * The search box, the filters and the course cards of "Browse courses".
 */
export function CourseList({ courses, ...filters }: CourseListProps) {
    const { search, price, sort } = filters;
    const isFiltered = search !== '' || price !== 'all';

    return (
        <>
            <CourseSearch
                search={search}
                keep={toQuery({ ...filters, search: '' })}
            />

            <div className="mt-5 flex flex-wrap items-center gap-x-6 gap-y-3">
                <nav aria-label="Filter by price" className="flex gap-2">
                    {prices.map(({ value, label }) => (
                        <Button
                            key={value}
                            variant="outline"
                            className={cn(
                                value === price &&
                                    'border-primary bg-accent text-accent-foreground',
                            )}
                            asChild
                        >
                            <Link
                                href={index({
                                    query: toQuery({
                                        ...filters,
                                        price: value,
                                    }),
                                })}
                                aria-current={value === price || undefined}
                                preserveScroll
                            >
                                {label}
                            </Link>
                        </Button>
                    ))}
                </nav>
                <div className="flex items-center gap-3">
                    <span
                        id="sort-label"
                        className="text-sm text-muted-foreground"
                    >
                        Sort by
                    </span>
                    <Select
                        value={sort}
                        onValueChange={(value: CourseListProps['sort']) =>
                            router.visit(
                                index({
                                    query: toQuery({ ...filters, sort: value }),
                                }),
                                { preserveScroll: true },
                            )
                        }
                    >
                        <SelectTrigger
                            aria-labelledby="sort-label sort"
                            id="sort"
                            className="w-44"
                        >
                            {/* Without the label here it stays empty until the script loads. */}
                            <SelectValue>
                                {
                                    sorts.find(({ value }) => value === sort)
                                        ?.label
                                }
                            </SelectValue>
                        </SelectTrigger>
                        <SelectContent>
                            {sorts.map(({ value, label }) => (
                                <SelectItem key={value} value={value}>
                                    {label}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            </div>

            {courses.data.length > 0 ? (
                <>
                    <h2 className="mt-8 text-sm text-muted-foreground">
                        {courses.total}{' '}
                        {courses.total === 1 ? 'course' : 'courses'}
                        {search && <> for &ldquo;{search}&rdquo;</>}
                    </h2>
                    <CourseCards courses={courses.data} className="mt-3" />
                </>
            ) : (
                <div className="mt-8 rounded-xl border border-dashed p-10 text-center">
                    <p className="font-medium">
                        {isFiltered
                            ? 'No courses match your search'
                            : 'No courses yet'}
                    </p>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {isFiltered
                            ? 'Try another word or price, or look at all courses.'
                            : 'New courses will appear here.'}
                    </p>
                    {isFiltered && (
                        <Button variant="outline" className="mt-4" asChild>
                            <Link href={index()}>Show all courses</Link>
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

function CourseCards({
    courses,
    className,
}: {
    courses: BrowseCourse[];
    className?: string;
}) {
    return (
        <ul
            className={cn(
                'grid gap-6 sm:grid-cols-2 lg:grid-cols-3',
                className,
            )}
        >
            {courses.map((course) => (
                <CourseListCard key={course.slug} course={course} />
            ))}
        </ul>
    );
}

const statusLabels: Partial<
    Record<NonNullable<CourseListItem['myStatus']>, string>
> = {
    pending_payment: 'Waiting for payment',
    payment_review: 'Checking payment',
    active: 'Enrolled',
    completed: 'Completed',
};

/**
 * The fee, or where the student is now if they already joined the course.
 */
export function FeeOrStatus({
    course,
    feeClassName,
}: {
    course: CourseListItem;
    /** Shows the fee as plain text instead of a badge. */
    feeClassName?: string;
}) {
    const label = course.myStatus && statusLabels[course.myStatus];

    if (label) {
        return (
            <Badge
                variant={
                    course.myStatus === 'completed' ? 'default' : 'secondary'
                }
            >
                {course.myStatus === 'completed' && <Check />}
                {label}
            </Badge>
        );
    }

    if (feeClassName) {
        return (
            <p className={cn('shrink-0 font-semibold', feeClassName)}>
                {formatFee(course.fee)}
            </p>
        );
    }

    return (
        <Badge variant={course.fee === 0 ? 'default' : 'secondary'}>
            {formatFee(course.fee)}
        </Badge>
    );
}

/** For example "20 learning hours · 2 weeks access". */
export function courseDetails(course: CourseListItem): string {
    return [
        course.learningHours && `${course.learningHours} learning hours`,
        course.durationWeeks && `${formatWeeks(course.durationWeeks)} access`,
    ]
        .filter(Boolean)
        .join(' · ');
}

/**
 * The learning outcomes (CLO) that the lecturer wrote.
 */
function Outcomes({ course }: { course: BrowseCourse }) {
    const more = course.outcomeCount - course.outcomes.length;

    if (course.outcomes.length === 0) {
        return null;
    }

    return (
        <div className="mt-2 border-t pt-4 text-sm">
            <h4 className="font-medium">What you will learn</h4>
            <ul className="mt-2 space-y-2">
                {course.outcomes.map((outcome) => (
                    <li key={outcome.id} className="flex gap-3">
                        <span className="shrink-0 font-medium text-primary tabular-nums">
                            {outcome.code}
                        </span>
                        <span className="line-clamp-2 min-w-0 text-muted-foreground">
                            {outcome.description}
                        </span>
                    </li>
                ))}
            </ul>
            {more > 0 && (
                <p className="mt-2 text-muted-foreground">and {more} more</p>
            )}
        </div>
    );
}

function CourseListCard({ course }: { course: BrowseCourse }) {
    return (
        <li className="group relative flex flex-col overflow-hidden rounded-xl border bg-card transition-shadow focus-within:ring-[3px] focus-within:ring-ring/50 hover:shadow-md">
            <CourseCover url={course.coverUrl} />
            <div className="flex flex-1 flex-col gap-2 p-5">
                <p className="text-xs text-muted-foreground">{course.code}</p>
                <h3 className="leading-snug font-semibold">
                    {/* The link covers the whole card. */}
                    <Link
                        href={show(course.slug)}
                        className="outline-none after:absolute after:inset-0"
                    >
                        {course.title}
                    </Link>
                </h3>
                <Outcomes course={course} />
                <div className="mt-auto flex items-end justify-between gap-3 pt-3">
                    <p className="text-xs text-muted-foreground">
                        {courseDetails(course)}
                    </p>
                    <FeeOrStatus course={course} />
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
