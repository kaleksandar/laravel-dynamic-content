import { useSyncExternalStore } from 'react';
import type { CollectionField } from './types';

/** How many fields are shown when nothing has been saved yet. */
const DEFAULT_VISIBLE = 4;

type Stored = {
    /** Field ids the user chose to show. */
    visible: number[];
    /** Field ids that existed when the choice was saved. */
    known: number[];
};

const listeners = new Set<() => void>();

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

function read(key: string): string | null {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
}

function parse(raw: string | null): Stored | null {
    try {
        const data = raw ? (JSON.parse(raw) as Partial<Stored>) : null;

        return Array.isArray(data?.visible) && Array.isArray(data?.known)
            ? { visible: data.visible, known: data.known }
            : null;
    } catch {
        return null;
    }
}

/**
 * Which fields are shown as columns in a collection's entries table.
 * The choice is saved per collection in localStorage. Fields added after the
 * choice was saved are shown by default.
 */
export function useVisibleColumns(
    collectionId: number,
    fields: CollectionField[],
): {
    visibleFields: CollectionField[];
    setVisible: (field: CollectionField, visible: boolean) => void;
    reset: () => void;
} {
    const key = `dynamic-content:entries-columns:${collectionId}`;
    const stored = parse(
        useSyncExternalStore(
            subscribe,
            () => read(key),
            () => null,
        ),
    );

    const visibleFields = stored
        ? fields.filter(
              (f) =>
                  stored.visible.includes(f.id) || !stored.known.includes(f.id),
          )
        : fields.slice(0, DEFAULT_VISIBLE);

    function setVisible(field: CollectionField, visible: boolean): void {
        const others = visibleFields
            .map((f) => f.id)
            .filter((id) => id !== field.id);
        const data: Stored = {
            visible: visible ? [...others, field.id] : others,
            known: fields.map((f) => f.id),
        };

        window.localStorage.setItem(key, JSON.stringify(data));
        listeners.forEach((listener) => listener());
    }

    function reset(): void {
        window.localStorage.removeItem(key);
        listeners.forEach((listener) => listener());
    }

    return { visibleFields, setVisible, reset };
}
