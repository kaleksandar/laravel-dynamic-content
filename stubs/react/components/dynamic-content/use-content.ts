import { usePage } from '@inertiajs/react';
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
    collections: DynamicCollection[];
    canManageCollections: boolean;
    canManageEntries: boolean;
    canManageMedia: boolean;
} {
    const content = usePage().props.dynamicContent as
        | DynamicContentProps
        | null
        | undefined;

    return {
        collections: content?.collections ?? [],
        canManageCollections: content?.can.collections ?? false,
        canManageEntries: content?.can.entries ?? false,
        canManageMedia: content?.can.media ?? false,
    };
}
