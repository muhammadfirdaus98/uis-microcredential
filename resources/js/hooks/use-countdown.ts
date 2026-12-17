import { useEffect, useEffectEvent, useState } from 'react';

/**
 * Counts down to the end of a quiz attempt. This is only for display: the
 * server decides when the time is up.
 */
export function useCountdown(
    key: string,
    seconds: number | null,
    onEnd: () => void,
): number | null {
    const [deadline] = useState(() => findDeadline(key, seconds));
    const [secondsLeft, setSecondsLeft] = useState(seconds);
    const handleEnd = useEffectEvent(onEnd);

    useEffect(() => {
        if (deadline === null) {
            return;
        }

        const tick = () => {
            const left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            setSecondsLeft(left);

            if (left === 0) {
                clearInterval(timer);
                handleEnd();
            }
        };
        const timer = setInterval(tick, 1000);

        return () => clearInterval(timer);
    }, [deadline]);

    return secondsLeft;
}

/**
 * The browser's back button shows an old copy of the page, with the old number
 * of seconds. Remember the first deadline so the clock never jumps back.
 */
function findDeadline(key: string, seconds: number | null): number | null {
    if (seconds === null) {
        return null;
    }

    const deadline = Date.now() + seconds * 1000;

    try {
        const saved = Number(sessionStorage.getItem(key));
        const earliest = saved > 0 ? Math.min(saved, deadline) : deadline;
        sessionStorage.setItem(key, String(earliest));

        return earliest;
    } catch {
        return deadline;
    }
}

export function formatCountdown(seconds: number): string {
    const pad = (value: number) => String(value).padStart(2, '0');
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);

    return hours > 0
        ? `${hours}:${pad(minutes)}:${pad(seconds % 60)}`
        : `${minutes}:${pad(seconds % 60)}`;
}
