import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import {
    ArrowLeft,
    ArrowRight,
    CalendarDays,
    Check,
    Clock,
    GraduationCap,
    Users,
} from 'reicon-react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { useBrowserTimezone } from '@/hooks/use-browser-timezone';
import { usePageRestore } from '@/hooks/use-page-restore';
import { formatCoursePrice } from '@/lib/course-cohorts';
import {
    describePace,
    type ExamCohort,
    type ExamPackage,
    type Option,
} from '@/lib/exams';
import { cn } from '@/lib/utils';
import { contact } from '@/routes';
import { index as myExams, prepare, store } from '@/routes/exam-enrollments';
import { sales } from '@/routes/legal';
import type { Auth } from '@/types';

type Props = {
    cohorts: ExamCohort[];
    packages: ExamPackage[];
    providers: Option[];
    scopes: Option[];
    selected: {
        provider: string;
        level: string;
        scope: string;
        format: 'group' | 'solo';
        cohort: number | null;
    };
    enrolledCohortIds: number[];
    paymentReady: boolean;
    withdrawalDays: number;
    holdMinutes: number;
    sessionMinutes: number;
};

const steps = ['Ta préparation', 'À propos de toi', 'Récapitulatif'];
const levels = ['a1', 'a2', 'b1', 'b2'];
const goalLetters = /\p{L}/gu;
const tileClassName =
    'h-11 rounded-md shadow-none data-[variant=outline]:border-l data-[state=on]:border-primary data-[state=on]:bg-primary/10 data-[state=on]:text-foreground';

export default function CreateExamEnrollment({
    cohorts,
    packages,
    providers,
    scopes,
    selected,
    enrolledCohortIds,
    paymentReady,
    withdrawalDays,
    holdMinutes,
    sessionMinutes,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const detectedTimezone = useBrowserTimezone();
    const timezone = auth.user?.timezone ?? detectedTimezone;
    const preselected = cohorts.find((cohort) => cohort.id === selected.cohort);
    const [provider, setProvider] = useState(
        preselected?.provider ?? selected.provider,
    );
    const [level, setLevel] = useState(preselected?.level ?? selected.level);
    const [scope, setScope] = useState(preselected?.scope ?? selected.scope);
    const [format, setFormat] = useState<'group' | 'solo'>(
        preselected?.format ?? selected.format,
    );
    const [step, setStep] = useState(
        auth.user && preselected?.is_bookable ? 1 : 0,
    );
    const form = useForm({
        cohort_id: preselected?.is_bookable ? preselected.id : 0,
        goal: '',
        exam_date: '',
        timezone,
        terms: false,
        early_start: false,
    });
    const [goalError, setGoalError] = useState('');
    // Back from Stripe: reload so the seats and the "processing" state reflect the server again.
    usePageRestore(() => window.location.reload());
    const examDay = form.data.exam_date
        ? new Date(`${form.data.exam_date}T00:00:00`).getTime()
        : null;
    const matching = cohorts.filter(
        (cohort) =>
            cohort.provider === provider &&
            cohort.level === level &&
            cohort.scope === scope &&
            cohort.format === format,
    );
    const visible = matching.filter(
        (cohort) =>
            examDay === null || new Date(cohort.ends_at).getTime() < examDay,
    );
    const hiddenByDate = matching.length - visible.length;
    const pack = packages.find(
        (item) =>
            item.provider === provider &&
            item.level === level &&
            item.scope === scope &&
            item.format === format,
    );
    const cohort = cohorts.find((item) => item.id === form.data.cohort_id);
    const startsWithinWithdrawal =
        cohort !== undefined &&
        new Date(cohort.starts_at).getTime() <
            Date.now() + withdrawalDays * 24 * 60 * 60 * 1000;
    const formatDate = (value: string, options: Intl.DateTimeFormatOptions) =>
        new Intl.DateTimeFormat('fr-FR', {
            timeZone: timezone,
            ...options,
        }).format(new Date(value));
    const shortDate = (value: string) =>
        formatDate(value, { weekday: 'short', day: 'numeric', month: 'long' });
    const providerLabel =
        providers.find((item) => item.value === provider)?.label ?? provider;
    const scopeLabel =
        scopes.find((item) => item.value === scope)?.label ?? scope;
    const errors = Object.entries({
        ...form.errors,
        ...(goalError ? { goal: goalError } : {}),
    });

    function choose(update: () => void) {
        update();
        form.setData('cohort_id', 0);
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!cohort || !auth.user || form.processing) {
            return;
        }
        if (
            step === 1 &&
            (form.data.goal.match(goalLetters)?.length ?? 0) < 3
        ) {
            setGoalError(
                'Décris ton objectif en quelques mots (5 à 2 000 caractères).',
            );
            return;
        }
        setGoalError('');
        if (step < 2) {
            form.clearErrors();
            setStep(step + 1);
            return;
        }
        form.post(store.url());
    }

    return (
        <div className="mx-auto flex max-w-6xl flex-col gap-8 px-5 py-10 sm:px-8 sm:py-14">
            <Head title="S’inscrire à une prépa examen" />
            <div className="flex flex-col gap-3">
                <p className="text-sm font-medium text-primary">
                    Prépa Goethe, ÖSD & TELC
                </p>
                <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">
                    Prépare ton examen.
                </h1>
                <p className="max-w-xl text-muted-foreground">
                    Choisis ton certificat, ton niveau, les épreuves à
                    travailler et un groupe qui se termine avant ta date
                    d’examen. Connecte-toi avant de poursuivre vers le paiement.
                </p>
            </div>
            <div className="grid items-start gap-8 lg:grid-cols-[1fr_300px]">
                <section className="min-w-0 overflow-hidden rounded-3xl border border-border/60 bg-background">
                    <ol
                        aria-label="Étapes de l’inscription"
                        className="grid grid-cols-3 border-b border-border/60"
                    >
                        {steps.map((title, index) => (
                            <li
                                key={title}
                                aria-current={
                                    step === index ? 'step' : undefined
                                }
                                className={cn(
                                    'flex flex-col gap-2 p-4 text-xs sm:flex-row sm:items-center sm:text-sm',
                                    step === index
                                        ? 'bg-primary/5 font-semibold text-primary'
                                        : 'text-muted-foreground',
                                )}
                            >
                                <span className="flex size-6 shrink-0 items-center justify-center rounded-full border border-current">
                                    {step > index ? (
                                        <Check
                                            className="size-3"
                                            aria-hidden="true"
                                        />
                                    ) : (
                                        index + 1
                                    )}
                                </span>
                                {title}
                            </li>
                        ))}
                    </ol>
                    <form
                        onSubmit={submit}
                        className="flex flex-col gap-6 p-5 sm:p-8"
                    >
                        <h2 className="text-2xl font-semibold">
                            {steps[step]}
                        </h2>
                        {errors.length > 0 && (
                            <Alert variant="destructive">
                                <AlertDescription>
                                    <ul>
                                        {errors.map(([key, message]) => (
                                            <li key={key}>{message}</li>
                                        ))}
                                    </ul>
                                </AlertDescription>
                            </Alert>
                        )}
                        {step === 0 && (
                            <div className="flex flex-col gap-6">
                                <div className="flex flex-col gap-2">
                                    <Label>Certificat</Label>
                                    <ToggleGroup
                                        type="single"
                                        variant="outline"
                                        aria-label="Certificat"
                                        className="grid w-full grid-cols-3 gap-2 shadow-none"
                                        value={provider}
                                        onValueChange={(value) =>
                                            value &&
                                            choose(() => setProvider(value))
                                        }
                                    >
                                        {providers.map((item) => (
                                            <ToggleGroupItem
                                                key={item.value}
                                                value={item.value}
                                                className={tileClassName}
                                            >
                                                {item.label}
                                            </ToggleGroupItem>
                                        ))}
                                    </ToggleGroup>
                                </div>
                                <div className="flex flex-col gap-2">
                                    <Label>Niveau</Label>
                                    <ToggleGroup
                                        type="single"
                                        variant="outline"
                                        aria-label="Niveau"
                                        className="grid w-full grid-cols-4 gap-2 shadow-none"
                                        value={level}
                                        onValueChange={(value) =>
                                            value &&
                                            choose(() => setLevel(value))
                                        }
                                    >
                                        {levels.map((item) => (
                                            <ToggleGroupItem
                                                key={item}
                                                value={item}
                                                className={tileClassName}
                                            >
                                                {item.toUpperCase()}
                                            </ToggleGroupItem>
                                        ))}
                                    </ToggleGroup>
                                </div>
                                <div className="flex flex-col gap-2">
                                    <Label>Épreuves</Label>
                                    <ToggleGroup
                                        type="single"
                                        variant="outline"
                                        aria-label="Épreuves"
                                        className="grid w-full gap-2 shadow-none sm:grid-cols-3"
                                        value={scope}
                                        onValueChange={(value) =>
                                            value &&
                                            choose(() => setScope(value))
                                        }
                                    >
                                        {scopes.map((item) => (
                                            <ToggleGroupItem
                                                key={item.value}
                                                value={item.value}
                                                className={tileClassName}
                                            >
                                                {item.label}
                                            </ToggleGroupItem>
                                        ))}
                                    </ToggleGroup>
                                </div>
                                <div className="flex flex-col gap-2">
                                    <Label>Format</Label>
                                    <ToggleGroup
                                        type="single"
                                        variant="outline"
                                        aria-label="Format"
                                        className="grid w-full grid-cols-2 gap-2 shadow-none"
                                        value={format}
                                        onValueChange={(value) =>
                                            value &&
                                            choose(() =>
                                                setFormat(
                                                    value as 'group' | 'solo',
                                                ),
                                            )
                                        }
                                    >
                                        {(['group', 'solo'] as const).map(
                                            (item) => {
                                                const price = packages.find(
                                                    (candidate) =>
                                                        candidate.provider ===
                                                            provider &&
                                                        candidate.level ===
                                                            level &&
                                                        candidate.scope ===
                                                            scope &&
                                                        candidate.format ===
                                                            item,
                                                )?.price_cents;

                                                return (
                                                    <ToggleGroupItem
                                                        key={item}
                                                        value={item}
                                                        className={
                                                            tileClassName
                                                        }
                                                    >
                                                        {item === 'group'
                                                            ? 'Groupe (3 à 6)'
                                                            : 'Individuel'}
                                                        {price !== undefined &&
                                                            ` · ${formatCoursePrice(price, 'EUR')}`}
                                                    </ToggleGroupItem>
                                                );
                                            },
                                        )}
                                    </ToggleGroup>
                                </div>
                                <div className="flex flex-col gap-2">
                                    <Label htmlFor="exam-date">
                                        Date de ton examen (facultatif)
                                    </Label>
                                    <Input
                                        id="exam-date"
                                        type="date"
                                        className="w-fit"
                                        value={form.data.exam_date}
                                        onChange={(event) =>
                                            choose(() =>
                                                form.setData(
                                                    'exam_date',
                                                    event.target.value,
                                                ),
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        On n’affiche que les groupes qui se
                                        terminent avant.
                                    </p>
                                </div>
                                <div className="flex flex-col gap-3">
                                    <Label>Groupes ouverts</Label>
                                    {visible.length === 0 ? (
                                        <Empty className="border">
                                            <EmptyHeader>
                                                <EmptyMedia variant="icon">
                                                    <Users />
                                                </EmptyMedia>
                                                <EmptyTitle>
                                                    Aucun groupe disponible
                                                </EmptyTitle>
                                                <EmptyDescription>
                                                    {hiddenByDate > 0
                                                        ? `${hiddenByDate} groupe${hiddenByDate > 1 ? 's se terminent' : ' se termine'} après ta date d’examen. Écris-nous : on peut t’orienter vers un format plus intensif.`
                                                        : 'De nouveaux groupes ouvrent régulièrement. Écris-nous pour être prévenu.'}
                                                </EmptyDescription>
                                            </EmptyHeader>
                                            <EmptyContent className="flex-row justify-center">
                                                <Button
                                                    asChild
                                                    variant="outline"
                                                    className="rounded-full"
                                                >
                                                    <Link href={contact()}>
                                                        Nous contacter
                                                    </Link>
                                                </Button>
                                            </EmptyContent>
                                        </Empty>
                                    ) : (
                                        <div
                                            className="grid gap-3"
                                            role="radiogroup"
                                            aria-label="Groupes ouverts"
                                        >
                                            {visible.map((item) => {
                                                const enrolled =
                                                    enrolledCohortIds.includes(
                                                        item.id,
                                                    );
                                                const disabled =
                                                    enrolled ||
                                                    !item.is_bookable;
                                                const active =
                                                    form.data.cohort_id ===
                                                    item.id;

                                                return (
                                                    <button
                                                        key={item.id}
                                                        type="button"
                                                        role="radio"
                                                        aria-checked={active}
                                                        disabled={disabled}
                                                        onClick={() =>
                                                            form.setData(
                                                                'cohort_id',
                                                                item.id,
                                                            )
                                                        }
                                                        className={cn(
                                                            'flex flex-col gap-3 rounded-2xl border p-4 text-left transition-colors sm:flex-row sm:items-center sm:justify-between',
                                                            active
                                                                ? 'border-primary bg-primary/5'
                                                                : 'border-border hover:border-primary/40',
                                                            disabled &&
                                                                'cursor-not-allowed opacity-60 hover:border-border',
                                                        )}
                                                    >
                                                        <span className="flex flex-col gap-1">
                                                            <span className="font-semibold">
                                                                {
                                                                    item.pace_label
                                                                }{' '}
                                                                · du{' '}
                                                                {shortDate(
                                                                    item.starts_at,
                                                                )}{' '}
                                                                au{' '}
                                                                {shortDate(
                                                                    item.ends_at,
                                                                )}
                                                            </span>
                                                            <span className="text-sm text-muted-foreground">
                                                                {describePace(
                                                                    item,
                                                                )}
                                                                , à{' '}
                                                                {formatDate(
                                                                    item.starts_at,
                                                                    {
                                                                        timeStyle:
                                                                            'short',
                                                                    },
                                                                )}
                                                            </span>
                                                        </span>
                                                        <Badge
                                                            variant={
                                                                enrolled ||
                                                                item.seats_left ===
                                                                    0
                                                                    ? 'outline'
                                                                    : 'secondary'
                                                            }
                                                            className="shrink-0"
                                                        >
                                                            {enrolled
                                                                ? 'Déjà inscrit'
                                                                : item.seats_left ===
                                                                    0
                                                                  ? 'Complet'
                                                                  : format ===
                                                                      'solo'
                                                                    ? 'Disponible'
                                                                    : `${item.seats_left} place${item.seats_left > 1 ? 's' : ''}`}
                                                        </Badge>
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    )}
                                    <p className="text-xs text-muted-foreground">
                                        Horaires affichés dans ton fuseau :{' '}
                                        {timezone}.
                                    </p>
                                </div>
                                {!auth.user && (
                                    <p className="text-sm text-muted-foreground">
                                        Connecte-toi ou crée ton compte pour
                                        continuer. Ton choix est conservé, mais
                                        la place n’est pas encore réservée.
                                    </p>
                                )}
                            </div>
                        )}
                        {step === 1 && (
                            <div className="flex flex-col gap-2">
                                <p className="text-sm text-muted-foreground">
                                    Ton professeur s’en servira pour cibler les
                                    épreuves.
                                </p>
                                <Label htmlFor="exam-goal">
                                    Pourquoi passes-tu cet examen ?
                                </Label>
                                <Textarea
                                    id="exam-goal"
                                    required
                                    minLength={5}
                                    maxLength={2000}
                                    rows={4}
                                    value={form.data.goal}
                                    onChange={(event) =>
                                        form.setData('goal', event.target.value)
                                    }
                                    placeholder="Ex. obtenir le B1 pour ma demande de titre de séjour, l’oral m’inquiète"
                                />
                            </div>
                        )}
                        {step === 2 && cohort && (
                            <div className="flex flex-col gap-5">
                                <dl className="grid grid-cols-[110px_1fr] gap-x-4 gap-y-3 text-sm">
                                    <dt className="text-muted-foreground">
                                        Préparation
                                    </dt>
                                    <dd>
                                        {cohort.title}
                                        <span className="block text-xs text-muted-foreground">
                                            {cohort.format_label} ·{' '}
                                            {cohort.pace_label}
                                        </span>
                                    </dd>
                                    <dt className="text-muted-foreground">
                                        Dates
                                    </dt>
                                    <dd>
                                        Du {shortDate(cohort.starts_at)} au{' '}
                                        {shortDate(cohort.ends_at)}
                                        <span className="block text-xs text-muted-foreground">
                                            {describePace(cohort)}, à{' '}
                                            {formatDate(cohort.starts_at, {
                                                timeStyle: 'short',
                                            })}{' '}
                                            ({timezone})
                                        </span>
                                    </dd>
                                    {form.data.exam_date && (
                                        <>
                                            <dt className="text-muted-foreground">
                                                Examen
                                            </dt>
                                            <dd>
                                                {new Intl.DateTimeFormat(
                                                    'fr-FR',
                                                    { dateStyle: 'long' },
                                                ).format(
                                                    new Date(
                                                        `${form.data.exam_date}T00:00:00`,
                                                    ),
                                                )}
                                            </dd>
                                        </>
                                    )}
                                    <dt className="text-muted-foreground">
                                        Objectif
                                    </dt>
                                    <dd className="break-words">
                                        {form.data.goal}
                                    </dd>
                                    <dt className="text-muted-foreground">
                                        Prix
                                    </dt>
                                    <dd className="font-semibold">
                                        {formatCoursePrice(
                                            cohort.price_cents,
                                            cohort.currency,
                                        )}{' '}
                                        <span className="font-normal text-muted-foreground">
                                            payé en une fois
                                        </span>
                                    </dd>
                                </dl>
                                <Alert>
                                    <AlertDescription>
                                        {paymentReady
                                            ? `Tu vas être redirigé vers la page de paiement sécurisée Stripe. Ta place est réservée ${holdMinutes} minutes le temps du paiement. L’inscription officielle à l’examen et les frais du centre ne sont pas inclus.`
                                            : 'Le paiement en ligne n’est pas encore disponible. Aucune inscription ne sera enregistrée pour le moment.'}
                                    </AlertDescription>
                                </Alert>
                                <label className="flex items-start gap-3 text-sm leading-relaxed">
                                    <input
                                        type="checkbox"
                                        required
                                        checked={form.data.terms}
                                        onChange={(event) =>
                                            form.setData(
                                                'terms',
                                                event.target.checked,
                                            )
                                        }
                                        className="mt-1 size-4 shrink-0 accent-primary"
                                    />
                                    <span>
                                        J’accepte les{' '}
                                        <a
                                            href={sales.url()}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="font-medium text-primary underline underline-offset-4"
                                        >
                                            conditions générales de vente
                                        </a>
                                        . Je peux me rétracter dans les{' '}
                                        {withdrawalDays} jours suivant mon
                                        inscription, en écrivant à l’école ;
                                        passé ce délai, l’inscription n’est plus
                                        remboursable.
                                    </span>
                                </label>
                                {startsWithinWithdrawal && (
                                    <label className="flex items-start gap-3 text-sm leading-relaxed">
                                        <input
                                            type="checkbox"
                                            checked={form.data.early_start}
                                            onChange={(event) =>
                                                form.setData(
                                                    'early_start',
                                                    event.target.checked,
                                                )
                                            }
                                            className="mt-1 size-4 shrink-0 accent-primary"
                                        />
                                        <span>
                                            Ce groupe commence avant la fin de
                                            mon délai de rétractation : je
                                            demande expressément que la
                                            préparation commence dès la première
                                            séance. Si je me rétracte ensuite,
                                            je reste redevable de la part des
                                            séances déjà suivies.
                                        </span>
                                    </label>
                                )}
                            </div>
                        )}
                        {auth.user && !auth.can?.enrollInExams && (
                            <p
                                role="alert"
                                className="text-sm text-destructive"
                            >
                                Ton compte n’a pas l’autorisation de s’inscrire.
                                Contacte l’administrateur.
                            </p>
                        )}
                        <div className="flex items-center justify-between gap-3 pt-2">
                            <Button
                                type="button"
                                variant="ghost"
                                className="rounded-full"
                                disabled={step === 0 || form.processing}
                                onClick={() => {
                                    form.clearErrors();
                                    setGoalError('');
                                    setStep(step - 1);
                                }}
                            >
                                <ArrowLeft aria-hidden="true" />
                                Retour
                            </Button>
                            {!auth.user ? (
                                cohort ? (
                                    <Button asChild className="rounded-full">
                                        <Link
                                            href={prepare({
                                                query: { cohort: cohort.id },
                                            })}
                                        >
                                            Se connecter pour continuer
                                            <ArrowRight aria-hidden="true" />
                                        </Link>
                                    </Button>
                                ) : (
                                    <Button
                                        type="button"
                                        disabled
                                        className="rounded-full"
                                    >
                                        Continuer
                                        <ArrowRight aria-hidden="true" />
                                    </Button>
                                )
                            ) : (
                                <Button
                                    type="submit"
                                    className="rounded-full"
                                    disabled={
                                        form.processing ||
                                        !cohort ||
                                        !auth.can?.enrollInExams ||
                                        (step === 2 &&
                                            (!paymentReady ||
                                                !form.data.terms ||
                                                (startsWithinWithdrawal &&
                                                    !form.data.early_start)))
                                    }
                                >
                                    {form.processing
                                        ? 'Ouverture du paiement…'
                                        : step === 2 && cohort
                                          ? `Payer ${formatCoursePrice(cohort.price_cents, cohort.currency)}`
                                          : 'Continuer'}
                                    <ArrowRight aria-hidden="true" />
                                </Button>
                            )}
                        </div>
                    </form>
                </section>
                <aside className="flex flex-col gap-5 rounded-3xl border border-border/60 bg-background p-6 lg:sticky lg:top-8">
                    <span className="flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary">
                        <GraduationCap className="size-6" aria-hidden="true" />
                    </span>
                    <h2 className="text-xl font-semibold">
                        {providerLabel} {level.toUpperCase()}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {scopeLabel}
                    </p>
                    {pack && (
                        <p className="flex items-center gap-2 text-sm text-muted-foreground">
                            <Clock className="size-4" aria-hidden="true" />
                            {pack.training_sessions} séances +{' '}
                            {pack.mock_sessions} examen
                            {pack.mock_sessions > 1 ? 's' : ''} blanc
                            {pack.mock_sessions > 1 ? 's' : ''} ·{' '}
                            {sessionMinutes} min
                        </p>
                    )}
                    <p className="flex items-start gap-2 text-sm text-muted-foreground">
                        <CalendarDays
                            className="mt-0.5 size-4 shrink-0"
                            aria-hidden="true"
                        />
                        {cohort
                            ? `Du ${shortDate(cohort.starts_at)} au ${shortDate(cohort.ends_at)}`
                            : 'Ton groupe apparaîtra ici.'}
                    </p>
                    <div className="flex items-baseline justify-between border-t border-border pt-4">
                        <span className="text-sm">Prix</span>
                        <span className="text-3xl font-semibold">
                            {pack
                                ? formatCoursePrice(pack.price_cents, 'EUR')
                                : '—'}
                        </span>
                    </div>
                    <p className="text-xs leading-relaxed text-muted-foreground">
                        Par personne, payé en une fois. Inscription officielle à
                        l’examen non incluse. Rétractation possible pendant{' '}
                        {withdrawalDays} jours.
                    </p>
                    {auth.user && auth.can?.viewOwnExams && (
                        <Link
                            href={myExams()}
                            className="text-sm text-primary underline underline-offset-4"
                        >
                            Mes examens
                        </Link>
                    )}
                </aside>
            </div>
        </div>
    );
}
