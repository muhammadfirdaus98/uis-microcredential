import { Link } from '@inertiajs/react';
import { StarShape } from '@/components/home-art';
import { CourseCover } from '@/components/course-cover';
import { courseDetails, FeeOrStatus } from '@/components/course-list';
import { cn } from '@/lib/utils';
import { show } from '@/routes/courses';
import type { HomeCourse } from '@/types';

type Outcome = { id: number; description: string };

const cardClass =
    'group relative overflow-hidden rounded-xl border bg-card transition-shadow focus-within:ring-[3px] focus-within:ring-ring/50 hover:shadow-md';

/**
 * The courses on the home page: the first one large, the others small below it.
 */
export function HomeCourses({
    courses: [featured, ...others],
    featuredLecturers,
    featuredOutcomes,
}: {
    courses: HomeCourse[];
    featuredLecturers: string[];
    featuredOutcomes: Outcome[];
}) {
    return (
        <div className="mt-8 grid gap-6">
            {featured && (
                <FeaturedCourse
                    course={featured}
                    lecturers={featuredLecturers}
                    outcomes={featuredOutcomes}
                />
            )}
            {others.length > 0 && (
                <ul
                    className={cn(
                        'grid gap-6',
                        others.length > 1 && 'sm:grid-cols-2',
                        others.length > 2 && 'lg:grid-cols-3',
                    )}
                >
                    {others.map((course) => (
                        <SmallCourse
                            key={course.slug}
                            course={course}
                            alone={others.length === 1}
                        />
                    ))}
                </ul>
            )}
        </div>
    );
}

function FeaturedCourse({
    course,
    lecturers,
    outcomes,
}: {
    course: HomeCourse;
    lecturers: string[];
    outcomes: Outcome[];
}) {
    return (
        <article
            className={cn(
                cardClass,
                'grid lg:grid-cols-[minmax(0,11fr)_minmax(0,9fr)]',
            )}
        >
            <CourseCover url={course.coverUrl} className="aspect-7/5 h-full" />
            <div className="flex flex-col justify-center p-6 sm:p-9">
                <h3 className="text-2xl leading-tight font-semibold tracking-tight text-balance sm:text-3xl">
                    <CourseLink course={course} />
                </h3>
                {outcomes.length > 0 ? (
                    <>
                        <p className="mt-4 font-semibold">
                            After this course you can
                        </p>
                        <ul className="mt-2.5 space-y-2 text-muted-foreground">
                            {outcomes.map((outcome) => (
                                <li key={outcome.id} className="flex gap-3">
                                    <StarShape
                                        color="current"
                                        className="mt-0.5 size-5 shrink-0 text-primary"
                                    />
                                    <span className="line-clamp-2 min-w-0">
                                        {outcome.description}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </>
                ) : (
                    course.summary && (
                        <p className="mt-3.5 text-pretty text-muted-foreground">
                            {course.summary}
                        </p>
                    )
                )}
                {lecturers.length > 0 && (
                    <div className="mt-5 text-sm">
                        <p className="text-muted-foreground">Taught by</p>
                        <p className="mt-0.5 font-medium">
                            {lecturers.join(', ')}
                        </p>
                    </div>
                )}
                <div className="mt-7 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-t pt-5">
                    <p className="text-sm text-muted-foreground">
                        {courseDetails(course)}
                    </p>
                    <FeeOrStatus course={course} feeClassName="text-2xl" />
                </div>
            </div>
        </article>
    );
}

function SmallCourse({
    course,
    alone,
}: {
    course: HomeCourse;
    /** Lies on its side to fill the row. */
    alone: boolean;
}) {
    return (
        <li className={cn(cardClass, 'flex flex-col', alone && 'sm:flex-row')}>
            <CourseCover
                url={course.coverUrl}
                className={cn('aspect-3/2', alone && 'sm:w-2/5 lg:w-1/3')}
            />
            <div className={cn('flex flex-1 flex-col p-5', alone && 'sm:p-8')}>
                <h3 className="text-lg leading-snug font-semibold">
                    <CourseLink course={course} />
                </h3>
                {course.summary && (
                    <p className="mt-2 line-clamp-2 text-sm text-muted-foreground">
                        {course.summary}
                    </p>
                )}
                <div className="mt-auto flex items-center justify-between gap-3 pt-5">
                    <p className="text-sm text-muted-foreground">
                        {courseDetails(course)}
                    </p>
                    <FeeOrStatus course={course} feeClassName="text-base" />
                </div>
            </div>
        </li>
    );
}

/** The link covers the whole card. */
function CourseLink({ course }: { course: HomeCourse }) {
    return (
        <Link
            href={show(course.slug)}
            className="outline-none after:absolute after:inset-0"
        >
            {course.title}
        </Link>
    );
}
