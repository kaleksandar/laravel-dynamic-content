import { useForm } from '@inertiajs/react';
import { Upload, X } from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { t } from './i18n';
import { folderLabel } from './media';
import { Trans } from './trans';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { store } from '@/routes/dynamic-content/media';

type Props = {
    directory: string;
    /** In KB. */
    maxSize: number;
    /** Files dropped on the page before the dialog opened. */
    initialFiles?: File[];
};

function formatSize(bytes: number): string {
    return bytes > 1024 * 1024
        ? `${(bytes / 1024 / 1024).toFixed(1)} MB`
        : `${Math.ceil(bytes / 1024)} KB`;
}

function UploadForm({
    directory,
    maxSize,
    initialFiles = [],
    onClose,
}: Props & { onClose: () => void }) {
    const form = useForm<{ files: File[]; directory: string; public: boolean }>(
        { files: initialFiles, directory, public: true },
    );
    const { files } = form.data;
    const input = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);

    const tooLarge = (file: File) => file.size > maxSize * 1024;

    const fileErrors = Object.entries(
        form.errors as Record<string, string | undefined>,
    )
        .filter(([key]) => key.startsWith('files.'))
        .map(([key, message]) => {
            const file = files[Number(key.split('.')[1])];

            return file ? `${file.name}: ${message}` : message;
        });

    function add(added: FileList | null): void {
        form.setData('files', [...files, ...Array.from(added ?? [])]);
    }

    function submit(event: FormEvent): void {
        event.preventDefault();
        form.submit(store(), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    return (
        <form className="space-y-5" onSubmit={submit}>
            <DialogHeader>
                <DialogTitle>{t('media.uploadFiles')}</DialogTitle>
                <DialogDescription>
                    <Trans
                        message="media.uploadDescription"
                        values={{
                            folder: (
                                <span className="font-mono">
                                    {folderLabel(directory)}
                                </span>
                            ),
                            size: formatSize(maxSize * 1024),
                        }}
                    />
                </DialogDescription>
            </DialogHeader>

            <button
                type="button"
                className={cn(
                    'flex w-full flex-col items-center gap-2 rounded-md border-2 border-dashed px-4 py-8 text-sm text-muted-foreground transition-colors',
                    dragging
                        ? 'border-primary bg-primary/5'
                        : 'hover:bg-muted/50',
                )}
                onClick={() => input.current?.click()}
                onDragOver={(event) => {
                    event.preventDefault();
                    setDragging(true);
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={(event) => {
                    event.preventDefault();
                    setDragging(false);
                    add(event.dataTransfer.files);
                }}
            >
                <Upload className="size-6" />
                {t('media.dropOrClick')}
            </button>
            <input
                ref={input}
                type="file"
                multiple
                className="hidden"
                onChange={(event) => {
                    add(event.target.files);
                    event.target.value = '';
                }}
            />

            {files.length > 0 && (
                <ul className="max-h-48 divide-y overflow-y-auto rounded-md border text-sm">
                    {files.map((file, index) => (
                        <li
                            key={`${file.name}-${index}`}
                            className="flex items-center gap-2 px-3 py-1.5"
                        >
                            <span className="flex-1 truncate">{file.name}</span>
                            <span
                                className={cn(
                                    'text-xs',
                                    tooLarge(file)
                                        ? 'text-destructive'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {formatSize(file.size)}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="size-7"
                                aria-label={t('common.removeNamed', {
                                    name: file.name,
                                })}
                                onClick={() =>
                                    form.setData(
                                        'files',
                                        files.filter((_, i) => i !== index),
                                    )
                                }
                            >
                                <X />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}

            <label className="flex items-start gap-3 text-sm">
                <Checkbox
                    checked={form.data.public}
                    className="mt-0.5"
                    onCheckedChange={(checked) =>
                        form.setData('public', checked === true)
                    }
                />
                <span>
                    <span className="font-medium">{t('media.public')}</span>
                    <span className="block text-muted-foreground">
                        {t('media.uploadPublicHelp')}
                    </span>
                </span>
            </label>

            {form.progress && (
                <div className="h-1.5 rounded bg-muted">
                    <div
                        className="h-full rounded bg-primary transition-[width]"
                        style={{ width: `${form.progress.percentage ?? 0}%` }}
                    />
                </div>
            )}

            <InputError message={form.errors.files} />
            {fileErrors.map((message) => (
                <InputError key={message} message={message} />
            ))}

            <DialogFooter className="gap-2">
                <Button type="button" variant="secondary" onClick={onClose}>
                    {t('common.cancel')}
                </Button>
                <Button
                    type="submit"
                    disabled={
                        form.processing ||
                        files.length === 0 ||
                        files.some(tooLarge)
                    }
                >
                    {files.length > 0
                        ? t('media.uploadCount', { count: files.length })
                        : t('media.uploadFiles')}
                </Button>
            </DialogFooter>
        </form>
    );
}

export default function MediaUploadDialog({
    open,
    onOpenChange,
    ...props
}: Props & { open: boolean; onOpenChange: (open: boolean) => void }) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <UploadForm {...props} onClose={() => onOpenChange(false)} />
            </DialogContent>
        </Dialog>
    );
}
