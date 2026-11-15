import type { ColumnDef } from '@tanstack/react-table';
import { DataTable } from '@/components/data-table';
import { DataTableColumnHeader } from '@/components/data-table-column-header';
import { Badge } from '@/components/ui/badge';
import {
    attendanceStatusLabels,
    type CourseAttendanceStatus,
    type CourseSession,
} from '@/lib/course-cohorts';

/** A student's own status at each session that started, shared by every offer's student page. */
export function StudentAttendanceTable({
    sessions,
    attendances,
    formatDate,
}: {
    sessions: CourseSession[];
    attendances: Map<number, CourseAttendanceStatus>;
    formatDate: (value: string, options: Intl.DateTimeFormatOptions) => string;
}) {
    const columns: ColumnDef<CourseSession>[] = [
        {
            accessorKey: 'position',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Séance" />
            ),
            cell: ({ row }) => (
                <span className="font-medium">
                    Séance {row.original.position}
                </span>
            ),
            meta: { label: 'Séance' },
        },
        {
            accessorKey: 'starts_at',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Date" />
            ),
            cell: ({ row }) =>
                formatDate(row.original.starts_at, { dateStyle: 'long' }),
            meta: { label: 'Date' },
        },
        {
            id: 'time',
            accessorFn: (session) => session.starts_at,
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Heure" />
            ),
            cell: ({ row }) =>
                formatDate(row.original.starts_at, { timeStyle: 'short' }),
            meta: { label: 'Heure' },
        },
        {
            accessorKey: 'duration_minutes',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Durée" />
            ),
            cell: ({ row }) =>
                `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(row.original.duration_minutes / 60)} h`,
            meta: { label: 'Durée' },
        },
        {
            id: 'status',
            accessorFn: (session) => attendances.get(session.id) ?? 'pending',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Présence" />
            ),
            cell: ({ row }) => {
                const status = attendances.get(row.original.id);

                return (
                    <Badge
                        variant={
                            status === 'absent'
                                ? 'destructive'
                                : status
                                  ? 'outline'
                                  : 'secondary'
                        }
                    >
                        {status
                            ? attendanceStatusLabels[status]
                            : 'Appel en attente'}
                    </Badge>
                );
            },
            filterFn: (row, id, value: string[]) =>
                value.includes(String(row.getValue(id))),
            meta: { label: 'Présence' },
        },
    ];

    return (
        <DataTable
            columns={columns}
            data={sessions}
            facetedFilters={[
                {
                    columnId: 'status',
                    title: 'Présence',
                    options: [
                        {
                            value: 'present',
                            label: attendanceStatusLabels.present,
                        },
                        {
                            value: 'absent',
                            label: attendanceStatusLabels.absent,
                        },
                        {
                            value: 'excused',
                            label: attendanceStatusLabels.excused,
                        },
                        { value: 'pending', label: 'Appel en attente' },
                    ],
                },
            ]}
        />
    );
}
