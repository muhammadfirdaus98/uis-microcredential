export function formatFee(fee: number): string {
    if (fee === 0) {
        return 'Free';
    }

    return `RM ${fee.toFixed(Number.isInteger(fee) ? 0 : 2)}`;
}

export function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('en-MY', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

export function formatWeeks(weeks: number): string {
    return `${weeks} ${weeks === 1 ? 'week' : 'weeks'}`;
}

export function formatDaysLeft(days: number): string {
    return days === 1 ? 'Last day' : `${days} days left`;
}

export function formatDateTime(date: string): string {
    return new Date(date).toLocaleString('en-MY', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

/**
 * Rounds down, so a score just below the pass mark never looks like a pass.
 */
export function formatScore(score: number): string {
    return `${Math.floor(score * 10) / 10}%`;
}
