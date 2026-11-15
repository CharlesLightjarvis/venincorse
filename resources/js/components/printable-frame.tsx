import { useState } from 'react';
import { ArrowLeft, Printer } from 'reicon-react';
import { Button } from '@/components/ui/button';

type PrintableFrameProps = {
    src: string;
    title: string;
    description?: string;
    onBack?: () => void;
    backLabel?: string;
};

/** A server-rendered document (a receipt) shown inside the page, printable or saved as PDF from here. */
export function PrintableFrame({
    src,
    title,
    description,
    onBack,
    backLabel = 'Retour',
}: PrintableFrameProps) {
    const [frame, setFrame] = useState<HTMLIFrameElement | null>(null);

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex flex-wrap items-center gap-3">
                    {onBack && (
                        <Button variant="outline" size="sm" onClick={onBack}>
                            <ArrowLeft data-icon="inline-start" />
                            {backLabel}
                        </Button>
                    )}
                    <div>
                        <h2 className="font-semibold">{title}</h2>
                        {description && (
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>
                </div>
                <Button
                    onClick={() => frame?.contentWindow?.print()}
                    disabled={!frame}
                >
                    <Printer data-icon="inline-start" />
                    Imprimer ou enregistrer en PDF
                </Button>
            </div>
            <iframe
                ref={setFrame}
                src={src}
                title={title}
                className="h-[calc(100vh-12rem)] min-h-[32rem] w-full rounded-lg border border-border"
            />
        </div>
    );
}
