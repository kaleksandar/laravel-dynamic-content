import { createCache } from './cache';
import { request } from './http';
import type { LinkItem } from './types';
import { index } from '@/routes/dynamic-content/links';

/** Users and collections can share an id, so links are keyed by type too. */
export function linkKey(type: string, value: unknown): string {
    return `${type}:${String(value)}`;
}

/** Linked items already loaded, by linkKey(). */
export const linkCache = createCache<string, LinkItem>();

export function rememberLinks(
    items: Record<string, LinkItem> | LinkItem[],
): void {
    for (const item of Object.values(items)) {
        linkCache.set(linkKey(item.type, item.value), item);
    }
}

export async function browseLinks(
    type: string,
    search: string,
    /** Limit entries to these collection ids (empty = all). */
    collections: string[] = [],
): Promise<{ links: LinkItem[]; more: boolean }> {
    const result = await request<{ links: LinkItem[]; more: boolean }>(
        index.url({
            query: { type, search: search || undefined, collections },
        }),
    );
    rememberLinks(result.links);

    return result;
}
