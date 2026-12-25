import {
    Check,
    ChevronLeft,
    ChevronRight,
    FileIcon,
    Folder,
    Lock,
    Search,
    Upload,
} from 'lucide-react';
import { Fragment, useEffect, useRef, useState } from 'react';
import { t } from './i18n';
import { browseMedia, folderTrail, uploadMedia } from './media';
import type { MediaItem, MediaListing } from './types';
import { useContent } from './use-content';
import { useDebouncedChange } from './use-debounced-change';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

type Props = {
    multiple: boolean;
    imagesOnly: boolean;
    /** Folder opened first, uploads go to the folder that is open. */
    directory: string;
    onSelect: (items: MediaItem[]) => void;
};

type Query = { directory: string; search: string; page: number };

function toMessage(error: unknown): string {
    return error instanceof Error ? error.message : String(error);
}

function Picker({
    multiple,
    imagesOnly,
    directory: firstDirectory,
    onSelect,
    onClose,
}: Props & { onClose: () => void }) {
    const { canManageMedia } = useContent();
    const fileInput = useRef<HTMLInputElement>(null);

    const [query, setQuery] = useState<Query>({
        directory: firstDirectory,
        search: '',
        page: 1,
    });
    const [search, setSearch] = useState('');
    const [listing, setListing] = useState<MediaListing | null>(null);
    const [loading, setLoading] = useState(true);
    const [uploading, setUploading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [chosen, setChosen] = useState<MediaItem[]>([]);

    // Every new query loads the list, also when nothing in it changed (after uploading).
    useEffect(() => {
        let latest = true;

        browseMedia({ ...query, images: imagesOnly })
            .then((result) => latest && setListing(result))
            .catch((e: unknown) => latest && setError(toMessage(e)))
            .finally(() => latest && setLoading(false));

        return () => {
            latest = false;
        };
    }, [query, imagesOnly]);

    function load(changes: Partial<Query>): void {
        setQuery({ ...query, page: 1, ...changes });
        setLoading(true);
        setError(null);
    }

    function openFolder(directory: string): void {
        setSearch('');
        load({ directory, search: '' });
    }

    useDebouncedChange(search, (value) => {
        if (value.trim() !== query.search) {
            load({ search: value.trim() });
        }
    });

    const isChosen = (item: MediaItem) => chosen.some((c) => c.id === item.id);

    function toggle(item: MediaItem): void {
        if (isChosen(item)) {
            setChosen(chosen.filter((c) => c.id !== item.id));
        } else {
            setChosen(multiple ? [...chosen, item] : [item]);
        }
    }

    function pick(items: MediaItem[]): void {
        onSelect(items);
        onClose();
    }

    function upload(files: FileList | null): void {
        if (!files?.length) {
            return;
        }

        setUploading(true);
        setError(null);

        uploadMedia(Array.from(files), query.directory)
            .then((items) => {
                const usable = imagesOnly
                    ? items.filter((item) => item.is_image)
                    : items;

                setChosen((current) =>
                    multiple ? [...current, ...usable] : usable.slice(-1),
                );
                openFolder(query.directory);

                if (usable.length < items.length) {
                    setError(t('media.pickOnlyImages'));
                }
            })
            .catch((e: unknown) => setError(toMessage(e)))
            .finally(() => {
                setUploading(false);

                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            });
    }

    return (
        <>
            <DialogHeader>
                <DialogTitle>
                    {multiple ? t('media.pickMany') : t('media.pickOne')}
                </DialogTitle>
                <DialogDescription>
                    {canManageMedia
                        ? t(
                              imagesOnly
                                  ? 'media.pickOrUploadImages'
                                  : 'media.pickOrUploadFiles',
                          )
                        : t(
                              imagesOnly
                                  ? 'media.pickImages'
                                  : 'media.pickFiles',
                          )}
                </DialogDescription>
            </DialogHeader>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <nav
                    className="flex flex-wrap items-center gap-1 text-sm"
                    aria-label={t('media.folder')}
                >
                    <button
                        type="button"
                        className="rounded px-1.5 py-0.5 hover:bg-muted"
                        onClick={() => openFolder('')}
                    >
                        {t('media.all')}
                    </button>
                    {folderTrail(query.directory).map((part) => (
                        <Fragment key={part.path}>
                            <ChevronRight className="size-3.5 text-muted-foreground" />
                            <button
                                type="button"
                                className="rounded px-1.5 py-0.5 hover:bg-muted"
                                onClick={() => openFolder(part.path)}
                            >
                                {part.name}
                            </button>
                        </Fragment>
                    ))}
                </nav>
                <div className="flex flex-wrap gap-2">
                    <div className="relative w-full sm:w-56">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            value={search}
                            placeholder={t('media.searchPlaceholder')}
                            className="pl-8"
                            aria-label={t('media.searchMedia')}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    </div>
                    {canManageMedia && (
                        <>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={uploading}
                                onClick={() => fileInput.current?.click()}
                            >
                                {uploading ? <Spinner /> : <Upload />}
                                {t('media.upload')}
                            </Button>
                            <input
                                ref={fileInput}
                                type="file"
                                className="hidden"
                                multiple={multiple}
                                accept={imagesOnly ? 'image/*' : undefined}
                                onChange={(event) => upload(event.target.files)}
                            />
                        </>
                    )}
                </div>
            </div>

            <InputError message={error ?? undefined} />

            <div className="min-h-64 flex-1 overflow-y-auto">
                {loading && !listing && (
                    <div className="flex h-64 items-center justify-center">
                        <Spinner />
                    </div>
                )}

                {listing && listing.folders.length > 0 && (
                    <div className="mb-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        {listing.folders.map((folder) => (
                            <button
                                key={folder.path}
                                type="button"
                                className="flex items-center gap-2 rounded-md border px-3 py-2 text-left text-sm hover:bg-muted/50"
                                onClick={() => openFolder(folder.path)}
                            >
                                <Folder className="size-4 shrink-0 text-muted-foreground" />
                                <span className="truncate">{folder.name}</span>
                            </button>
                        ))}
                    </div>
                )}

                {listing && listing.media.data.length > 0 && (
                    <div
                        className={cn(
                            'grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6',
                            loading && 'opacity-60',
                        )}
                    >
                        {listing.media.data.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                className={cn(
                                    'relative overflow-hidden rounded-md border text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                    isChosen(item) &&
                                        'border-primary ring-2 ring-primary',
                                )}
                                aria-pressed={isChosen(item)}
                                onClick={() => toggle(item)}
                                onDoubleClick={() => {
                                    if (!multiple) {
                                        pick([item]);
                                    }
                                }}
                            >
                                <div className="flex aspect-square items-center justify-center bg-muted/50">
                                    {item.is_image ? (
                                        <img
                                            src={item.url}
                                            alt={item.alt ?? ''}
                                            loading="lazy"
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <FileIcon className="size-8 text-muted-foreground" />
                                    )}
                                </div>
                                <div className="flex items-center gap-1 px-2 py-1.5">
                                    {!item.public && (
                                        <Lock className="size-3 shrink-0 text-muted-foreground" />
                                    )}
                                    <span className="truncate text-xs">
                                        {item.name}
                                    </span>
                                </div>
                                {isChosen(item) && (
                                    <span className="absolute top-1.5 right-1.5 flex size-5 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                        <Check className="size-3.5" />
                                    </span>
                                )}
                            </button>
                        ))}
                    </div>
                )}

                {listing &&
                    listing.media.data.length === 0 &&
                    listing.folders.length === 0 && (
                        <p className="py-16 text-center text-sm text-muted-foreground">
                            {query.search
                                ? t('media.noResults')
                                : canManageMedia
                                  ? t('media.pickEmptyUpload')
                                  : t('media.pickEmpty')}
                        </p>
                    )}

                {listing && listing.media.last_page > 1 && (
                    <div className="mt-3 flex items-center justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={query.page <= 1}
                            onClick={() => load({ page: query.page - 1 })}
                        >
                            <ChevronLeft /> {t('common.previous')}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={query.page >= listing.media.last_page}
                            onClick={() => load({ page: query.page + 1 })}
                        >
                            {t('common.next')} <ChevronRight />
                        </Button>
                    </div>
                )}
            </div>

            <DialogFooter className="gap-2">
                <Button type="button" variant="secondary" onClick={onClose}>
                    {t('common.cancel')}
                </Button>
                <Button
                    type="button"
                    disabled={chosen.length === 0}
                    onClick={() => pick(chosen)}
                >
                    {t('media.use', { count: Math.max(chosen.length, 1) })}
                </Button>
            </DialogFooter>
        </>
    );
}

export default function MediaPicker({
    open,
    onOpenChange,
    ...props
}: Props & { open: boolean; onOpenChange: (open: boolean) => void }) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90vh] flex-col sm:max-w-4xl">
                <Picker {...props} onClose={() => onOpenChange(false)} />
            </DialogContent>
        </Dialog>
    );
}
