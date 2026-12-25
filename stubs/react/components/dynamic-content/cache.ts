import { useSyncExternalStore } from 'react';

export type Cache<K, V> = Pick<Map<K, V>, 'get' | 'has' | 'set'> & {
    subscribe: (listener: () => void) => () => void;
    /** A new map after every change. */
    snapshot: () => ReadonlyMap<K, V>;
};

/** Loaded items that several inputs show; read them in components with useCache(). */
export function createCache<K, V>(): Cache<K, V> {
    let items = new Map<K, V>();
    const listeners = new Set<() => void>();

    return {
        get: (key) => items.get(key),
        has: (key) => items.has(key),
        set(key, value) {
            items = new Map(items).set(key, value);
            listeners.forEach((listener) => listener());

            return items;
        },
        subscribe(listener) {
            listeners.add(listener);

            return () => listeners.delete(listener);
        },
        snapshot: () => items,
    };
}

/** The cached items; the component renders again when an item is added. */
export function useCache<K, V>(cache: Cache<K, V>): ReadonlyMap<K, V> {
    return useSyncExternalStore(
        cache.subscribe,
        cache.snapshot,
        cache.snapshot,
    );
}
