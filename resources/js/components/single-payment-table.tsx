import type { ColumnDef } from '@tanstack/react-table';
import { ReceiptText } from 'reicon-react';
import { DataTable } from '@/components/data-table';
import { DataTableColumnHeader } from '@/components/data-table-column-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    formatCoursePrice,
    paymentMethodLabels,
    type CourseEnrollment,
    type CoursePaymentMethod,
} from '@/lib/course-cohorts';

/** What a payment row needs; course, exam and workshop enrollments all have it. */
export type PaidEnrollment = {
    id: string;
    status: CourseEnrollment['status'];
    amount_cents: number;
    currency: string;
    paid_at: string | null;
    refunded_cents: number;
    has_receipt?: boolean;
    payment_method: CoursePaymentMethod;
};

export function ReceiptButton({ onClick }: { onClick: () => void }) {
    return (
        <Button size="sm" variant="outline" onClick={onClick}>
            <ReceiptText data-icon="inline-start" />
            Reçu
        </Button>
    );
}

/** One payment in full, shown as a one-row table; the receipt opens in a new tab. */
export function SinglePaymentTable<T extends PaidEnrollment>({
    enrollment,
    formatDate,
    receiptUrl,
}: {
    enrollment: T;
    formatDate: (value: string, options: Intl.DateTimeFormatOptions) => string;
    receiptUrl: (id: string) => string;
}) {
    const columns: ColumnDef<T>[] = [
        {
            id: 'payment',
            header: 'Paiement',
            cell: () => (
                <span className="font-medium">Paiement en une fois</span>
            ),
            meta: { label: 'Paiement' },
        },
        {
            accessorKey: 'amount_cents',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Montant" />
            ),
            cell: ({ row }) =>
                formatCoursePrice(
                    row.original.amount_cents,
                    row.original.currency,
                ),
            meta: { label: 'Montant' },
        },
        {
            accessorKey: 'payment_method',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Mode" />
            ),
            cell: ({ row }) => paymentMethodLabels[row.original.payment_method],
            meta: { label: 'Mode' },
        },
        {
            accessorKey: 'paid_at',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Date" />
            ),
            cell: ({ row }) =>
                row.original.paid_at
                    ? formatDate(row.original.paid_at, { dateStyle: 'long' })
                    : '—',
            meta: { label: 'Date' },
        },
        {
            id: 'status',
            header: 'Statut',
            cell: ({ row }) => (
                <Badge variant={row.original.paid_at ? 'default' : 'secondary'}>
                    {row.original.payment_method === 'offer'
                        ? 'Offert'
                        : row.original.paid_at
                          ? 'Payé'
                          : row.original.status === 'processing' ||
                              row.original.status === 'payment_review'
                            ? 'En vérification'
                            : 'Non payé'}
                </Badge>
            ),
            meta: { label: 'Statut' },
        },
        {
            accessorKey: 'refunded_cents',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Remboursement" />
            ),
            cell: ({ row }) =>
                row.original.refunded_cents > 0
                    ? formatCoursePrice(
                          row.original.refunded_cents,
                          row.original.currency,
                      )
                    : '—',
            meta: { label: 'Remboursement' },
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Actions</span>,
            cell: ({ row }) =>
                row.original.has_receipt ? (
                    <ReceiptButton
                        onClick={() =>
                            window.open(
                                receiptUrl(row.original.id),
                                '_blank',
                                'noopener,noreferrer',
                            )
                        }
                    />
                ) : null,
            enableSorting: false,
            enableHiding: false,
            meta: { label: 'Actions' },
        },
    ];

    return <DataTable columns={columns} data={[enrollment]} />;
}
