import { GraduationCap } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * The cover image, or a plain block when the course has none.
 * In a card with the class `group`, the image grows a little on hover.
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
            <div
                className={cn(
                    'relative aspect-video w-full shrink-0 overflow-hidden',
                    className,
                )}
            >
                <img
                    src={url}
                    alt=""
                    className="absolute inset-0 size-full object-cover transition-transform duration-300 ease-out motion-safe:group-hover:scale-[1.04]"
                />
            </div>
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
