import { useForm } from '@inertiajs/react';
import { Check, Copy, Crop, Download, FileIcon, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { t } from './i18n';
import Textarea from './textarea';
import type { MediaItem } from './types';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { file, update } from '@/routes/dynamic-content/media';

type Props = {
    directories: string[];
    onCrop: (media: MediaItem) => void;
    onDelete: (media: MediaItem) => void;
};

function MediaForm({
    media,
    directories,
    onCrop,
    onDelete,
    onClose,
}: Props & { media: MediaItem; onClose: () => void }) {
    const form = useForm({
        alt: media.alt ?? '',
        directory: media.directory,
        public: media.public,
    });
    const [copied, setCopied] = useState(false);

    const url = new URL(media.url, window.location.origin).toString();

    function copyUrl(): void {
        void navigator.clipboard.writeText(url).then(() => {
            setCopied(true);
            setTimeout(() => setCopied(false), 1500);
        });
    }

    function submit(event: FormEvent): void {
        event.preventDefault();
        form.submit(update(media.id), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    return (
        <form className="space-y-5" onSubmit={submit}>
            <DialogHeader>
                <DialogTitle className="truncate pr-6">
                    {media.name}
                </DialogTitle>
                <DialogDescription className="font-mono text-xs break-all">
                    {media.path}
                </DialogDescription>
            </DialogHeader>

            <div className="grid gap-5 md:grid-cols-[1fr_1fr]">
                <div className="flex min-h-48 items-center justify-center overflow-hidden rounded-md border bg-[repeating-conic-gradient(var(--color-muted)_0_25%,transparent_0_50%)] bg-size-[16px_16px]">
                    {media.is_image ? (
                        <img
                            src={media.url}
                            alt={media.alt ?? ''}
                            className="max-h-80 object-contain"
                        />
                    ) : (
                        <div className="flex flex-col items-center gap-2 text-muted-foreground">
                            <FileIcon className="size-12" />
                            <span className="font-mono text-sm uppercase">
                                {media.extension || t('media.file')}
                            </span>
                        </div>
                    )}
                </div>

                <div className="grid content-start gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor="media-alt">{t('media.altText')}</Label>
                        <Textarea
                            id="media-alt"
                            value={form.data.alt}
                            rows={3}
                            placeholder={t('media.altPlaceholder')}
                            onChange={(event) =>
                                form.setData('alt', event.target.value)
                            }
                        />
                        <InputError message={form.errors.alt} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="media-directory">
                            {t('media.folder')}
                        </Label>
                        <Input
                            id="media-directory"
                            value={form.data.directory}
                            list="media-directories"
                            className="font-mono"
                            placeholder={t('media.rootFolder')}
                            onChange={(event) =>
                                form.setData('directory', event.target.value)
                            }
                        />
                        <datalist id="media-directories">
                            {directories.map((directory) => (
                                <option key={directory} value={directory} />
                            ))}
                        </datalist>
                        <p className="text-xs text-muted-foreground">
                            {t('media.folderHelp')}
                        </p>
                        <InputError message={form.errors.directory} />
                    </div>

                    <label className="flex items-start gap-3 text-sm">
                        <Checkbox
                            checked={form.data.public}
                            className="mt-0.5"
                            onCheckedChange={(checked) =>
                                form.setData('public', checked === true)
                            }
                        />
                        <span>
                            <span className="font-medium">
                                {t('media.public')}
                            </span>
                            <span className="block text-muted-foreground">
                                {t('media.publicHelp')}
                            </span>
                        </span>
                    </label>

                    <div className="grid gap-2">
                        <Label htmlFor="media-url">{t('media.url')}</Label>
                        <div className="flex gap-2">
                            <Input
                                id="media-url"
                                value={url}
                                readOnly
                                className="font-mono text-xs"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                aria-label={t('media.copyUrl')}
                                onClick={copyUrl}
                            >
                                {copied ? <Check /> : <Copy />}
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <DialogFooter className="gap-2 sm:justify-between">
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="destructive"
                        onClick={() => onDelete(media)}
                    >
                        <Trash2 /> {t('common.delete')}
                    </Button>
                    {media.can_crop && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onCrop(media)}
                        >
                            <Crop /> {t('media.crop')}
                        </Button>
                    )}
                    <Button variant="outline" asChild>
                        <a
                            href={file.url(media.id, {
                                query: { download: 1 },
                            })}
                        >
                            <Download /> {t('media.download')}
                        </a>
                    </Button>
                </div>
                <div className="flex gap-2">
                    <Button type="button" variant="secondary" onClick={onClose}>
                        {t('common.cancel')}
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        {t('common.save')}
                    </Button>
                </div>
            </DialogFooter>
        </form>
    );
}

export default function MediaEditDialog({
    media,
    open,
    onOpenChange,
    ...props
}: Props & {
    media: MediaItem | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[95vh] overflow-y-auto sm:max-w-3xl">
                {media && (
                    <MediaForm
                        key={media.id}
                        {...props}
                        media={media}
                        onClose={() => onOpenChange(false)}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}
