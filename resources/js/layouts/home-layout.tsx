import PublicLayout from '@/layouts/public-layout';

/**
 * The public layout with sections as wide as the screen.
 */
export default function HomeLayout({
    children,
}: {
    children: React.ReactNode;
}) {
    return <PublicLayout fullWidth>{children}</PublicLayout>;
}
