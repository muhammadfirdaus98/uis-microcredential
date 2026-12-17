export type LessonType = 'video' | 'pdf' | 'reading' | 'quiz';

export type CertificateNameInfo = {
    current: string | null;
    canEdit: boolean;
    requested: string | null;
    rejectReason: string | null;
};

export type CourseCard = {
    slug: string;
    code: string;
    title: string;
    coverUrl: string | null;
    fee: number;
    durationWeeks: number | null;
    learningHours: number | null;
};

export type Lesson = {
    id: number;
    title: string;
    type: LessonType;
    completed: boolean;
};

/**
 * Lessons under one sub-section heading. The title is null for lessons that
 * come before the first heading.
 */
export type LessonGroup<T extends Lesson = Lesson> = {
    title: string | null;
    lessons: T[];
};

export type Topic<T extends Lesson = Lesson> = {
    id: number;
    title: string;
    groups: LessonGroup<T>[];
};

export type CourseDetails = CourseCard & {
    description: string | null;
    isFree: boolean;
    acceptsEnrolments: boolean;
    canBeJoined: boolean;
    outcomes: { id: number; description: string }[];
    lecturers: { name: string; isCoordinator: boolean }[];
    topics: Topic[];
};

export type EnrolmentSummary = {
    status:
        | 'pending_payment'
        | 'payment_review'
        | 'active'
        | 'completed'
        | 'expired'
        | 'cancelled';
    hasAccess: boolean;
    accessUntil: string | null;
    /** Only while the student can still finish the course. */
    daysLeft: number | null;
};
