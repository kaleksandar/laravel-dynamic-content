import { FileIcon, ImagePlus, Lock, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useCache } from '../cache';
import { t } from '../i18n';
import { ensureMedia, mediaCache } from '../media';
import MediaPicker from '../media-picker';
import type { EntryValue, MediaItem } from '../types';
import type { FieldInputProps } from './types';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

function toIds(value: EntryValue | undefined): number[] {
    return (Array.isArray(value) ? value : [value ?? ''])
        .map(Number)
        .filter((id) => Number.isFinite(id) && id > 0);
}

/** Value: a media id, or a list of ids for multiple fields. */
export default function MediaInput({
    field,
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    const cache = useCache(mediaCache);
    const [pickerOpen, setPickerOpen] = useState(false);
    const [failed, setFailed] = useState(false);

    const ids = toIds(value);

    useEffect(() => {
        ensureMedia(toIds(value)).catch(() => setFailed(true));
    }, [value]);

    function change(next: number[]): void {
        onChange(field.multiple ? next.map(String) : (next[0] ?? null));
    }

    function onSelect(items: MediaItem[]): void {
        const chosen = items.map((item) => item.id);

        change(
            field.multiple
                ? [...new Set([...ids, ...chosen])]
                : chosen.slice(0, 1),
        );
    }

    return (
        <div className="grid gap-2">
            {ids.length > 0 && (
                <div
                    className={cn(
                        'flex flex-wrap gap-2 rounded-md',
                        invalid && 'ring-2 ring-destructive/40',
                    )}
                >
                    {ids.map((mediaId) => {
                        const media = cache.get(mediaId);

                        return (
                            <div
                                key={mediaId}
                                className="group relative w-28 overflow-hidden rounded-md border"
                            >
                                <div className="flex aspect-square items-center justify-center bg-muted/50">
                                    {media?.is_image ? (
                                        <img
                                            src={media.url}
                                            alt={media.alt ?? ''}
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <FileIcon className="size-8 text-muted-foreground" />
                                    )}
                                </div>
                                <div className="flex items-center gap-1 px-1.5 py-1">
                                    {media && !media.public && (
                                        <Lock className="size-3 shrink-0 text-muted-foreground" />
                                    )}
                                    <span
                                        className="truncate text-xs"
                                        title={media?.path ?? `#${mediaId}`}
                                    >
                                        {media?.name ??
                                            (failed
                                                ? t('media.missing', {
                                                      id: mediaId,
                                                  })
                                                : t('common.loading'))}
                                    </span>
                                </div>
                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="icon"
                                    className="absolute top-1 right-1 size-6 opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100"
                                    aria-label={t('common.removeNamed', {
                                        name: media?.name ?? t('media.file'),
                                    })}
                                    onClick={() =>
                                        change(ids.filter((i) => i !== mediaId))
                                    }
                                >
                                    <X />
                                </Button>
                            </div>
                        );
                    })}
                </div>
            )}

            <div>
                <Button
                    id={id}
                    type="button"
                    variant="outline"
                    size="sm"
                    aria-invalid={invalid || undefined}
                    onClick={() => setPickerOpen(true)}
                >
                    <ImagePlus />
                    {field.multiple
                        ? t('media.addFiles')
                        : ids.length > 0
                          ? t('media.replaceFile')
                          : t('media.chooseFile')}
                </Button>
            </div>

            <MediaPicker
                open={pickerOpen}
                onOpenChange={setPickerOpen}
                multiple={field.multiple}
                imagesOnly={(field.settings?.accept ?? 'images') === 'images'}
                directory={String(field.settings?.directory ?? '')}
                onSelect={onSelect}
            />
        </div>
    );
}
