import { useId } from 'react';
import { cn } from '@/lib/utils';

/**
 * The drawings of the home page. They are pictures, so their colours stay the
 * same in dark mode. None of them has a meaning for screen readers.
 */
const colors = {
    dark: '#003d22',
    green: '#005430',
    soft: '#b9d3c5',
    pale: '#e3efe8',
    yellow: '#ffca00',
    red: '#d3222f',
    white: '#ffffff',
};

/** The eight-point star: two squares, one turned by 45 degrees. */
function Star({
    x = 0,
    y = 0,
    size,
    fill,
}: {
    x?: number;
    y?: number;
    /** From the centre to the side of a square. */
    size: number;
    fill: string;
}) {
    const square = {
        x: -size,
        y: -size,
        width: size * 2,
        height: size * 2,
    };

    return (
        <g transform={`translate(${x} ${y})`} fill={fill}>
            <rect {...square} />
            <rect {...square} transform="rotate(45)" />
        </g>
    );
}

export function StarShape({
    className,
    color = 'green',
}: {
    className?: string;
    /** Current is the text colour, so it can change in dark mode. */
    color?: 'green' | 'dark' | 'current';
}) {
    return (
        <svg viewBox="-34 -34 68 68" aria-hidden className={className}>
            <Star
                size={23}
                fill={color === 'current' ? 'currentColor' : colors[color]}
            />
        </svg>
    );
}

export function QuarterCircle({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 96 96" aria-hidden className={className}>
            <path d="M0 96V0a96 96 0 0 1 96 96z" fill={colors.yellow} />
        </svg>
    );
}

/** Star outlines behind a whole section. The section must be `relative`. */
export function StarPattern({ className }: { className?: string }) {
    const id = useId();

    return (
        <svg
            aria-hidden
            className={cn(
                'pointer-events-none absolute inset-0 size-full',
                className,
            )}
        >
            <defs>
                <pattern
                    id={id}
                    width="112"
                    height="112"
                    patternUnits="userSpaceOnUse"
                >
                    <g fill="none" stroke="currentColor" strokeWidth="1.5">
                        <rect x="34" y="34" width="44" height="44" />
                        <rect
                            x="34"
                            y="34"
                            width="44"
                            height="44"
                            transform="rotate(45 56 56)"
                        />
                        <path d="M0 56h24.9M87.1 56H112M56 0v24.9M56 87.1V112" />
                    </g>
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill={`url(#${id})`} />
        </svg>
    );
}

const tiles = {
    play: (
        <>
            <rect width="96" height="96" fill={colors.green} />
            <path d="M36 27v42l36-21z" fill={colors.white} />
        </>
    ),
    clock: (
        <>
            <rect width="96" height="96" fill={colors.yellow} />
            <circle
                cx="48"
                cy="48"
                r="30"
                fill={colors.white}
                stroke={colors.dark}
                strokeWidth="8"
            />
            <path
                d="M48 31v18l12 9"
                fill="none"
                stroke={colors.dark}
                strokeWidth="7"
            />
        </>
    ),
    book: (
        <>
            <rect width="96" height="96" fill={colors.white} />
            <path
                d="M48 30C38 22 26 21 14 23v46c12-2 24-1 34 7z"
                fill={colors.green}
            />
            <path
                d="M48 30c10-8 22-9 34-7v46c-12-2-24-1-34 7z"
                fill={colors.dark}
            />
        </>
    ),
    check: (
        <>
            <rect width="96" height="96" fill={colors.yellow} />
            <path
                d="M25 50l16 16 31-34"
                fill="none"
                stroke={colors.dark}
                strokeWidth="11"
            />
        </>
    ),
};

export function Tile({
    name,
    className,
}: {
    name: keyof typeof tiles;
    className?: string;
}) {
    return (
        <svg viewBox="0 0 96 96" aria-hidden className={className}>
            {tiles[name]}
        </svg>
    );
}

const stepPictures = {
    choose: (
        <>
            <rect width="320" height="160" fill={colors.pale} />
            <rect x="58" y="44" width="92" height="116" fill={colors.soft} />
            <rect x="170" y="44" width="92" height="116" fill={colors.soft} />
            <rect x="104" y="24" width="112" height="136" fill={colors.white} />
            <rect x="104" y="24" width="112" height="66" fill={colors.green} />
            <Star x={160} y={57} size={16} fill={colors.yellow} />
            <rect x="118" y="104" width="84" height="8" fill={colors.dark} />
            <rect x="118" y="120" width="56" height="8" fill={colors.soft} />
            <path
                d="M206 108l34 14-14 6-6 14z"
                fill={colors.dark}
                stroke={colors.white}
                strokeWidth="3"
            />
        </>
    ),
    pay: (
        <>
            <rect width="320" height="160" fill={colors.yellow} />
            <path d="M320 160v-64a64 64 0 0 0-64 64z" fill={colors.dark} />
            <path
                d="M108 22h104v118l-13-10-13 10-13-10-13 10-13-10-13 10-13-10-13 10z"
                fill={colors.white}
            />
            <rect x="124" y="40" width="40" height="8" fill={colors.dark} />
            <rect x="124" y="60" width="72" height="6" fill={colors.soft} />
            <rect x="124" y="74" width="72" height="6" fill={colors.soft} />
            <rect x="124" y="94" width="30" height="10" fill={colors.green} />
            <circle cx="216" cy="104" r="27" fill={colors.green} />
            <path
                d="M204 104l9 9 16-18"
                fill="none"
                stroke={colors.white}
                strokeWidth="6"
            />
        </>
    ),
    learn: (
        <>
            <rect width="320" height="160" fill={colors.soft} />
            <path d="M320 0v60a60 60 0 0 1-60-60z" fill={colors.yellow} />
            <rect x="76" y="26" width="168" height="102" fill={colors.dark} />
            <rect x="86" y="36" width="148" height="82" fill={colors.white} />
            <rect x="58" y="128" width="204" height="12" fill={colors.green} />
            <circle cx="160" cy="70" r="21" fill={colors.green} />
            <path d="M154 59v22l18-11z" fill={colors.white} />
            <rect x="98" y="102" width="124" height="6" fill={colors.pale} />
            <rect x="98" y="102" width="50" height="6" fill={colors.red} />
        </>
    ),
};

export function StepPicture({
    name,
    className,
}: {
    name: keyof typeof stepPictures;
    className?: string;
}) {
    return (
        <svg viewBox="0 0 320 160" aria-hidden className={className}>
            {stepPictures[name]}
        </svg>
    );
}

/** From one step down to the next. */
export function StepArrow({
    className,
    style,
}: {
    className?: string;
    style?: React.CSSProperties;
}) {
    return (
        <svg
            viewBox="0 0 74 70"
            aria-hidden
            fill="none"
            stroke={colors.yellow}
            strokeWidth="3"
            className={className}
            style={style}
        >
            <path d="M4 10c26-10 52 2 50 40" strokeDasharray="7 6" />
            <path d="M43 42l11 14 11-14" />
        </svg>
    );
}

export function CheckPicture({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 384 288"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden
            className={className}
        >
            <rect width="384" height="288" fill={colors.green} />
            <path d="M0 288V96a192 192 0 0 1 192 192z" fill={colors.dark} />
            <path d="M384 0v112A112 112 0 0 1 272 0z" fill={colors.red} />
            <rect x="104" y="50" width="150" height="188" fill={colors.white} />
            <rect x="122" y="70" width="70" height="10" fill={colors.dark} />
            <rect x="122" y="92" width="114" height="7" fill={colors.soft} />
            <rect x="122" y="108" width="114" height="7" fill={colors.soft} />
            <rect x="122" y="124" width="80" height="7" fill={colors.soft} />
            <Star x={150} y={190} size={17} fill={colors.yellow} />
            <circle
                cx="236"
                cy="168"
                r="50"
                fill={colors.pale}
                stroke={colors.dark}
                strokeWidth="13"
            />
            <path d="M272 206l48 48" stroke={colors.dark} strokeWidth="20" />
            <path
                d="M213 168l16 16 30-33"
                fill="none"
                stroke={colors.green}
                strokeWidth="11"
            />
        </svg>
    );
}

export function QuestionsPicture({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 264 212" aria-hidden className={className}>
            <path d="M0 0h168v116H62l-34 32v-32H0z" fill={colors.green} />
            <path
                d="M64 45a20 20 0 1 1 29 18c-7 4-9 7-9 14"
                fill="none"
                stroke={colors.white}
                strokeWidth="10"
            />
            <rect x="78.5" y="86" width="11" height="11" fill={colors.white} />
            <path
                d="M112 84h152v96h-28v32l-34-32h-90z"
                className="stroke-background"
                fill={colors.yellow}
                strokeWidth="8"
            />
            <rect x="136" y="110" width="104" height="9" fill={colors.dark} />
            <rect x="136" y="128" width="104" height="9" fill={colors.dark} />
            <rect x="136" y="146" width="62" height="9" fill={colors.dark} />
        </svg>
    );
}
