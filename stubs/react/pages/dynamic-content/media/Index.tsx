import { Head, Link, router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Crop,
    FileIcon,
    Folder,
    FolderPlus,
    Lock,
    Pencil,
    Search,
    Trash2,
    Upload,
} from 'lucide-react';
import { Fragment, useState } from 'react';
import type { FormEvent } from 'react';
import ConfirmDialog from '@/components/dynamic-content/confirm-dialog';
import { t } from '@/components/dynamic-content/i18n';
import { folderLabel, folderTrail } from '@/components/dynamic-content/media';
import MediaCropDialog from '@/components/dynamic-content/media-crop-dialog';
import MediaEditDialog from '@/components/dynamic-content/media-edit-dialog';
import MediaUploadDialog from '@/components/dynamic-content/media-upload-dialog';
import type {
    MediaItem,
    MediaListing,
} from '@/components/dynamic-content/types';
import { useDebouncedChange } from '@/components/dynamic-content/use-debounced-change';
import Heading from '@/components/heading';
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
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { destroy, index } from '@/routes/dynamic-content/media';

function folderUrl(directory: string): string {
    return index.url({ query: { directory: directory || undefined } });
}

/** Folders exist once they contain a file, so this opens the (empty) folder. */
function NewFolderForm({
    parent,
    onClose,
}: {
    parent: string;
    onClose: () => void;
}) {
    const [name, setName] = useState('');
    const [error, setError] = useState<string>();

    function submit(event: FormEvent): void {
        event.preventDefault();

        const folder = name.trim().replace(/^\/+|\/+$/g, '');

        if (folder === '') {
            setError(t('media.folderRequired'));

            return;
        }

        onClose();
        router.visit(folderUrl(parent ? `${parent}/${folder}` : folder));
    }

    return (
        <form className="space-y-5" onSubmit={submit}>
            <DialogHeader>
                <DialogTitle>{t('media.newFolder')}</DialogTitle>
                <DialogDescription>
                    {t('media.newFolderDescription', {
                        folder: folderLabel(parent),
                    })}
                </DialogDescription>
            </DialogHeader>
            <div className="grid gap-2">
                <Label htmlFor="folder-name">{t('common.name')}</Label>
                <Input
                    id="folder-name"
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                />
                <InputError message={error} />
            </div>
            <DialogFooter className="gap-2">
                <Button type="button" variant="secondary" onClick={onClose}>
                    {t('common.cancel')}
                </Button>
                <Button type="submit">{t('media.openFolder')}</Button>
            </DialogFooter>
        </form>
    );
}

export default function MediaIndex({
    media,
    folders,
    filters,
    maxSize,
    directories,
}: MediaListing & { directories: string[] }) {
    const searching = filters.search !== '';
    const trail = folderTrail(filters.directory);

    /* ---------------- Search ---------------- */

    const [search, setSearch] = useState(filters.search);

    useDebouncedChange(search, (value) =>
        router.get(
            index.url({
                query: {
                    directory: filters.directory || undefined,
                    search: value.trim() || undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        ),
    );

    /* ---------------- Folder and upload ---------------- */

    const [folderOpen, setFolderOpen] = useState(false);
    const [uploadOpen, setUploadOpen] = useState(false);
    const [droppedFiles, setDroppedFiles] = useState<File[]>([]);
    const [dragging, setDragging] = useState(false);

    function openUpload(files: File[] = []): void {
        setDroppedFiles(files);
        setUploadOpen(true);
    }

    /* ---------------- Edit / crop / delete ---------------- */

    const [selected, setSelected] = useState<MediaItem | null>(null);
    const [dialog, setDialog] = useState<'edit' | 'crop' | 'delete' | null>(
        null,
    );
    const [deleting, setDeleting] = useState(false);

    // Keep the open dialog in sync after a save reloads the page props.
    const current =
        media.data.find((item) => item.id === selected?.id) ?? selected;

    function openDialog(name: typeof dialog, item: MediaItem): void {
        setSelected(item);
        setDialog(name);
    }

    function closeDialog(open: boolean): void {
        if (!open) {
            setDialog(null);
        }
    }

    function deleteMedia(): void {
        if (!selected) {
            return;
        }

        router.visit(destroy(selected.id), {
            preserveScroll: true,
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                setDialog(null);
            },
        });
    }

    return (
        <>
            <Head title={t('common.media')} />

            <div
                className="relative flex h-full flex-1 flex-col gap-6 p-4"
                onDragOver={(event) => {
                    event.preventDefault();

                    if (
                        event.dataTransfer.types.includes('Files') &&
                        !uploadOpen
                    ) {
                        setDragging(true);
                    }
                }}
                onDragLeave={(event) => {
                    if (event.target === event.currentTarget) {
                        setDragging(false);
                    }
                }}
                onDrop={(event) => {
                    event.preventDefault();
                    setDragging(false);

                    if (event.dataTransfer.files.length > 0) {
                        openUpload(Array.from(event.dataTransfer.files));
                    }
                }}
            >
                {dragging && (
                    <div className="pointer-events-none absolute inset-2 z-10 flex items-center justify-center rounded-xl border-2 border-dashed border-primary bg-primary/5 text-sm font-medium text-primary">
                        {t('media.dropToFolder', {
                            folder: folderLabel(filters.directory),
                        })}
                    </div>
                )}

                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={t('common.media')}
                        description={t('media.description')}
                    />

                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setFolderOpen(true)}
                        >
                            <FolderPlus /> {t('media.newFolder')}
                        </Button>
                        <Button onClick={() => openUpload()}>
                            <Upload /> {t('media.upload')}
                        </Button>
                    </div>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <nav
                        className="flex flex-wrap items-center gap-1 text-sm"
                        aria-label={t('media.folder')}
                    >
                        {searching ? (
                            <span className="text-muted-foreground">
                                {t('media.searchResults')}
                            </span>
                        ) : (
                            <>
                                <Link
                                    href={folderUrl('')}
                                    className={cn(
                                        'rounded px-1.5 py-0.5 hover:bg-muted',
                                        trail.length === 0 && 'font-medium',
                                    )}
                                >
                                    {t('media.all')}
                                </Link>
                                {trail.map((part, i) => (
                                    <Fragment key={part.path}>
                                        <ChevronRight className="size-3.5 text-muted-foreground" />
                                        <Link
                                            href={folderUrl(part.path)}
                                            className={cn(
                                                'rounded px-1.5 py-0.5 hover:bg-muted',
                                                i === trail.length - 1 &&
                                                    'font-medium',
                                            )}
                                        >
                                            {part.name}
                                        </Link>
                                    </Fragment>
                                ))}
                            </>
                        )}
                    </nav>

                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            value={search}
                            placeholder={t('media.search')}
                            className="pl-8"
                            aria-label={t('media.search')}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                    </div>
                </div>

                {folders.length > 0 && (
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
                        {folders.map((folder) => (
                            <Link
                                key={folder.path}
                                href={folderUrl(folder.path)}
                                className="flex items-center gap-3 rounded-lg border px-3 py-2.5 transition-colors hover:bg-muted/50"
                            >
                                <Folder className="size-5 shrink-0 text-muted-foreground" />
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-sm font-medium">
                                        {folder.name}
                                    </span>
                                    <span className="block text-xs text-muted-foreground">
                                        {t('media.fileCount', {
                                            count: folder.count,
                                        })}
                                    </span>
                                </span>
                            </Link>
                        ))}
                    </div>
                )}

                {media.data.length > 0 && (
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
                        {media.data.map((item) => (
                            <div
                                key={item.id}
                                className="group relative overflow-hidden rounded-lg border"
                            >
                                <button
                                    type="button"
                                    className="block w-full text-left"
                                    onClick={() => openDialog('edit', item)}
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
                                            <div className="flex flex-col items-center gap-1 text-muted-foreground">
                                                <FileIcon className="size-10" />
                                                <span className="font-mono text-xs uppercase">
                                                    {item.extension ||
                                                        t('media.file')}
                                                </span>
                                            </div>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-1.5 px-2.5 py-2">
                                        {!item.public && (
                                            <Lock
                                                className="size-3.5 shrink-0 text-muted-foreground"
                                                aria-label={t('media.private')}
                                            />
                                        )}
                                        <span
                                            className="truncate text-sm"
                                            title={item.name}
                                        >
                                            {item.name}
                                        </span>
                                    </div>
                                    {searching && item.directory && (
                                        <div className="-mt-1.5 truncate px-2.5 pb-2 font-mono text-xs text-muted-foreground">
                                            {item.directory}
                                        </div>
                                    )}
                                </button>

                                <div className="absolute top-2 right-2 flex gap-1 opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100">
                                    <Button
                                        variant="secondary"
                                        size="icon"
                                        className="size-7"
                                        aria-label={t('common.editNamed', {
                                            name: item.name,
                                        })}
                                        onClick={() => openDialog('edit', item)}
                                    >
                                        <Pencil />
                                    </Button>
                                    {item.can_crop && (
                                        <Button
                                            variant="secondary"
                                            size="icon"
                                            className="size-7"
                                            aria-label={t('media.cropNamed', {
                                                name: item.name,
                                            })}
                                            onClick={() =>
                                                openDialog('crop', item)
                                            }
                                        >
                                            <Crop />
                                        </Button>
                                    )}
                                    <Button
                                        variant="secondary"
                                        size="icon"
                                        className="size-7 text-destructive"
                                        aria-label={t('common.deleteNamed', {
                                            name: item.name,
                                        })}
                                        onClick={() =>
                                            openDialog('delete', item)
                                        }
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                {media.data.length === 0 && folders.length === 0 && (
                    <div className="flex flex-1 flex-col items-center justify-center gap-3 rounded-xl border border-dashed p-10 text-center">
                        <Upload className="size-8 text-muted-foreground" />
                        <p className="text-sm text-muted-foreground">
                            {searching
                                ? t('media.noResults')
                                : t('media.folderEmpty')}
                        </p>
                        {!searching && (
                            <Button
                                variant="outline"
                                onClick={() => openUpload()}
                            >
                                <Upload /> {t('media.uploadFiles')}
                            </Button>
                        )}
                    </div>
                )}

                {media.last_page > 1 && (
                    <div className="flex items-center justify-between gap-4 text-sm text-muted-foreground">
                        <span>
                            {t('media.range', {
                                from: media.from,
                                to: media.to,
                                total: media.total,
                            })}
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!media.prev_page_url}
                                onClick={() =>
                                    media.prev_page_url &&
                                    router.visit(media.prev_page_url, {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                <ChevronLeft /> {t('common.previous')}
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={!media.next_page_url}
                                onClick={() =>
                                    media.next_page_url &&
                                    router.visit(media.next_page_url, {
                                        preserveScroll: true,
                                    })
                                }
                            >
                                {t('common.next')} <ChevronRight />
                            </Button>
                        </div>
                    </div>
                )}
            </div>

            <Dialog open={folderOpen} onOpenChange={setFolderOpen}>
                <DialogContent className="sm:max-w-md">
                    <NewFolderForm
                        parent={filters.directory}
                        onClose={() => setFolderOpen(false)}
                    />
                </DialogContent>
            </Dialog>

            <MediaUploadDialog
                open={uploadOpen}
                onOpenChange={setUploadOpen}
                directory={filters.directory}
                maxSize={maxSize}
                initialFiles={droppedFiles}
            />

            <MediaEditDialog
                open={dialog === 'edit'}
                onOpenChange={closeDialog}
                media={current}
                directories={directories}
                onCrop={(item) => openDialog('crop', item)}
                onDelete={(item) => openDialog('delete', item)}
            />

            <MediaCropDialog
                open={dialog === 'crop'}
                onOpenChange={closeDialog}
                media={current}
            />

            <ConfirmDialog
                open={dialog === 'delete'}
                onOpenChange={closeDialog}
                title={t('media.deleteTitle')}
                description={t('media.deleteConfirm', { name: current?.name })}
                processing={deleting}
                onConfirm={deleteMedia}
            />
        </>
    );
}

MediaIndex.layout = {
    breadcrumbs: [{ title: t('common.media'), href: index() }],
};
