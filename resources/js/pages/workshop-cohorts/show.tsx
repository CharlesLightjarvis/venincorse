import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { type FormEvent, useState } from 'react';
import {
    BookOpen,
    CalendarDays,
    CalendarX,
    Euro,
    GraduationCap,
    Grid,
    Trash,
    Users,
} from 'reicon-react';
import { SessionManagement } from '@/components/course-planning-calendar';
import { ManualEnrollmentDialog } from '@/components/manual-enrollment-dialog';
import { DataTable } from '@/components/data-table';
import { DataTableColumnHeader } from '@/components/data-table-column-header';
import { TrialInfoCard } from '@/components/trial-info-card';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { useUserTimezone } from '@/hooks/use-browser-timezone';
import {
    cohortState,
    enrollmentStatusLabels,
    enrollmentStatusVariant,
    formatCoursePrice,
    type CourseAttendanceStudent,
} from '@/lib/course-cohorts';
import {
    SessionRoutesContext,
    workshopSessionRoutes,
} from '@/lib/session-routes';
import {
    describeSeries,
    formatDuration,
    type WorkshopCohort,
    type WorkshopEnrollment,
    type WorkshopSession,
} from '@/lib/workshops';
import { store as storeManualEnrollment } from '@/routes/manual-workshop-enrollments';
import { store as storeCohortCancellation } from '@/routes/workshop-cohort-cancellations';
import { destroy, index, show, update } from '@/routes/workshop-cohorts';
import { store as storeCancellation } from '@/routes/workshop-enrollment-cancellations';
import { index as manageManuals } from '@/routes/workshop-manual-management';

type FormatDate = (
    value: string,
    options: Intl.DateTimeFormatOptions,
) => string;

export default function ShowWorkshopCohort({
    cohort,
    enrollments,
}: {
    cohort: WorkshopCohort;
    enrollments: WorkshopEnrollment[];
    startHours: number[];
    timezone: string;
}) {
    const timezone = useUserTimezone();
    const state = cohortState(cohort);
    const sessions = [...(cohort.sessions ?? [])].sort(
        (left, right) => left.position - right.position,
    );
    const upcoming = sessions.filter(
        (session) =>
            !session.cancelled_at && new Date(session.starts_at) > new Date(),
    ).length;
    const students = enrollments
        .filter((enrollment) => enrollment.status === 'confirmed')
        .map((enrollment) => ({
            enrollmentId: enrollment.id,
            name:
                enrollment.student?.name ??
                enrollment.student?.email ??
                'Élève',
        }));
    const format: FormatDate = (value, options) =>
        new Intl.DateTimeFormat('fr-FR', {
            timeZone: timezone,
            ...options,
        }).format(new Date(value));

    setLayoutProps({
        breadcrumbs: [
            { title: 'Ateliers', href: index() },
            { title: cohort.title, href: show(cohort.id) },
        ],
    });

    return (
        <SessionRoutesContext value={workshopSessionRoutes}>
            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Head title={`Atelier ${cohort.title}`} />
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-3xl font-semibold">
                                {cohort.title}
                            </h1>
                            <Badge variant={state.variant}>{state.label}</Badge>
                        </div>
                        <p className="mt-3 text-muted-foreground">
                            {cohort.format_label} ·{' '}
                            {describeSeries(cohort, timezone)}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={manageManuals()}>
                                <BookOpen data-icon="inline-start" />
                                Gérer les supports
                            </Link>
                        </Button>
                        {!cohort.cancelled_at && (
                            <CancelCohortDialog cohort={cohort} />
                        )}
                        {enrollments.length === 0 && (
                            <DeleteDialog cohort={cohort} />
                        )}
                    </div>
                </div>

                {cohort.cancelled_at && (
                    <Alert variant="destructive">
                        <CalendarX aria-hidden="true" />
                        <AlertTitle>Atelier annulé</AlertTitle>
                        <AlertDescription>
                            <p>
                                Annulé le{' '}
                                {format(cohort.cancelled_at, {
                                    dateStyle: 'long',
                                })}
                                .{' '}
                                {cohort.cancellation_reason ??
                                    'Aucun motif renseigné.'}
                            </p>
                            <p className="mt-1">
                                Les séances à venir sont annulées, les élèves
                                inscrits ont été remboursés et prévenus par
                                email. Vérifie les remboursements en échec dans
                                l’onglet Inscriptions.
                            </p>
                        </AlertDescription>
                    </Alert>
                )}

                <Tabs defaultValue="overview" className="gap-6">
                    <TabsList
                        aria-label="Sections de l’atelier"
                        className="grid h-auto w-full grid-cols-3 gap-1 p-1"
                    >
                        <TabsTrigger
                            value="overview"
                            className="h-auto min-h-9 py-2"
                        >
                            <Grid aria-hidden="true" />
                            Vue d’ensemble
                        </TabsTrigger>
                        <TabsTrigger
                            value="enrollments"
                            className="h-auto min-h-9 py-2"
                        >
                            <Users aria-hidden="true" />
                            Inscriptions
                        </TabsTrigger>
                        <TabsTrigger
                            value="sessions"
                            className="h-auto min-h-9 py-2"
                        >
                            <CalendarDays aria-hidden="true" />
                            Séances
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent
                        value="overview"
                        className="flex flex-col gap-6"
                    >
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <TrialInfoCard
                                icon={CalendarDays}
                                label="Dates"
                                value={format(cohort.starts_at, {
                                    day: 'numeric',
                                    month: 'long',
                                })}
                                caption={`Fin le ${format(cohort.ends_at, { day: 'numeric', month: 'long', year: 'numeric' })}`}
                            />
                            <TrialInfoCard
                                icon={GraduationCap}
                                label="Séances"
                                value={`${upcoming} à venir`}
                                caption={`Sur ${sessions.length}`}
                            />
                            <TrialInfoCard
                                icon={Users}
                                label="Places"
                                value={`${cohort.seats_left} libre(s)`}
                                caption={`Sur ${cohort.capacity}`}
                            />
                            <TrialInfoCard
                                icon={Euro}
                                label="Prix par élève"
                                value={formatCoursePrice(
                                    cohort.price_cents,
                                    cohort.currency,
                                )}
                                caption={`${describeSeries(cohort, timezone)}, à ${format(cohort.starts_at, { timeStyle: 'short' })}`}
                            />
                        </div>
                        <SettingsForm cohort={cohort} />
                    </TabsContent>

                    <TabsContent
                        value="enrollments"
                        className="flex flex-col gap-3"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 className="font-semibold">Inscriptions</h2>
                                <p className="text-sm text-muted-foreground">
                                    Les inscriptions de l’atelier, tous statuts
                                    confondus.
                                </p>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                {!cohort.cancelled_at &&
                                    !cohort.has_started &&
                                    cohort.seats_left > 0 && (
                                        <ManualEnrollmentDialog
                                            cohorts={[
                                                {
                                                    id: cohort.id,
                                                    label: cohort.title,
                                                    format_label:
                                                        cohort.format_label,
                                                    rhythm_label:
                                                        describeSeries(
                                                            cohort,
                                                            timezone,
                                                        ),
                                                    starts_at: cohort.starts_at,
                                                    price_cents:
                                                        cohort.price_cents,
                                                    currency: cohort.currency,
                                                    seats_left:
                                                        cohort.seats_left,
                                                },
                                            ]}
                                            defaultCohortId={cohort.id}
                                            triggerSize="sm"
                                            action={storeManualEnrollment.url()}
                                            title="Ajouter un élève à l’atelier"
                                        />
                                    )}
                                <Badge variant="outline">
                                    {cohort.capacity - cohort.seats_left} /{' '}
                                    {cohort.capacity}
                                </Badge>
                            </div>
                        </div>
                        {enrollments.length === 0 ? (
                            <Empty className="border">
                                <EmptyHeader>
                                    <EmptyMedia variant="icon">
                                        <Users />
                                    </EmptyMedia>
                                    <EmptyTitle>Aucun élève inscrit</EmptyTitle>
                                    <EmptyDescription>
                                        {cohort.is_published
                                            ? 'L’atelier est ouvert : les élèves peuvent s’inscrire depuis la page des ateliers.'
                                            : 'L’atelier est fermé aux inscriptions.'}
                                    </EmptyDescription>
                                </EmptyHeader>
                            </Empty>
                        ) : (
                            <EnrollmentsTable
                                enrollments={enrollments}
                                formatDate={format}
                            />
                        )}
                    </TabsContent>

                    <TabsContent
                        value="sessions"
                        className="flex flex-col gap-6"
                    >
                        <section className="flex flex-col gap-3">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 className="font-semibold">Séances</h2>
                                    <p className="text-sm text-muted-foreground">
                                        Pour chaque séance : modifie son lien,
                                        déplace-la, annule-la, fais l’appel ou
                                        partage le résumé et les devoirs.
                                    </p>
                                </div>
                                <Badge variant="outline">
                                    {sessions.length}
                                </Badge>
                            </div>
                            <ol className="flex flex-col gap-4">
                                {sessions.map((session) => (
                                    <li key={session.id}>
                                        <SessionCard
                                            session={session}
                                            total={sessions.length}
                                            defaultMeetingUrl={
                                                cohort.meeting_url ?? null
                                            }
                                            students={students}
                                            timezone={timezone}
                                        />
                                    </li>
                                ))}
                            </ol>
                        </section>
                    </TabsContent>
                </Tabs>
            </div>
        </SessionRoutesContext>
    );
}

function sessionStatus(session: WorkshopSession): {
    label: string;
    variant: 'default' | 'secondary' | 'destructive' | 'outline';
} {
    const start = new Date(session.starts_at).getTime();
    const end = start + session.duration_minutes * 60_000;
    const now = Date.now();

    if (session.cancelled_at) {
        return { label: 'Annulée', variant: 'destructive' };
    }
    if (end <= now) {
        return { label: 'Terminée', variant: 'secondary' };
    }
    if (start <= now) {
        return { label: 'En cours', variant: 'default' };
    }

    return { label: 'À venir', variant: 'outline' };
}

function SessionCard({
    session,
    total,
    defaultMeetingUrl,
    students,
    timezone,
}: {
    session: WorkshopSession;
    total: number;
    defaultMeetingUrl: string | null;
    students: CourseAttendanceStudent[];
    timezone: string;
}) {
    const status = sessionStatus(session);
    const start = new Date(session.starts_at);
    const end = new Date(start.getTime() + session.duration_minutes * 60_000);
    const date = new Intl.DateTimeFormat('fr-FR', {
        timeZone: timezone,
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(start);
    const time = new Intl.DateTimeFormat('fr-FR', {
        timeZone: timezone,
        hour: '2-digit',
        minute: '2-digit',
    });

    return (
        <article className="flex flex-col gap-4 rounded-lg border border-border p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                    <h3 className="font-semibold">
                        Séance {session.position} sur {total}
                    </h3>
                    <p className="mt-1 text-sm text-muted-foreground first-letter:uppercase">
                        {date} · {time.format(start)} – {time.format(end)} ·{' '}
                        {formatDuration(session.duration_minutes)}
                    </p>
                    {session.cancelled_at && session.cancellation_reason && (
                        <p className="mt-1 text-sm text-muted-foreground">
                            {session.cancellation_reason}
                        </p>
                    )}
                </div>
                <Badge variant={status.variant} className="shrink-0">
                    {status.label}
                </Badge>
            </div>
            <div className="border-t border-border pt-4">
                <SessionManagement
                    session={session}
                    defaultMeetingUrl={defaultMeetingUrl}
                    students={students}
                    timezone={timezone}
                />
            </div>
        </article>
    );
}

function CancelCohortDialog({ cohort }: { cohort: WorkshopCohort }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ reason: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(storeCohortCancellation.url(cohort.id), {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        });
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="destructive">
                    <CalendarX data-icon="inline-start" />
                    Annuler l’atelier
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Annuler cet atelier ?</DialogTitle>
                    <DialogDescription>
                        Les séances à venir sont annulées, les élèves inscrits
                        sont remboursés intégralement et prévenus par email. Les
                        places en attente de paiement sont libérées. L’atelier
                        et son historique restent consultables.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit} className="flex flex-col gap-3">
                    <div className="flex flex-col gap-2">
                        <Label htmlFor="workshop-cohort-cancellation-reason">
                            Motif communiqué aux élèves
                        </Label>
                        <Textarea
                            id="workshop-cohort-cancellation-reason"
                            rows={3}
                            required
                            minLength={5}
                            maxLength={500}
                            value={form.data.reason}
                            onChange={(event) =>
                                form.setData('reason', event.target.value)
                            }
                            placeholder="Ex. : nombre d’inscrits insuffisant pour ouvrir l’atelier."
                            aria-invalid={form.errors.reason ? true : undefined}
                        />
                        {(form.errors.reason ||
                            (form.errors as Record<string, string>).cohort) && (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {form.errors.reason ??
                                    (form.errors as Record<string, string>)
                                        .cohort}
                            </p>
                        )}
                    </div>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="ghost">
                                Garder l’atelier
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={form.processing}
                        >
                            {form.processing && (
                                <Spinner data-icon="inline-start" />
                            )}
                            Annuler et rembourser
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function SettingsForm({ cohort }: { cohort: WorkshopCohort }) {
    const form = useForm({
        meeting_url: cohort.meeting_url ?? '',
        capacity: cohort.capacity,
        is_published: cohort.is_published,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.put(update.url(cohort.id), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    }

    return (
        <form
            onSubmit={submit}
            className="flex flex-col gap-5 rounded-lg border border-border p-5"
        >
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-semibold">Réglages</h2>
                <Button
                    type="submit"
                    disabled={form.processing || !form.isDirty}
                >
                    {form.processing && <Spinner data-icon="inline-start" />}
                    Enregistrer
                </Button>
            </div>
            <div className="flex flex-wrap items-start gap-5">
                <div className="flex min-w-72 flex-1 flex-col gap-2">
                    <Label htmlFor="meeting_url">Lien visio par défaut</Label>
                    <Input
                        id="meeting_url"
                        type="url"
                        inputMode="url"
                        placeholder="https://meet.google.com/…"
                        maxLength={2048}
                        value={form.data.meeting_url}
                        onChange={(event) =>
                            form.setData('meeting_url', event.target.value)
                        }
                        aria-invalid={
                            form.errors.meeting_url ? true : undefined
                        }
                    />
                    {form.errors.meeting_url && (
                        <p role="alert" className="text-sm text-destructive">
                            {form.errors.meeting_url}
                        </p>
                    )}
                </div>
                {cohort.format === 'group' && (
                    <div className="flex flex-col gap-2">
                        <Label htmlFor="capacity">Places</Label>
                        <Input
                            id="capacity"
                            type="number"
                            min={1}
                            max={6}
                            className="w-28"
                            value={form.data.capacity}
                            onChange={(event) =>
                                form.setData(
                                    'capacity',
                                    Number(event.target.value),
                                )
                            }
                            aria-invalid={
                                form.errors.capacity ? true : undefined
                            }
                        />
                        {form.errors.capacity && (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                {form.errors.capacity}
                            </p>
                        )}
                    </div>
                )}
                <div className="flex items-start gap-3 pt-7">
                    <Checkbox
                        id="is_published"
                        checked={form.data.is_published}
                        onCheckedChange={(checked) =>
                            form.setData('is_published', checked === true)
                        }
                    />
                    <div className="grid gap-1">
                        <Label htmlFor="is_published">
                            Ouvert aux inscriptions
                        </Label>
                        <p className="text-xs text-muted-foreground">
                            Décoche pour masquer l’atelier aux élèves.
                        </p>
                    </div>
                </div>
            </div>
        </form>
    );
}

function EnrollmentsTable({
    enrollments,
    formatDate,
}: {
    enrollments: WorkshopEnrollment[];
    formatDate: FormatDate;
}) {
    const columns: ColumnDef<WorkshopEnrollment>[] = [
        {
            id: 'student',
            accessorFn: (enrollment) => enrollment.student?.name ?? '',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Élève" />
            ),
            cell: ({ row }) => (
                <div className="min-w-0">
                    <p className="font-medium">{row.original.student?.name}</p>
                    <p className="text-xs text-muted-foreground">
                        {row.original.student?.email}
                    </p>
                </div>
            ),
            meta: { label: 'Élève' },
        },
        {
            accessorKey: 'status',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Statut" />
            ),
            cell: ({ row }) => (
                <Badge variant={enrollmentStatusVariant[row.original.status]}>
                    {enrollmentStatusLabels[row.original.status]}
                </Badge>
            ),
            meta: { label: 'Statut' },
        },
        {
            accessorKey: 'paid_at',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Paiement" />
            ),
            cell: ({ row }) =>
                row.original.paid_at
                    ? `${formatCoursePrice(row.original.amount_cents, row.original.currency)} le ${formatDate(row.original.paid_at, { dateStyle: 'medium' })}`
                    : '—',
            meta: { label: 'Paiement' },
        },
        {
            id: 'goal',
            accessorKey: 'goal',
            header: 'Objectif',
            cell: ({ row }) => (
                <p className="max-w-xs truncate text-sm text-muted-foreground">
                    {row.original.goal}
                </p>
            ),
            meta: { label: 'Objectif' },
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Actions</span>,
            cell: ({ row }) =>
                row.original.can_cancel ? (
                    <CancelDialog enrollment={row.original} />
                ) : row.original.refunded_cents > 0 ? (
                    <span className="text-xs text-muted-foreground">
                        Remboursé{' '}
                        {formatCoursePrice(
                            row.original.refunded_cents,
                            row.original.currency,
                        )}
                    </span>
                ) : null,
            enableSorting: false,
            enableHiding: false,
            meta: { label: 'Actions' },
        },
    ];

    return <DataTable columns={columns} data={enrollments} />;
}

function CancelDialog({ enrollment }: { enrollment: WorkshopEnrollment }) {
    const [open, setOpen] = useState(false);
    const refundable = enrollment.refundable_cents ?? 0;
    const form = useForm({ refund: (refundable / 100).toFixed(2), reason: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.transform((data) => ({
            refund_cents: Math.round(
                Number(data.refund.replace(',', '.')) * 100,
            ),
            reason: data.reason,
        }));
        form.post(storeCancellation.url(enrollment.id), {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
        });
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    size="sm"
                    variant="outline"
                    className="text-destructive"
                >
                    Annuler
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        Annuler l’inscription de {enrollment.student?.name}
                    </DialogTitle>
                    <DialogDescription>
                        Le remboursement passe par Stripe, sur la carte de
                        l’élève. L’élève est prévenu par email avec le motif.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={`refund-${enrollment.id}`}>
                            Montant remboursé (€) · au plus{' '}
                            {formatCoursePrice(refundable, enrollment.currency)}
                        </Label>
                        <Input
                            id={`refund-${enrollment.id}`}
                            inputMode="decimal"
                            className="w-36"
                            value={form.data.refund}
                            onChange={(event) =>
                                form.setData('refund', event.target.value)
                            }
                            aria-invalid={
                                (form.errors as Record<string, string>)
                                    .refund_cents
                                    ? true
                                    : undefined
                            }
                        />
                    </div>
                    <div className="flex flex-col gap-2">
                        <Label htmlFor={`reason-${enrollment.id}`}>
                            Motif communiqué à l’élève
                        </Label>
                        <Textarea
                            id={`reason-${enrollment.id}`}
                            rows={3}
                            required
                            minLength={5}
                            maxLength={500}
                            value={form.data.reason}
                            onChange={(event) =>
                                form.setData('reason', event.target.value)
                            }
                            placeholder="Ex. : rétractation dans les 14 jours."
                        />
                    </div>
                    {Object.values(form.errors).length > 0 && (
                        <p role="alert" className="text-sm text-destructive">
                            {Object.values(form.errors)[0]}
                        </p>
                    )}
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="ghost">
                                Garder l’inscription
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={form.processing}
                        >
                            {form.processing && (
                                <Spinner data-icon="inline-start" />
                            )}
                            Annuler et rembourser
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function DeleteDialog({ cohort }: { cohort: WorkshopCohort }) {
    const [processing, setProcessing] = useState(false);

    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="outline">
                    <Trash data-icon="inline-start" />
                    Supprimer
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Supprimer cet atelier ?</DialogTitle>
                    <DialogDescription>
                        L’atelier et ses séances sont supprimés définitivement.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button type="button" variant="ghost">
                            Garder l’atelier
                        </Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        disabled={processing}
                        onClick={() =>
                            router.delete(destroy.url(cohort.id), {
                                onStart: () => setProcessing(true),
                                onFinish: () => setProcessing(false),
                            })
                        }
                    >
                        {processing && <Spinner data-icon="inline-start" />}
                        Supprimer l’atelier
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
