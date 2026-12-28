import { Head, usePage } from '@inertiajs/react';
import { CourseList } from '@/components/course-list';
import Heading from '@/components/heading';
import { index } from '@/routes/courses';
import type { CourseListProps } from '@/types';

export default function BrowseCourses(props: CourseListProps) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Browse courses">
                <meta
                    name="description"
                    content="All short online courses from Universiti Islam Selangor, with their fee and learning hours."
                />
            </Head>

            {auth.user ? (
                <Heading title="Browse courses" />
            ) : (
                <div className="mb-8 max-w-2xl space-y-2">
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Browse courses
                    </h1>
                    <p className="text-muted-foreground">
                        Look around freely. You only need an account when you
                        enrol.
                    </p>
                </div>
            )}

            <CourseList {...props} />
        </>
    );
}

BrowseCourses.layout = {
    breadcrumbs: [{ title: 'Browse courses', href: index() }],
};
