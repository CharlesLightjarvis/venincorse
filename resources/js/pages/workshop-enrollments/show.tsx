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
    Target,
    Video,
} from 'reicon-react';
import { CoursePlanningCalendar } from '@/components/course-planning-calendar';
import { SinglePaymentTable } from '@/components/single-payment-table';
import { StudentAttendanceTable } from '@/components/student-attendance-table';
import { FileTable } from '@/components/file-table';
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
} from '@/lib/course-cohorts';
import {
    describeSeries,
    nextWorkshopSession,
    type WorkshopEnrollment,
} from '@/lib/workshops';
import { contact } from '@/routes';
import { sales } from '@/routes/legal';
import { checkout, create, index, show } from '@/routes/workshop-enrollments';
import { show as showManual } from '@/routes/workshop-manuals';
import { show as showReceipt } from '@/routes/workshop-receipts';

export default function ShowWorkshopEnrollment({
    enrollment,
    manual,
}: {
    enrollment: WorkshopEnrollment;
    manual: {
        id: number;
        original_name: string;
        size: number;
        updated_at: string;
    } | null;
}) {
    const timezone = useUserTimezone();
    const [paying, setPaying] = useState(false);
    const cohort = enrollment.cohort;
    const sessions = cohort.sessions ?? [];
    const now = Date.now();
    const next = nextWorkshopSession(sessions, now);
    const done = sessions.filter(
        (session) =>
            !session.cancelled_at &&
            new Date(session.starts_at).getTime() +
                session.duration_minutes * 60_000 <=
                now,
    ).length;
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

    setLayoutProps({
        breadcrumbs: [
            { title: 'Mes ateliers', href: index() },
            { title: cohort.title, href: show(enrollment.id) },
        ],
    });

    return (
        <div className="flex h-full flex-1 flex-col gap-6 p-4">
            <Head title={`Atelier ${cohort.title}`} />
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div className="flex flex-wrap items-center gap-3">
                        <h1 className="text-3xl font-semibold">
                            {cohort.title}
                        </h1>
                        <Badge
                            variant={enrollmentStatusVariant[enrollment.status]}
                        >
                            {enrollmentStatusLabels[enrollment.status]}
                        </Badge>
                    </div>
                    <p className="mt-3 text-muted-foreground">
                        {cohort.format_label} ·{' '}
                        {describeSeries(cohort, timezone)}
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
                        Ton paiement a été remboursé intégralement : l’atelier
                        n’avait plus de place.{' '}
                        <Link
                            href={create({
                                query: {
                                    theme: cohort.theme,
                                    level: cohort.level,
                                },
                            })}
                            className="font-medium text-primary underline underline-offset-4"
                        >
                            Choisir un autre atelier
                        </Link>
                    </AlertDescription>
                </Alert>
            )}
            {cohort.cancelled_at && enrollment.status !== 'cancelled' && (
                <Alert variant="destructive">
                    <AlertTitle>Atelier annulé</AlertTitle>
                    <AlertDescription>
                        Ton professeur a annulé cet atelier
                        {cohort.cancellation_reason
                            ? ` : ${cohort.cancellation_reason}`
                            : '.'}{' '}
                        Les séances à venir n’ont pas lieu.
                    </AlertDescription>
                </Alert>
            )}

            <Tabs defaultValue="overview" className="gap-6">
                <TabsList
                    aria-label="Sections de l’atelier"
                    className="grid h-auto w-full grid-cols-2 gap-1 p-1 sm:grid-cols-5"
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
                        value="planning"
                        className="h-auto min-h-9 py-2"
                    >
                        <CalendarDays aria-hidden="true" />
                        Planning
                    </TabsTrigger>
                    <TabsTrigger value="manual" className="h-auto min-h-9 py-2">
                        <BookOpen aria-hidden="true" />
                        Supports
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
                            caption={`${describeSeries(cohort, timezone)} (${timezone})`}
                        />
                        <TrialInfoCard
                            icon={GraduationCap}
                            label="Séances"
                            value={`${done} / ${sessions.filter((session) => !session.cancelled_at).length}`}
                            caption={`${cohort.format_label} · ${cohort.theme_label}`}
                        />
                        <TrialInfoCard
                            icon={Target}
                            label="Prochaine séance"
                            value={
                                next
                                    ? format(next.starts_at, {
                                          weekday: 'short',
                                          day: 'numeric',
                                          month: 'short',
                                      })
                                    : 'Aucune'
                            }
                            caption={
                                next
                                    ? `Séance ${next.position} · ${format(next.starts_at, { timeStyle: 'short' })}`
                                    : 'Atelier terminé'
                            }
                        />
                    </div>
                    <section className="flex flex-col gap-3 rounded-lg border border-border p-5">
                        <h2 className="font-semibold">Ton objectif</h2>
                        <p className="text-sm break-words whitespace-pre-line text-muted-foreground">
                            {enrollment.goal}
                        </p>
                    </section>
                    {canJoin && next && !nextMeetingUrl && (
                        <p className="text-sm text-muted-foreground">
                            Ton professeur ajoutera le lien de visio avant les
                            séances.
                        </p>
                    )}
                </TabsContent>

                <TabsContent value="payment" className="flex flex-col gap-6">
                    <div>
                        <h2 className="font-semibold">Paiement</h2>
                        <p className="text-sm text-muted-foreground">
                            Retrouve le détail de ton paiement.
                        </p>
                    </div>
                    <SinglePaymentTable
                        enrollment={enrollment}
                        formatDate={format}
                        receiptUrl={(id) => showReceipt.url(id)}
                    />
                    {confirmed && (
                        <p className="text-sm text-muted-foreground">
                            {withdrawalOpen
                                ? `Tu peux te rétracter jusqu’au ${format(enrollment.withdrawal_ends_at, { dateStyle: 'long' })} en nous écrivant. Si l’atelier a commencé, seule la part non suivie est remboursée. `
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

                <TabsContent value="planning" className="flex flex-col gap-6">
                    {sessions.length > 0 ? (
                        <section className="flex flex-col gap-3">
                            <div className="flex items-center justify-between gap-3">
                                <h2 className="text-xl font-semibold">
                                    Planning
                                </h2>
                                <Badge variant="outline">
                                    {sessions.length} séance
                                    {sessions.length > 1 ? 's' : ''}
                                </Badge>
                            </div>
                            <CoursePlanningCalendar
                                sessions={sessions}
                                defaultMeetingUrl={cohort.meeting_url ?? null}
                                canJoin={canJoin}
                                selfAttendances={enrollment.attendances ?? []}
                            />
                        </section>
                    ) : (
                        <p className="rounded-lg border border-dashed border-border px-5 py-4 text-sm text-muted-foreground">
                            Le planning sera publié prochainement.
                        </p>
                    )}
                </TabsContent>

                <TabsContent value="manual" className="flex flex-col gap-4">
                    <div>
                        <h2 className="font-semibold">Support de l’atelier</h2>
                        <p className="text-sm text-muted-foreground">
                            Le support {cohort.title} mis à disposition pour ton
                            atelier.
                        </p>
                    </div>
                    {manual === null ? (
                        <Empty className="border">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <BookOpen aria-hidden="true" />
                                </EmptyMedia>
                                <EmptyTitle>
                                    Aucun support disponible
                                </EmptyTitle>
                                <EmptyDescription>
                                    Le support apparaîtra ici lorsqu’il sera
                                    disponible pour ton atelier.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <FileTable
                            files={[
                                {
                                    id: manual.id,
                                    name: `Support · ${cohort.title}`,
                                    original_name: manual.original_name,
                                    size: manual.size,
                                    updated_at: manual.updated_at,
                                    url: showManual.url({
                                        enrollment: enrollment.id,
                                        manual: manual.id,
                                    }),
                                },
                            ]}
                        />
                    )}
                </TabsContent>
            </Tabs>
        </div>
    );
}
