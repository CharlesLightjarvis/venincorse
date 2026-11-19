import type { ColumnDef } from '@tanstack/react-table';
import type { ComponentType } from 'react';
import {
    Document,
    Download,
    File,
    FilePdf,
    FileText,
    FileZip,
    Image,
    More,
    Music,
    VideoPlay,
} from 'reicon-react';
import { DataTable } from '@/components/data-table';
import { DataTableColumnHeader } from '@/components/data-table-column-header';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

/** One file shared with the student: a manual, a support, later audio or archives. */
export type SharedFile = {
    id: number | string;
    name: string;
    /** The original file name, used for its extension and kind. */
    original_name: string;
    size: number;
    updated_at: string;
    url: string;
};

type FileKind = {
    label: string;
    icon: ComponentType<{ className?: string }>;
    className: string;
};

const kinds: Record<string, FileKind> = {
    pdf: { label: 'PDF', icon: FilePdf, className: 'text-red-500' },
    doc: { label: 'Document', icon: FileText, className: 'text-blue-500' },
    sheet: { label: 'Tableur', icon: Document, className: 'text-green-600' },
    slides: {
        label: 'Présentation',
        icon: Document,
        className: 'text-orange-500',
    },
    text: { label: 'Texte', icon: FileText, className: 'text-sky-500' },
    archive: { label: 'Archive', icon: FileZip, className: 'text-amber-600' },
    audio: { label: 'Audio', icon: Music, className: 'text-purple-500' },
    video: { label: 'Vidéo', icon: VideoPlay, className: 'text-pink-500' },
    image: { label: 'Image', icon: Image, className: 'text-teal-500' },
    other: {
        label: 'Fichier',
        icon: File,
        className: 'text-muted-foreground',
    },
};

const extensions: Record<string, keyof typeof kinds> = {
    pdf: 'pdf',
    doc: 'doc',
    docx: 'doc',
    odt: 'doc',
    rtf: 'doc',
    xls: 'sheet',
    xlsx: 'sheet',
    ods: 'sheet',
    csv: 'sheet',
    ppt: 'slides',
    pptx: 'slides',
    odp: 'slides',
    txt: 'text',
    md: 'text',
    zip: 'archive',
    rar: 'archive',
    '7z': 'archive',
    tar: 'archive',
    gz: 'archive',
    mp3: 'audio',
    wav: 'audio',
    m4a: 'audio',
    ogg: 'audio',
    aac: 'audio',
    flac: 'audio',
    mp4: 'video',
    mov: 'video',
    webm: 'video',
    mkv: 'video',
    avi: 'video',
    jpg: 'image',
    jpeg: 'image',
    png: 'image',
    gif: 'image',
    webp: 'image',
    svg: 'image',
};

export function fileExtension(name: string): string {
    const dot = name.lastIndexOf('.');

    return dot === -1 ? '' : name.slice(dot + 1).toLowerCase();
}

export function fileKind(name: string): FileKind {
    return kinds[extensions[fileExtension(name)] ?? 'other'];
}

/** "596 Ko", "2,2 Mo" */
export function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} octets`;
    }
    const units = ['Ko', 'Mo', 'Go'];
    let value = bytes / 1024;
    let unit = 0;
    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }

    return `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: value < 10 ? 1 : 0 }).format(value)} ${units[unit]}`;
}

function openFile(url: string): void {
    window.open(url, '_blank', 'noopener,noreferrer');
}

/** The student's files, listed like a drive: name with its kind icon, kind, last change, size and actions. */
export function FileTable({ files }: { files: SharedFile[] }) {
    const columns: ColumnDef<SharedFile>[] = [
        {
            accessorKey: 'name',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Nom" />
            ),
            cell: ({ row }) => {
                const kind = fileKind(row.original.original_name);
                const extension = fileExtension(row.original.original_name);

                return (
                    <span className="flex min-w-0 items-center gap-3">
                        <kind.icon
                            className={`size-5 shrink-0 ${kind.className}`}
                        />
                        <span className="truncate font-medium">
                            {row.original.name}
                            {extension && (
                                <span className="text-muted-foreground">
                                    .{extension}
                                </span>
                            )}
                        </span>
                    </span>
                );
            },
            meta: { label: 'Nom' },
        },
        {
            id: 'kind',
            accessorFn: (file) => fileKind(file.original_name).label,
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Type" />
            ),
            meta: { label: 'Type' },
        },
        {
            accessorKey: 'updated_at',
            header: ({ column }) => (
                <DataTableColumnHeader
                    column={column}
                    title="Date de modification"
                />
            ),
            cell: ({ row }) =>
                new Intl.DateTimeFormat('fr-FR', {
                    dateStyle: 'medium',
                }).format(new Date(row.original.updated_at)),
            meta: { label: 'Date de modification' },
        },
        {
            accessorKey: 'size',
            header: ({ column }) => (
                <DataTableColumnHeader column={column} title="Taille" />
            ),
            cell: ({ row }) => formatFileSize(row.original.size),
            meta: { label: 'Taille' },
        },
        {
            id: 'actions',
            header: () => <span className="sr-only">Actions</span>,
            cell: ({ row }) => (
                <div
                    className="flex justify-end"
                    onClick={(event) => event.stopPropagation()}
                >
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={`Actions pour ${row.original.name}`}
                            >
                                <More className="rotate-90" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem
                                onSelect={() => openFile(row.original.url)}
                            >
                                <File />
                                Ouvrir
                            </DropdownMenuItem>
                            <DropdownMenuItem asChild>
                                <a
                                    href={row.original.url}
                                    download={row.original.original_name}
                                >
                                    <Download />
                                    Télécharger
                                </a>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            ),
            enableSorting: false,
            enableHiding: false,
            meta: { label: 'Actions' },
        },
    ];

    return (
        <DataTable
            columns={columns}
            data={files}
            searchFilter={{
                columnIds: ['name'],
                placeholder: 'Rechercher un fichier…',
            }}
            onRowClick={(row) => openFile(row.original.url)}
        />
    );
}
