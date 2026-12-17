import { GraduationCap } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * The cover image, or a plain block when the course has none.
 * The title is always written next to it, so the image needs no alt text.
 */
export function CourseCover({
    url,
    className,
}: {
    url: string | null;
    className?: string;
}) {
    if (url) {
        return (
            <img
                src={url}
                alt=""
                className={cn('aspect-video w-full object-cover', className)}
            />
        );
    }

    return (
        <div
            className={cn(
                'flex aspect-video w-full items-center justify-center bg-muted text-muted-foreground/50',
                className,
            )}
        >
            <GraduationCap className="size-10" strokeWidth={1.5} />
        </div>
    );
}
