import { http, router } from '@inertiajs/react';
import { useRef, useState } from 'react';

export type Answers = Record<number, number>;

/**
 * Saves the answers in the background. Each request sends all of them, one
 * request at a time, so a lost request is repaired by the next one.
 */
export function useSaveAnswers(url: string) {
    const [hasFailed, setHasFailed] = useState(false);
    const isSaving = useRef(false);
    const waiting = useRef<Answers | null>(null);

    const save = async (answers: Answers) => {
        if (isSaving.current) {
            waiting.current = answers;

            return;
        }

        isSaving.current = true;

        try {
            await http
                .getClient()
                .request({ method: 'put', url, data: { answers } });
            setHasFailed(false);
        } catch (error) {
            if (isClosed(error)) {
                // The attempt has ended, so the server now shows the result.
                router.reload();

                return;
            }

            setHasFailed(true);
        } finally {
            isSaving.current = false;
        }

        if (waiting.current) {
            const next = waiting.current;
            waiting.current = null;
            await save(next);
        }
    };

    return { save, hasFailed };
}

function isClosed(error: unknown): boolean {
    const status = (error as { response?: { status?: number } }).response
        ?.status;

    return status === 409 || status === 404;
}
