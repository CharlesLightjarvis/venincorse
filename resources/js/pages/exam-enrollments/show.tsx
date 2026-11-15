import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import {
    BookOpen,
    CalendarDays,
    ClipboardCheck,
    Clock,
    CreditCard,
    GraduationCap,
    Grid,
    Notebook,
    ReceiptText,
    Target,
    Video,
} from 'reicon-react';
import { CoursePlanningCalendar } from '@/components/course-planning-calendar';
import { StudentAttendanceTable } from '@/components/student-attendance-table';
import { TrialInfoCard } from '@/components/trial-info-card';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useUserTimezone } from '@/hooks/use-browser-timezone';
import {
    enrollmentStatusLabels,
    enrollmentStatusVariant,
    formatCoursePrice,
    paymentMethodLabels,
} from '@/lib/course-cohorts';
import {
    describePace,
    nextExamSession,
    type ExamEnrollment,
} from '@/lib/exams';
import { contact } from '@/routes';
import { checkout, create, index, show } from '@/routes/exam-enrollments';
import { show as showManual } from '@/routes/exam-manuals';
import { show as showReceipt } from '@/routes/exam-receipts';
import { sales } from '@/routes/legal';
import { SessionNotesGrid } from '@/pages/course-enrollments/partials/session-notes-grid';

type ExamManual = { id: number; type: 'uebungsbuch' | 'modelltest' };

const manualLabels: Record<ExamManual['type'], string> = {
    uebungsbuch: 'Übungsbuch',
    modelltest: 'Modelltests',
};

export default function ShowExamEnrollment({
    enrollment,
    manuals,
}: {
    enrollment: ExamEnrollment;
    manuals: ExamManual[];
}) {
    const timezone = useUserTimezone();
    const [paying, setPaying] = useState(false);
    const cohort = enrollment.cohort;
    const sessions = cohort.sessions ?? [];
    const now = Date.now();
    const next = nextExamSession(sessions, now);
    const done = sessions.filter(
        (session) =>
            !session.cancelled_at &&
            new Date(session.starts_at).getTime() +
                session.duration_minutes * 60_000 <=
                now,
    ).length;
    const mocks = sessions.filter(
        (session) => session.kind === 'mock' && !session.cancelled_at,
    );
    const startedSessions = sessions
        .filter(
            (session) =>
                !session.cancelled_at &&
                new Date(session.starts_at).getTime() <= now,
        )
        .sort(
            (left, right) =>
                new Date(right.starts_at).getTime() -
                new Date(left.starts_at).getTime(),
        );
    const sessionsWithNotes = startedSessions.filter(
        (session) => session.summary || session.homework,
    );
    const attendanceBySession = new Map(
        (enrollment.attendances ?? []).map((attendance) => [
            attendance.session_id,
            attendance.status,
        ]),
    );
    const confirmed = enrollment.status === 'confirmed';
    const canJoin =
        confirmed &&
        !cohort.cancelled_at &&
        new Date(cohort.ends_at).getTime() > now;
    const nextMeetingUrl = next
        ? (next.meeting_url ?? cohort.meeting_url ?? null)
        : null;
    const withdrawalOpen =
        new Date(enrollment.withdrawal_ends_at).getTime() > now;
    const format = (value: string, options: Intl.DateTimeFormatOptions) =>
        new Intl.DateTimeFormat('fr-FR', {
            timeZone: timezone,
            ...options,
        }).format(new Date(value));
    const examDate = enrollment.exam_date
        ? new Date(`${enrollment.exam_date}T00:00:00`)
        : null;
    const daysToExam = examDate
        ? Math.ceil((examDate.getTime() - now) / 86_400_000)
        : null;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Mes examens', href: index() },
            {
                title: `${cohort.provider_label} ${cohort.level.toUpperCase()}`,
                href: show(enrollment.id),
            },
        ],
    });

    return (
        <div className="flex h-full flex-1 flex-col gap-6 p-4">
            <Head
                title={`Prépa ${cohort.provider_label} ${cohort.level.toUpperCase()}`}
            />
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-3xl font-semibold">
                            {cohort.provider_label} {cohort.level.toUpperCase()}
                        </h1>
                        <Badge
                            variant={enrollmentStatusVariant[enrollment.status]}
                        >
                            {enrollmentStatusLabels[enrollment.status]}
                        </Badge>
                    </div>
                    <p className="mt-3 text-muted-foreground">
                        {cohort.scope_label} · {cohort.format_label} ·{' '}
                        {cohort.pace_label}
                    </p>
                </div>
                {canJoin && next && nextMeetingUrl && (
                    <div className="flex flex-col items-start gap-2 sm:items-end">
                        <Button asChild>
                            <a
                                href={nextMeetingUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <Video data-icon="inline-start" />
                                {new Date(next.starts_at).getTime() <= now
                                    ? 'Rejoindre la séance en cours'
                                    : next.kind === 'mock'
                                      ? 'Rejoindre l’examen blanc'
                                      : 'Rejoindre la prochaine séance'}
                            </a>
                        </Button>
                        <p className="text-sm text-muted-foreground">
                            Séance {next.position} ·{' '}
                            {format(next.starts_at, {
                                dateStyle: 'long',
                                timeStyle: 'short',
                            })}
                        </p>
                    </div>
                )}
            </div>

            {enrollment.can_pay && (
                <Alert>
                    <CreditCard aria-hidden="true" />
                    <AlertTitle>Paiement en attente</AlertTitle>
                    <AlertDescription>
                        <p>
                            Ta place est réservée jusqu’à{' '}
                            {format(enrollment.expires_at, {
                                timeStyle: 'short',
                            })}
                            . Passé ce délai, elle est libérée.
                        </p>
                        <Button
                            size="sm"
                            className="mt-3"
                            disabled={paying}
                            onClick={() =>
                                router.post(
                                    checkout.url(enrollment.id),
                                    {},
                                    {
                                        onStart: () => setPaying(true),
                                        onFinish: () => setPaying(false),
                                    },
                                )
                            }
                        >
                            {paying && <Spinner data-icon="inline-start" />}
                            Reprendre le paiement
                        </Button>
                    </AlertDescription>
                </Alert>
            )}
            {enrollment.status === 'processing' && (
                <Alert>
                    <AlertDescription>
                        Ton paiement est en cours de vérification par ta banque.
                        Ne règle pas une deuxième fois : ton inscription sera
                        confirmée automatiquement.
                    </AlertDescription>
                </Alert>
            )}
            {enrollment.status === 'payment_review' && (
                <Alert>
                    <AlertDescription>
                        Ton paiement est bien reçu et demande une vérification
                        de notre part. Nous revenons vers toi très vite.
                    </AlertDescription>
                </Alert>
            )}
            {enrollment.status === 'cancelled' && (
                <Alert>
                    <AlertTitle>Inscription annulée</AlertTitle>
                    <AlertDescription>
                        {enrollment.cancellation_reason}{' '}
                        {enrollment.refunded_cents > 0
                            ? `Remboursement : ${formatCoursePrice(enrollment.refunded_cents, enrollment.currency)}, sous quelques jours selon ta banque.`
                            : 'Aucun remboursement.'}
                    </AlertDescription>
                </Alert>
            )}
            {enrollment.status === 'refunded' && (
                <Alert>
                    <AlertDescription>
                        Ton paiement a été remboursé intégralement : le groupe
                        n’avait plus de place.{' '}
                        <Link
                            href={create({
                                query: {
                                    provider: cohort.provider,
                                    level: cohort.level,
                                },
                            })}
                            className="font-medium text-primary underline underline-offset-4"
                        >
                            Choisir un autre groupe
                        </Link>
                    </AlertDescription>
                </Alert>
            )}
            {cohort.cancelled_at && enrollment.status !== 'cancelled' && (
                <Alert variant="destructive">
                    <AlertTitle>Groupe annulé</AlertTitle>
                    <AlertDescription>
                        Ton professeur a annulé ce groupe
                        {cohort.cancellation_reason
                            ? ` : ${cohort.cancellation_reason}`
                            : '.'}{' '}
                        Les séances à venir n’ont pas lieu.
                    </AlertDescription>
                </Alert>
            )}

            <Tabs defaultValue="overview" className="gap-6">
                <TabsList
                    aria-label="Sections de la préparation"
                    className="grid h-auto w-full grid-cols-2 gap-1 p-1 sm:grid-cols-3 lg:grid-cols-6"
                >
                    <TabsTrigger
                        value="overview"
                        className="h-auto min-h-9 py-2"
                    >
                        <Grid aria-hidden="true" />
                        Vue d’ensemble
                    </TabsTrigger>
                    <TabsTrigger
                        value="payment"
                        className="h-auto min-h-9 py-2"
                    >
                        <CreditCard aria-hidden="true" />
                        Paiement
                    </TabsTrigger>
                    <TabsTrigger
                        value="attendance"
                        className="h-auto min-h-9 py-2"
                    >
                        <ClipboardCheck aria-hidden="true" />
                        Présences
                    </TabsTrigger>
                    <TabsTrigger
                        value="manuals"
                        className="h-auto min-h-9 py-2"
                    >
                        <BookOpen aria-hidden="true" />
                        Manuels
                    </TabsTrigger>
                    <TabsTrigger
                        value="planning"
                        className="h-auto min-h-9 py-2"
                    >
                        <CalendarDays aria-hidden="true" />
                        Planning
                    </TabsTrigger>
                    <TabsTrigger
                        value="homework"
                        className="h-auto min-h-9 py-2"
                    >
                        <Notebook aria-hidden="true" />
                        Devoirs
                        {sessionsWithNotes.length > 0 && (
                            <Badge variant="secondary">
                                {sessionsWithNotes.length}
                            </Badge>
                        )}
                    </TabsTrigger>
                </TabsList>

                <TabsContent value="overview" className="flex flex-col gap-6">
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <TrialInfoCard
                            icon={CalendarDays}
                            label="Dates"
                            value={`Du ${format(cohort.starts_at, { day: 'numeric', month: 'short' })}`}
                            caption={`Au ${format(cohort.ends_at, { day: 'numeric', month: 'long', year: 'numeric' })}`}
                        />
                        <TrialInfoCard
                            icon={Clock}
                            label="Horaires"
                            value={format(cohort.starts_at, {
                                timeStyle: 'short',
                            })}
                            caption={`${describePace(cohort)} (${timezone})`}
                        />
                        <TrialInfoCard
                            icon={GraduationCap}
                            label="Séances"
                            value={`${done} / ${sessions.filter((session) => !session.cancelled_at).length}`}
                            caption={`Dont ${mocks.length} examen${mocks.length > 1 ? 's' : ''} blanc${mocks.length > 1 ? 's' : ''}`}
                        />
                        <TrialInfoCard
                            icon={Target}
                            label="Ton examen"
                            value={
                                examDate
                                    ? new Intl.DateTimeFormat('fr-FR', {
                                          day: 'numeric',
                                          month: 'short',
                                      }).format(examDate)
                                    : 'Date non indiquée'
                            }
                            caption={
                                daysToExam !== null && daysToExam > 0
                                    ? `Dans ${daysToExam} jour${daysToExam > 1 ? 's' : ''}`
                                    : 'Inscription officielle non incluse'
                            }
                        />
                    </div>
                    {mocks.length > 0 && (
                        <section className="flex flex-col gap-3 rounded-lg border border-border p-5">
                            <h2 className="font-semibold">
                                Tes examens blancs
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                En conditions réelles, au format{' '}
                                {cohort.provider_label}, puis corrigés par ton
                                professeur.
                            </p>
                            <ul className="flex flex-col gap-2 text-sm">
                                {mocks.map((session) => (
                                    <li
                                        key={session.id}
                                        className="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <span className="font-medium">
                                            Séance {session.position}
                                        </span>
                                        <span className="inline-block text-muted-foreground first-letter:uppercase">
                                            {format(session.starts_at, {
                                                weekday: 'long',
                                                day: 'numeric',
                                                month: 'long',
                                                hour: '2-digit',
                                                minute: '2-digit',
                                            })}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                    {canJoin && next && !nextMeetingUrl && (
                        <p className="text-sm text-muted-foreground">
                            Ton professeur ajoutera le lien de visio avant les
                            séances.
                        </p>
                    )}
                </TabsContent>

                <TabsContent value="payment" className="flex flex-col gap-6">
                    <div className="flex flex-col gap-4 rounded-lg border border-border p-5">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 className="font-semibold">
                                    Paiement en une fois
                                </h2>
                                <p className="text-sm text-muted-foreground">
                                    {enrollment.payment_method === 'offer'
                                        ? 'Place offerte par l’école'
                                        : enrollment.paid_at
                                          ? `${paymentMethodLabels[enrollment.payment_method]} · payé le ${format(enrollment.paid_at, { dateStyle: 'long' })}`
                                          : 'Non payé'}
                                </p>
                            </div>
                            <div className="flex items-center gap-3">
                                <span className="text-xl font-semibold">
                                    {formatCoursePrice(
                                        enrollment.amount_cents,
                                        enrollment.currency,
                                    )}
                                </span>
                                {enrollment.has_receipt && (
                                    <Button size="sm" variant="outline" asChild>
                                        <a
                                            href={showReceipt.url(
                                                enrollment.id,
                                            )}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            <ReceiptText data-icon="inline-start" />
                                            Reçu
                                        </a>
                                    </Button>
                                )}
                            </div>
                        </div>
                        {enrollment.refunded_cents > 0 && (
                            <p className="text-sm text-muted-foreground">
                                Remboursé :{' '}
                                {formatCoursePrice(
                                    enrollment.refunded_cents,
                                    enrollment.currency,
                                )}
                            </p>
                        )}
                        {confirmed && (
                            <p className="text-sm text-muted-foreground">
                                {withdrawalOpen
                                    ? `Tu peux te rétracter jusqu’au ${format(enrollment.withdrawal_ends_at, { dateStyle: 'long' })} en nous écrivant. Si la préparation a commencé, seule la part non suivie est remboursée. `
                                    : 'Le délai de rétractation est terminé : l’inscription n’est plus remboursable. '}
                                <Link
                                    href={contact()}
                                    className="font-medium text-primary underline underline-offset-4"
                                >
                                    Nous écrire
                                </Link>{' '}
                                ·{' '}
                                <Link
                                    href={sales()}
                                    className="underline underline-offset-4"
                                >
                                    Voir les conditions
                                </Link>
                            </p>
                        )}
                    </div>
                </TabsContent>

                <TabsContent value="attendance" className="flex flex-col gap-6">
                    {confirmed ? (
                        <section className="flex flex-col gap-3">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">Présences</h2>
                                    <p className="text-sm text-muted-foreground">
                                        Ton statut apparaît ici après l’appel du
                                        professeur.
                                    </p>
                                </div>
                                <Badge variant="outline">
                                    {startedSessions.length} séance
                                    {startedSessions.length > 1 ? 's' : ''}{' '}
                                    commencée
                                    {startedSessions.length > 1 ? 's' : ''}
                                </Badge>
                            </div>
                            {startedSessions.length === 0 ? (
                                <Empty className="border">
                                    <EmptyHeader>
                                        <EmptyMedia variant="icon">
                                            <ClipboardCheck aria-hidden="true" />
                                        </EmptyMedia>
                                        <EmptyTitle>
                                            Aucune séance commencée
                                        </EmptyTitle>
                                        <EmptyDescription>
                                            Tes présences apparaîtront ici après
                                            le premier appel.
                                        </EmptyDescription>
                                    </EmptyHeader>
                                </Empty>
                            ) : (
                                <StudentAttendanceTable
                                    sessions={startedSessions}
                                    attendances={attendanceBySession}
                                    formatDate={format}
                                />
                            )}
                        </section>
                    ) : (
                        <Empty className="border">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <ClipboardCheck aria-hidden="true" />
                                </EmptyMedia>
                                <EmptyTitle>Présences indisponibles</EmptyTitle>
                                <EmptyDescription>
                                    Tes présences apparaîtront ici une fois ton
                                    inscription confirmée.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    )}
                </TabsContent>

                <TabsContent value="manuals" className="flex flex-col gap-4">
                    <div>
                        <h2 className="font-semibold">Manuels de la prépa</h2>
                        <p className="text-sm text-muted-foreground">
                            Les supports {cohort.provider_label}{' '}
                            {cohort.level.toUpperCase()} mis à disposition pour
                            ton groupe.
                        </p>
                    </div>
                    {manuals.length === 0 ? (
                        <Empty className="border">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <BookOpen aria-hidden="true" />
                                </EmptyMedia>
                                <EmptyTitle>Aucun manuel disponible</EmptyTitle>
                                <EmptyDescription>
                                    Les manuels apparaîtront ici lorsqu’ils
                                    seront disponibles pour ta prépa.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2">
                            {manuals.map((manual) => (
                                <div
                                    key={manual.id}
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border p-5"
                                >
                                    <div>
                                        <h3 className="font-medium">
                                            {manualLabels[manual.type]} ·{' '}
                                            {cohort.provider_label}{' '}
                                            {cohort.level.toUpperCase()}
                                        </h3>
                                        <p className="text-sm text-muted-foreground">
                                            Document PDF
                                        </p>
                                    </div>
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={showManual.url({
                                                enrollment: enrollment.id,
                                                manual: manual.id,
                                            })}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Ouvrir le PDF
                                        </a>
                                    </Button>
                                </div>
                            ))}
                        </div>
                    )}
                </TabsContent>

                <TabsContent value="planning" className="flex flex-col gap-6">
                    <section className="flex flex-col gap-3">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="text-xl font-semibold">Planning</h2>
                            <Badge variant="outline">
                                {sessions.length} séances
                            </Badge>
                        </div>
                        <CoursePlanningCalendar
                            sessions={sessions}
                            defaultMeetingUrl={cohort.meeting_url ?? null}
                            canJoin={canJoin}
                            selfAttendances={enrollment.attendances ?? []}
                        />
                    </section>
                </TabsContent>

                <TabsContent value="homework" className="flex flex-col gap-4">
                    <div>
                        <h2 className="font-semibold">Résumés et devoirs</h2>
                        <p className="text-sm text-muted-foreground">
                            Après chaque séance, ton professeur note ce qui a
                            été vu et les exercices à faire. La plus récente est
                            en haut.
                        </p>
                    </div>
                    {sessionsWithNotes.length === 0 ? (
                        <Empty className="border">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Notebook aria-hidden="true" />
                                </EmptyMedia>
                                <EmptyTitle>
                                    Aucun devoir pour l’instant
                                </EmptyTitle>
                                <EmptyDescription>
                                    Les résumés et devoirs apparaîtront ici
                                    après les séances.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <SessionNotesGrid
                            sessions={sessionsWithNotes}
                            formatDate={format}
                        />
                    )}
                </TabsContent>
            </Tabs>
        </div>
    );
}
