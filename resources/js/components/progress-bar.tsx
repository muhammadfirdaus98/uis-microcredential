export function ProgressBar({ value }: { value: number }) {
    return (
        <div className="flex items-center gap-3">
            <div
                role="progressbar"
                aria-label="Course progress"
                aria-valuenow={value}
                aria-valuemin={0}
                aria-valuemax={100}
                className="h-2 flex-1 overflow-hidden rounded-full bg-secondary"
            >
                <div
                    className="h-full rounded-full bg-primary transition-[width]"
                    style={{ width: `${value}%` }}
                />
            </div>
            <span className="text-xs text-muted-foreground tabular-nums">
                {value}%
            </span>
        </div>
    );
}
