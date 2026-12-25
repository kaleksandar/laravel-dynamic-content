import { reactive } from 'vue';

export type Cache<K, V> = Pick<Map<K, V>, 'get' | 'has' | 'set'>;

/** Loaded items that several inputs show; they update when an item is added. */
export function createCache<K, V>(): Cache<K, V> {
    return reactive(new Map<K, V>()) as Map<K, V>;
}
