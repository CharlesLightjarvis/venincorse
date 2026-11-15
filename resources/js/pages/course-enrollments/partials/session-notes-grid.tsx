import { ChevronLeft, ChevronRight } from 'lucide-react';
import { type MouseEvent, useState } from 'react';
import { Notebook, NoteText } from 'reicon-react';
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
} from '@/components/ui/pagination';
import { cn } from '@/lib/utils';
import type { CourseSession } from '@/lib/course-cohorts';

const PER_PAGE = 6;

type SessionNotesGridProps = {
    sessions: CourseSession[];
    formatDate: (value: string, options: Intl.DateTimeFormatOptions) => string;
};

/** The summary and homework of each past session, as cards, a page at a time. */
export function SessionNotesGrid({
    sessions,
    formatDate,
}: SessionNotesGridProps) {
    const [page, setPage] = useState(1);
    const pageCount = Math.max(1, Math.ceil(sessions.length / PER_PAGE));
    const current = Math.min(page, pageCount);
    const visible = sessions.slice(
        (current - 1) * PER_PAGE,
        current * PER_PAGE,
    );

    function goTo(target: number) {
        return (event: MouseEvent<HTMLAnchorElement>) => {
            event.preventDefault();

            if (target >= 1 && target <= pageCount) {
                setPage(target);
            }
        };
    }

    return (
        <div className="flex flex-col gap-6">
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                {visible.map((session) => (
                    <article
                        key={session.id}
                        className="flex flex-col gap-4 rounded-lg border border-border p-5"
                    >
                        <div className="flex items-start justify-between gap-3">
                            <p className="font-semibold">
                                Séance {session.position}
                            </p>
                            <span className="inline-block shrink-0 text-sm text-muted-foreground first-letter:uppercase">
                                {formatDate(session.starts_at, {
                                    weekday: 'short',
                                    day: 'numeric',
                                    month: 'long',
                                })}
                            </span>
                        </div>
                        {session.summary && (
                            <NoteBlock icon={NoteText} title="Ce qui a été vu">
                                {session.summary}
                            </NoteBlock>
                        )}
                        {session.homework && (
                            <div className="mt-auto border-t border-border pt-3">
                                <NoteBlock icon={Notebook} title="Devoirs">
                                    {session.homework}
                                </NoteBlock>
                            </div>
                        )}
                    </article>
                ))}
            </div>

            {pageCount > 1 && (
                <Pagination>
                    <PaginationContent>
                        <PaginationItem>
                            <PaginationLink
                                href="#"
                                size="default"
                                aria-label="Page précédente"
                                aria-disabled={current === 1}
                                className={cn(
                                    'gap-1 px-2.5',
                                    current === 1 &&
                                        'pointer-events-none opacity-50',
                                )}
                                onClick={goTo(current - 1)}
                            >
                                <ChevronLeft />
                                <span className="hidden sm:block">
                                    Précédent
                                </span>
                            </PaginationLink>
                        </PaginationItem>
                        {pageNumbers(current, pageCount).map((number, index) =>
                            number === null ? (
                                <PaginationItem key={`ellipsis-${index}`}>
                                    <PaginationEllipsis />
                                </PaginationItem>
                            ) : (
                                <PaginationItem key={number}>
                                    <PaginationLink
                                        href="#"
                                        isActive={number === current}
                                        aria-label={`Page ${number}`}
                                        onClick={goTo(number)}
                                    >
                                        {number}
                                    </PaginationLink>
                                </PaginationItem>
                            ),
                        )}
                        <PaginationItem>
                            <PaginationLink
                                href="#"
                                size="default"
                                aria-label="Page suivante"
                                aria-disabled={current === pageCount}
                                className={cn(
                                    'gap-1 px-2.5',
                                    current === pageCount &&
                                        'pointer-events-none opacity-50',
                                )}
                                onClick={goTo(current + 1)}
                            >
                                <span className="hidden sm:block">Suivant</span>
                                <ChevronRight />
                            </PaginationLink>
                        </PaginationItem>
                    </PaginationContent>
                </Pagination>
            )}
        </div>
    );
}

function NoteBlock({
    icon: Icon,
    title,
    children,
}: {
    icon: typeof Notebook;
    title: string;
    children: string;
}) {
    return (
        <div className="flex flex-col gap-1">
            <p className="flex items-center gap-2 text-sm font-medium">
                <Icon className="size-4" aria-hidden="true" />
                {title}
            </p>
            <p className="text-sm break-words whitespace-pre-line text-muted-foreground">
                {children}
            </p>
        </div>
    );
}

/** 1 … 4 5 6 … 12: the first, the last and the neighbours of the current page. */
function pageNumbers(current: number, count: number): (number | null)[] {
    if (count <= 7) {
        return Array.from({ length: count }, (_, index) => index + 1);
    }

    const pages = new Set([1, count, current - 1, current, current + 1]);
    const sorted = [...pages]
        .filter((number) => number >= 1 && number <= count)
        .sort((left, right) => left - right);

    return sorted.flatMap((number, index) =>
        index > 0 && number - sorted[index - 1] > 1 ? [null, number] : [number],
    );
}
