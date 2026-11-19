import {
    type CourseAttendanceRecord,
    type CourseEnrollment,
    type CoursePaymentMethod,
    type CourseSession,
    formatCoursePrice,
} from '@/lib/course-cohorts';

/** A workshop session has everything a course session has: planning, call, summary and homework. */
export type WorkshopSession = CourseSession;

export type WorkshopCohort = {
    id: number;
    title: string;
    theme: string;
    theme_label: string;
    level: string;
    format: 'group' | 'solo';
    format_label: string;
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
    sessions?: WorkshopSession[];
    meeting_url?: string | null;
};

export type WorkshopEnrollment = {
    id: string;
    status: CourseEnrollment['status'];
    amount_cents: number;
    currency: string;
    goal: string;
    created_at: string;
    paid_at: string | null;
    expires_at: string;
    withdrawal_ends_at: string;
    can_pay: boolean;
    has_receipt: boolean;
    payment_method: CoursePaymentMethod;
    payment_reference?: string | null;
    cohort: WorkshopCohort;
    refunded_cents: number;
    cancellation_reason: string | null;
    cancelled_at: string | null;
    student?: { name: string; email: string };
    can_cancel?: boolean;
    refundable_cents?: number;
    attendances?: CourseAttendanceRecord[];
};

/** A grammar pack has a fixed number of sessions and a pack price; a practice workshop is priced per session. */
export type WorkshopPackage = {
    theme: string;
    level: string;
    format: 'group' | 'solo';
    fixed_sessions: number | null;
    price_cents: number;
    duration_minutes: number;
};

export type Option = { value: string; label: string };

/** Same rule as the server: a grammar pack has its fixed price, a practice workshop its price per session. */
export function workshopPriceCents(
    pack: WorkshopPackage,
    sessions: number,
): number {
    return pack.fixed_sessions === null
        ? pack.price_cents * sessions
        : pack.price_cents;
}

const weekdayNames = [
    'dimanche',
    'lundi',
    'mardi',
    'mercredi',
    'jeudi',
    'vendredi',
    'samedi',
];

/** "1 h 30" */
export function formatDuration(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    return hours === 0
        ? `${rest} min`
        : `${hours} h${rest ? ` ${String(rest).padStart(2, '0')}` : ''}`;
}

/** "4 séances · le mardi · 1 h 30" */
export function describeSeries(
    cohort: Pick<WorkshopCohort, 'starts_at' | 'sessions' | 'sessions_count'>,
    timezone?: string,
): string {
    const count = cohort.sessions_count ?? cohort.sessions?.length ?? 0;
    const weekday = new Intl.DateTimeFormat('fr-FR', {
        weekday: 'long',
        timeZone: timezone,
    }).format(new Date(cohort.starts_at));
    const duration = cohort.sessions?.[0]?.duration_minutes;

    return [
        `${count} séance${count > 1 ? 's' : ''}`,
        `le ${weekday || weekdayNames[new Date(cohort.starts_at).getDay()]}`,
        duration ? formatDuration(duration) : null,
    ]
        .filter(Boolean)
        .join(' · ');
}

/** "4 séances · 120 €" for a grammar pack, "30 € la séance" for a practice workshop. */
export function describePackagePrice(
    pack: Pick<WorkshopPackage, 'fixed_sessions' | 'price_cents'>,
    currency = 'EUR',
): string {
    const price = formatCoursePrice(pack.price_cents, currency);

    return pack.fixed_sessions
        ? `${pack.fixed_sessions} séance${pack.fixed_sessions > 1 ? 's' : ''} · ${price}`
        : `${price} la séance`;
}

/** "Prochaine séance" for a student: the first session not yet over. */
export function nextWorkshopSession(
    sessions: WorkshopSession[],
    now = Date.now(),
): WorkshopSession | undefined {
    return sessions.find(
        (session) =>
            !session.cancelled_at &&
            new Date(session.starts_at).getTime() +
                session.duration_minutes * 60_000 >
                now,
    );
}
