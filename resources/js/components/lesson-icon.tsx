import { FileDown, FileText, ListChecks, SquarePlay } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { LessonType } from '@/types';

const icons: Record<LessonType, LucideIcon> = {
    video: SquarePlay,
    pdf: FileDown,
    reading: FileText,
    quiz: ListChecks,
};

export const lessonLabels: Record<LessonType, string> = {
    video: 'Video',
    pdf: 'Notes (PDF)',
    reading: 'Notes',
    quiz: 'Quiz',
};

export function LessonIcon({
    type,
    className,
}: {
    type: LessonType;
    className?: string;
}) {
    const Icon = icons[type];

    return <Icon className={className} aria-label={lessonLabels[type]} />;
}
