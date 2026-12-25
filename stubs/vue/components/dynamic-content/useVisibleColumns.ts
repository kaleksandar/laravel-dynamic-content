import { computed, ref, watch } from 'vue';
import type { ComputedRef } from 'vue';
import type { CollectionField } from './types';

/** How many fields are shown when nothing has been saved yet. */
const DEFAULT_VISIBLE = 4;

type Stored = {
    /** Field ids the user chose to show. */
    visible: number[];
    /** Field ids that existed when the choice was saved. */
    known: number[];
};

function storageKey(collectionId: number): string {
    return `dynamic-content:entries-columns:${collectionId}`;
}

function read(collectionId: number): Stored | null {
    if (typeof window === 'undefined') {
        return null;
    }

    try {
        const raw = window.localStorage.getItem(storageKey(collectionId));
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
    collectionId: () => number,
    fields: () => CollectionField[],
): {
    visibleFields: ComputedRef<CollectionField[]>;
    isVisible: (field: CollectionField) => boolean;
    setVisible: (field: CollectionField, visible: boolean) => void;
    reset: () => void;
} {
    const stored = ref<Stored | null>(read(collectionId()));

    watch(collectionId, (id) => (stored.value = read(id)));

    const visibleIds = computed<Set<number>>(() => {
        const all = fields();

        if (!stored.value) {
            return new Set(all.slice(0, DEFAULT_VISIBLE).map((f) => f.id));
        }

        const { visible, known } = stored.value;

        return new Set(
            all
                .filter((f) => visible.includes(f.id) || !known.includes(f.id))
                .map((f) => f.id),
        );
    });

    const visibleFields = computed(() =>
        fields().filter((f) => visibleIds.value.has(f.id)),
    );

    function save(ids: Set<number>): void {
        const data: Stored = {
            visible: [...ids],
            known: fields().map((f) => f.id),
        };

        stored.value = data;
        window.localStorage.setItem(
            storageKey(collectionId()),
            JSON.stringify(data),
        );
    }

    function setVisible(field: CollectionField, visible: boolean): void {
        const ids = new Set(visibleIds.value);

        if (visible) {
            ids.add(field.id);
        } else {
            ids.delete(field.id);
        }

        save(ids);
    }

    function reset(): void {
        window.localStorage.removeItem(storageKey(collectionId()));
        stored.value = null;
    }

    return {
        visibleFields,
        isVisible: (field) => visibleIds.value.has(field.id),
        setVisible,
        reset,
    };
}
