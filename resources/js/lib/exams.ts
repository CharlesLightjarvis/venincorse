import type {
    CourseAttendanceRecord,
    CourseEnrollment,
    CoursePaymentMethod,
    CourseSession,
} from '@/lib/course-cohorts';

/** A preparation session has everything a course session has (planning, call, homework), plus its kind. */
export type ExamSession = CourseSession & {
    kind: 'training' | 'mock';
    kind_label: string;
};

export type ExamCohort = {
    id: number;
    title: string;
    provider: string;
    provider_label: string;
    level: string;
    scope: string;
    scope_label: string;
    format: 'group' | 'solo';
    format_label: string;
    pace: string;
    pace_label: string;
    weekdays: number[];
    starts_at: string;
    ends_at: string;
    capacity: number;
    seats_left: number;
    is_bookable: boolean;
    price_cents: number;
    currency: string;
    is_published: boolean;
    has_started: boolean;
    cancelled_at: string | null;
    cancellation_reason?: string | null;
    sessions_count?: number;
    mock_sessions_count?: number;
    sessions?: ExamSession[];
    meeting_url?: string | null;
};

export type ExamEnrollment = {
    id: string;
    status: CourseEnrollment['status'];
    amount_cents: number;
    currency: string;
    goal: string;
    exam_date: string | null;
    created_at: string;
    paid_at: string | null;
    expires_at: string;
    withdrawal_ends_at: string;
    can_pay: boolean;
    has_receipt: boolean;
    payment_method: CoursePaymentMethod;
    payment_reference?: string | null;
    cohort: ExamCohort;
    refunded_cents: number;
    cancellation_reason: string | null;
    cancelled_at: string | null;
    student?: { name: string; email: string };
    can_cancel?: boolean;
    refundable_cents?: number;
    attendances?: CourseAttendanceRecord[];
};

export type ExamPackage = {
    provider: string;
    level: string;
    scope: string;
    format: 'group' | 'solo';
    price_cents: number;
    training_sessions: number;
    mock_sessions: number;
};

export type Option = { value: string; label: string };

const weekdayNames = [
    '',
    'lun.',
    'mar.',
    'mer.',
    'jeu.',
    'ven.',
    'sam.',
    'dim.',
];

/** "mar., jeu. · séances de 1 h 30" */
export function describePace(cohort: Pick<ExamCohort, 'weekdays'>): string {
    return `${cohort.weekdays.map((day) => weekdayNames[day]).join(', ')} · séances de 1 h 30`;
}

/** "Prochaine séance" for a student: the first session not yet over. */
export function nextExamSession(
    sessions: ExamSession[],
    now = Date.now(),
): ExamSession | undefined {
    return sessions.find(
        (session) =>
            !session.cancelled_at &&
            new Date(session.starts_at).getTime() +
                session.duration_minutes * 60_000 >
                now,
    );
}
