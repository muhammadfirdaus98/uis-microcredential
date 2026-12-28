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

export type CourseListItem = CourseCard & {
    /** Null when the student can enrol, and for visitors. */
    myStatus: EnrolmentSummary['status'] | null;
};

/** A course in "Browse courses". */
export type BrowseCourse = CourseListItem & {
    /** The first learning outcomes (CLO). */
    outcomes: { id: number; code: string; description: string }[];
    /** How many there are in total. */
    outcomeCount: number;
};

/** A course on the home page. */
export type HomeCourse = CourseListItem & {
    /** The start of the description. Empty when there is none. */
    summary: string;
};

export type CourseListProps = {
    courses: {
        data: BrowseCourse[];
        total: number;
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    search: string;
    price: 'all' | 'free' | 'paid';
    sort: 'title' | 'newest' | 'fee';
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

/** A topic on the public course page. */
export type TopicDetails = Topic & {
    /** Clean HTML. Null when the lecturer wrote none. */
    intro: string | null;
    /** Null unless every topic has a picture. */
    imageUrl: string | null;
};

export type CourseDetails = CourseCard & {
    description: string | null;
    isFree: boolean;
    acceptsEnrolments: boolean;
    canBeJoined: boolean;
    outcomes: { id: number; description: string }[];
    lecturers: { name: string; isCoordinator: boolean }[];
    topics: TopicDetails[];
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
