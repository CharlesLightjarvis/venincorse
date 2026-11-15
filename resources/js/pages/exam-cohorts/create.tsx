import { Head, useForm } from '@inertiajs/react';
import { type FormEvent, type ReactNode, useMemo } from 'react';
import { fr } from 'react-day-picker/locale';
import { CalendarPlus, X } from 'reicon-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Separator } from '@/components/ui/separator';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatCoursePrice } from '@/lib/course-cohorts';
import type { ExamPackage, Option } from '@/lib/exams';
import { create, index, store } from '@/routes/exam-cohorts';

type Format = Option & { max_capacity: number };
type Pace = Option & { weekdays: number[] };

type CohortForm = {
    provider: string;
    level: string;
    scope: string;
    format: 'group' | 'solo';
    pace: string;
    starts_on: string;
    start_hour: number;
    capacity: number;
    skipped_dates: string[];
};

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

const tileClassName =
    'h-11 rounded-md shadow-none data-[variant=outline]:border-l data-[state=on]:border-primary data-[state=on]:bg-primary/10 data-[state=on]:text-foreground';

/** Dates are calendar days (YYYY-MM-DD), read and written without any time zone shift. */
function toDate(value: string): Date {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(year, month - 1, day);
}

function toDateString(date: Date): string {
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

const longDate = (date: Date) =>
    new Intl.DateTimeFormat('fr-FR', {
        weekday: 'short',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);

/** Same layout as the server: one session per weekday of the pace, skipping the days off. */
function previewSchedule(
    pace: Pace | undefined,
    startsOn: string,
    skipped: string[],
    count: number,
) {
    if (!pace || !startsOn || count === 0) {
        return null;
    }
    const sessions: Date[] = [];
    const day = toDate(startsOn);
    while (sessions.length < count) {
        const iso = day.getDay() === 0 ? 7 : day.getDay();
        if (
            pace.weekdays.includes(iso) &&
            !skipped.includes(toDateString(day))
        ) {
            sessions.push(new Date(day));
        }
        day.setDate(day.getDate() + 1);
    }

    return { first: sessions[0], last: sessions.at(-1)! };
}

function Section({
    title,
    description,
    error,
    children,
}: {
    title: string;
    description: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <section className="flex flex-col gap-4 p-5 lg:flex-row lg:items-start lg:justify-between lg:gap-10 lg:p-6">
            <div className="lg:max-w-sm">
                <h2 className="font-medium">{title}</h2>
                <p className="mt-1 text-sm text-muted-foreground">
                    {description}
                </p>
            </div>
            <div className="flex w-full flex-col gap-3 lg:w-[34rem] lg:items-end">
                {children}
                {error && (
                    <p role="alert" className="text-sm text-destructive">
                        {error}
                    </p>
                )}
            </div>
        </section>
    );
}

function Choice({
    label,
    options,
    value,
    columns,
    onChange,
}: {
    label: string;
    options: Option[];
    value: string;
    columns: string;
    onChange: (value: string) => void;
}) {
    return (
        <ToggleGroup
            type="single"
            variant="outline"
            aria-label={label}
            className={`grid w-full gap-2 shadow-none ${columns}`}
            value={value}
            onValueChange={(next) => next && onChange(next)}
        >
            {options.map((item) => (
                <ToggleGroupItem
                    key={item.value}
                    value={item.value}
                    className={tileClassName}
                >
                    {item.label}
                </ToggleGroupItem>
            ))}
        </ToggleGroup>
    );
}

export default function CreateExamCohort({
    providers,
    levels,
    scopes,
    formats,
    paces,
    packages,
    startHours,
    sessionMinutes,
    timezone,
}: {
    providers: Option[];
    levels: Option[];
    scopes: Option[];
    formats: Format[];
    paces: Pace[];
    packages: ExamPackage[];
    startHours: number[];
    sessionMinutes: number;
    timezone: string;
}) {
    const groupMax =
        formats.find((format) => format.value === 'group')?.max_capacity ?? 6;
    const form = useForm<CohortForm>({
        provider: providers[0]?.value ?? '',
        level: 'b1',
        scope: 'full',
        format: 'group',
        pace: paces[0]?.value ?? '',
        starts_on: '',
        start_hour: 18,
        capacity: groupMax,
        skipped_dates: [],
    });
    const tomorrow = new Date();
    tomorrow.setHours(0, 0, 0, 0);
    tomorrow.setDate(tomorrow.getDate() + 1);
    const pace = paces.find((item) => item.value === form.data.pace);
    const pack = packages.find(
        (item) =>
            item.provider === form.data.provider &&
            item.level === form.data.level &&
            item.scope === form.data.scope &&
            item.format === form.data.format,
    );
    const count = pack ? pack.training_sessions + pack.mock_sessions : 0;
    const preview = useMemo(
        () =>
            previewSchedule(
                pace,
                form.data.starts_on,
                form.data.skipped_dates,
                count,
            ),
        [pace, form.data.starts_on, form.data.skipped_dates, count],
    );
    const skippedError = Object.entries(form.errors).find(([field]) =>
        field.startsWith('skipped_dates'),
    )?.[1];

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(store.url());
    }

    return (
        <div className="flex h-full flex-1 flex-col gap-6 p-4">
            <Head title="Nouveau groupe de prépa" />
            <div>
                <h1 className="text-3xl font-semibold">
                    Nouveau groupe de prépa
                </h1>
                <p className="mt-3 text-muted-foreground">
                    Le nombre de séances et le prix dépendent du certificat, du
                    niveau, des épreuves et du format. Les séances de{' '}
                    {sessionMinutes} minutes sont planifiées à l’heure de{' '}
                    {timezone}, les examens blancs en dernier.
                </p>
            </div>

            <form
                onSubmit={submit}
                className="flex flex-col rounded-lg border border-border"
            >
                <Section
                    title="Certificat"
                    description="L’institut dont le groupe prépare l’examen."
                    error={form.errors.provider}
                >
                    <Choice
                        label="Certificat"
                        options={providers}
                        value={form.data.provider}
                        columns="grid-cols-3"
                        onChange={(value) => form.setData('provider', value)}
                    />
                </Section>
                <Separator />
                <Section
                    title="Niveau"
                    description="Le niveau du certificat visé."
                    error={form.errors.level}
                >
                    <Choice
                        label="Niveau"
                        options={levels}
                        value={form.data.level}
                        columns="grid-cols-4"
                        onChange={(value) => form.setData('level', value)}
                    />
                </Section>
                <Separator />
                <Section
                    title="Épreuves"
                    description="Toutes les épreuves, ou seulement l’écrit ou l’oral."
                    error={form.errors.scope}
                >
                    <Choice
                        label="Épreuves"
                        options={scopes}
                        value={form.data.scope}
                        columns="sm:grid-cols-3"
                        onChange={(value) => form.setData('scope', value)}
                    />
                </Section>
                <Separator />
                <Section
                    title="Format"
                    description="Un groupe de 3 à 6 élèves, ou un élève seul en individuel."
                    error={form.errors.format}
                >
                    <Choice
                        label="Format"
                        options={formats}
                        value={form.data.format}
                        columns="grid-cols-2"
                        onChange={(value) =>
                            form.setData((data) => ({
                                ...data,
                                format: value as CohortForm['format'],
                                capacity: value === 'solo' ? 1 : groupMax,
                            }))
                        }
                    />
                    {pack && (
                        <p className="text-sm text-muted-foreground">
                            {pack.training_sessions} séances d’entraînement +{' '}
                            {pack.mock_sessions} examen
                            {pack.mock_sessions > 1 ? 's' : ''} blanc
                            {pack.mock_sessions > 1 ? 's' : ''} · prix par élève
                            :{' '}
                            <span className="font-medium text-foreground">
                                {formatCoursePrice(pack.price_cents, 'EUR')}
                            </span>
                        </p>
                    )}
                </Section>
                <Separator />
                <Section
                    title="Rythme"
                    description="Les jours des séances."
                    error={form.errors.pace}
                >
                    <Choice
                        label="Rythme"
                        options={paces}
                        value={form.data.pace}
                        columns="grid-cols-2"
                        onChange={(value) => form.setData('pace', value)}
                    />
                    {pace && (
                        <p className="text-sm text-muted-foreground">
                            {pace.weekdays
                                .map((day) => weekdayNames[day])
                                .join(', ')}
                        </p>
                    )}
                </Section>
                <Separator />
                <Section
                    title="Début"
                    description="La première séance a lieu le premier jour du rythme à partir de cette date."
                    error={form.errors.starts_on}
                >
                    <Popover>
                        <PopoverTrigger asChild>
                            <Button type="button" variant="outline">
                                <CalendarPlus data-icon="inline-start" />
                                {form.data.starts_on
                                    ? longDate(toDate(form.data.starts_on))
                                    : 'Choisir la date de début'}
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent className="w-auto p-0" align="end">
                            <Calendar
                                mode="single"
                                locale={fr}
                                selected={
                                    form.data.starts_on
                                        ? toDate(form.data.starts_on)
                                        : undefined
                                }
                                onSelect={(date) =>
                                    form.setData(
                                        'starts_on',
                                        date ? toDateString(date) : '',
                                    )
                                }
                                disabled={{ before: tomorrow }}
                                startMonth={tomorrow}
                            />
                        </PopoverContent>
                    </Popover>
                </Section>
                <Separator />
                <Section
                    title={`Heure des séances (${timezone})`}
                    description="Toutes les séances commencent à cette heure."
                    error={form.errors.start_hour}
                >
                    <ToggleGroup
                        type="single"
                        variant="outline"
                        aria-label="Heure des séances"
                        className="grid w-full grid-cols-4 gap-2 shadow-none sm:grid-cols-7"
                        value={String(form.data.start_hour)}
                        onValueChange={(value) =>
                            value && form.setData('start_hour', Number(value))
                        }
                    >
                        {startHours.map((hour) => (
                            <ToggleGroupItem
                                key={hour}
                                value={String(hour)}
                                className={`${tileClassName} tabular-nums`}
                            >
                                {String(hour).padStart(2, '0')}:00
                            </ToggleGroupItem>
                        ))}
                    </ToggleGroup>
                </Section>
                {form.data.format === 'group' && (
                    <>
                        <Separator />
                        <Section
                            title="Places"
                            description={`Nombre maximum d’élèves (${groupMax} au plus).`}
                            error={form.errors.capacity}
                        >
                            <Input
                                type="number"
                                min={1}
                                max={groupMax}
                                className="w-28"
                                aria-label="Places"
                                value={form.data.capacity}
                                onChange={(event) =>
                                    form.setData(
                                        'capacity',
                                        Number(event.target.value),
                                    )
                                }
                            />
                        </Section>
                    </>
                )}
                <Separator />
                <Section
                    title="Jours sans cours"
                    description="Jours fériés ou vacances : aucune séance ces jours-là, le planning est prolongé d’autant."
                    error={skippedError}
                >
                    <Popover>
                        <PopoverTrigger asChild>
                            <Button type="button" variant="outline">
                                <CalendarPlus data-icon="inline-start" />
                                Choisir les jours sans cours
                            </Button>
                        </PopoverTrigger>
                        <PopoverContent className="w-auto p-0" align="end">
                            <Calendar
                                mode="multiple"
                                locale={fr}
                                selected={form.data.skipped_dates.map(toDate)}
                                onSelect={(dates) =>
                                    form.setData(
                                        'skipped_dates',
                                        (dates ?? []).map(toDateString).sort(),
                                    )
                                }
                                disabled={{ before: tomorrow }}
                                startMonth={tomorrow}
                            />
                        </PopoverContent>
                    </Popover>
                    {form.data.skipped_dates.length > 0 && (
                        <ul className="flex flex-wrap gap-2 lg:justify-end">
                            {form.data.skipped_dates.map((date) => (
                                <li key={date}>
                                    <Badge
                                        variant="secondary"
                                        className="gap-1 py-1 pr-1 pl-2.5"
                                    >
                                        {longDate(toDate(date))}
                                        <button
                                            type="button"
                                            aria-label="Retirer ce jour"
                                            className="rounded-sm p-0.5 hover:bg-background/60"
                                            onClick={() =>
                                                form.setData(
                                                    'skipped_dates',
                                                    form.data.skipped_dates.filter(
                                                        (item) => item !== date,
                                                    ),
                                                )
                                            }
                                        >
                                            <X className="size-3" />
                                        </button>
                                    </Badge>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>
                <Separator />
                <div className="flex flex-col gap-3 bg-muted/30 p-5 sm:flex-row sm:items-center sm:justify-between lg:px-6">
                    <p className="text-sm text-muted-foreground">
                        {preview
                            ? `${count} séances, du ${longDate(preview.first)} au ${longDate(preview.last)}, à ${String(form.data.start_hour).padStart(2, '0')}:00.`
                            : 'Choisis une date de début pour voir le planning.'}
                    </p>
                    <Button type="submit" disabled={form.processing}>
                        {form.processing ? 'Création…' : 'Créer le groupe'}
                    </Button>
                </div>
            </form>
        </div>
    );
}

CreateExamCohort.layout = {
    breadcrumbs: [
        { title: 'Prépas examen', href: index() },
        { title: 'Nouveau groupe', href: create() },
    ],
};
