import { useEffect, useRef } from 'react';

/**
 * Plays an animation once, when the visitor scrolls to the element.
 *
 * It sets data-reveal="waiting" and then "shown". Hide things only with
 * "waiting", so everything stays visible when this does not run, when the
 * element is already on the screen, or when the visitor wants less motion.
 */
export function useReveal<T extends HTMLElement>(amount = 0.3) {
    const ref = useRef<T>(null);

    useEffect(() => {
        const element = ref.current;

        if (
            !element ||
            !('IntersectionObserver' in window) ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
            element.getBoundingClientRect().top < window.innerHeight
        ) {
            return;
        }

        element.dataset.reveal = 'waiting';

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    element.dataset.reveal = 'shown';
                    observer.disconnect();
                }
            },
            { threshold: amount },
        );

        observer.observe(element);

        return () => {
            observer.disconnect();
            delete element.dataset.reveal;
        };
    }, [amount]);

    return ref;
}
