/**
 * The space around the course pages inside the student area.
 */
export default function CourseLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    return <div className="w-full max-w-7xl p-4 md:p-6">{children}</div>;
}
