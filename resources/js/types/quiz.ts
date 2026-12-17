export type QuizBlock =
    | 'no_questions'
    | 'already_passed'
    | 'no_attempts_left'
    | 'lessons_unfinished';

export type QuizSummary = {
    isFinalExam: boolean;
    questionCount: number;
    passMark: number;
    timeLimitMinutes: number | null;
    maxAttempts: number | null;
    block: QuizBlock | null;
    hasOpenAttempt: boolean;
    attempts: {
        id: number;
        attemptNo: number;
        submittedAt: string;
        score: number;
        passed: boolean;
    }[];
};

export type QuizQuestion = {
    id: number;
    question: string;
    marks: number;
    options: { id: number; text: string }[];
    chosenId: number | null;
};
