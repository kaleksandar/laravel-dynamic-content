import { createCache } from './cache';
import { request } from './http';
import { t } from './i18n';
import type { MediaItem, MediaListing } from './types';
import { browse, lookup, store } from '@/routes/dynamic-content/media';

/** Media items already loaded, shared by every media input on the page. */
export const mediaCache = createCache<number, MediaItem>();

export function rememberMedia(
    items: Record<string | number, MediaItem> | MediaItem[] | null | undefined,
): void {
    for (const item of Object.values(items ?? {})) {
        mediaCache.set(item.id, item);
    }
}

/** Load media that are not in the cache yet. */
export async function ensureMedia(ids: number[]): Promise<void> {
    const missing = [...new Set(ids)].filter(
        (id) => Number.isFinite(id) && !mediaCache.has(id),
    );

    if (missing.length === 0) {
        return;
    }

    const items = await request<Record<string, MediaItem>>(
        lookup.url({ query: { ids: missing } }),
    );
    rememberMedia(items);
}

export async function browseMedia(query: {
    directory?: string;
    search?: string;
    page?: number;
    images?: boolean;
}): Promise<MediaListing> {
    const listing = await request<MediaListing>(
        browse.url({
            query: {
                directory: query.directory || undefined,
                search: query.search || undefined,
                page: query.page && query.page > 1 ? query.page : undefined,
                images: query.images ? 1 : undefined,
            },
        }),
    );
    rememberMedia(listing.media.data);

    return listing;
}

export async function uploadMedia(
    files: File[],
    directory: string,
    isPublic = true,
): Promise<MediaItem[]> {
    const body = new FormData();
    files.forEach((file) => body.append('files[]', file));
    body.append('directory', directory);
    body.append('public', isPublic ? '1' : '0');

    const items = await request<MediaItem[]>(store.url(), {
        method: 'POST',
        body,
    });
    rememberMedia(items);

    return items;
}

/** Folder path as a readable label. */
export function folderLabel(directory: string): string {
    return directory === '' ? t('media.all') : directory.split('/').join(' / ');
}

/** Breadcrumb parts of a folder path. */
export function folderTrail(
    directory: string,
): { name: string; path: string }[] {
    const parts = directory === '' ? [] : directory.split('/');

    return parts.map((name, index) => ({
        name,
        path: parts.slice(0, index + 1).join('/'),
    }));
}

export function mimeForExtension(extension: string): string {
    return (
        {
            jpg: 'image/jpeg',
            jpeg: 'image/jpeg',
            png: 'image/png',
            webp: 'image/webp',
        }[extension] ?? 'image/png'
    );
}
