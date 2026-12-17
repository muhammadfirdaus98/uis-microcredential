import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

/** The name of the site is always written next to it, so it needs no alt text. */
export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            {...props}
            src="/images/uis-logo.png"
            alt=""
            className={cn('object-contain', className)}
        />
    );
}
