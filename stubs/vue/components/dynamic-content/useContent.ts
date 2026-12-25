import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { ComputedRef } from 'vue';
import type { DynamicCollection } from './types';

type DynamicContentProps = {
    collections: DynamicCollection[];
    can: { collections: boolean; entries: boolean; media: boolean };
};

/**
 * The shared "dynamicContent" prop: collections for the sidebar and what the user may manage.
 * Only for hiding links and buttons, the server checks access itself.
 */
export function useContent(): {
    collections: ComputedRef<DynamicCollection[]>;
    canManageCollections: ComputedRef<boolean>;
    canManageEntries: ComputedRef<boolean>;
    canManageMedia: ComputedRef<boolean>;
} {
    const page = usePage();
    const content = computed(
        () =>
            page.props.dynamicContent as DynamicContentProps | null | undefined,
    );

    return {
        collections: computed(() => content.value?.collections ?? []),
        canManageCollections: computed(
            () => content.value?.can.collections ?? false,
        ),
        canManageEntries: computed(() => content.value?.can.entries ?? false),
        canManageMedia: computed(() => content.value?.can.media ?? false),
    };
}
