<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Database, Images } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { t } from './i18n';
import type { DynamicCollection } from './types';
import { useContent } from './useContent';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuAction,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { index } from '@/routes/dynamic-content/collections';
import { index as entriesIndex } from '@/routes/dynamic-content/entries';
import { index as mediaIndex } from '@/routes/dynamic-content/media';

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const { collections, canManageCollections, canManageMedia } = useContent();

/** Active for the entries list and every page below the collection. */
function isActive(collection: DynamicCollection): boolean {
    const base = toUrl(entriesIndex(collection.id)).replace(/\/entries$/, '');

    return isCurrentOrParentUrl(`${base}/`) || isCurrentUrl(base);
}

const anyCollectionActive = computed(() =>
    collections.value.some((collection) => isActive(collection)),
);

const open = ref(true);

// Expand the group when navigating to one of its collections.
watch(anyCollectionActive, (active) => {
    if (active) {
        open.value = true;
    }
});
</script>

<template>
    <SidebarGroup
        v-if="canManageCollections || canManageMedia || collections.length"
        class="px-2 py-0"
    >
        <SidebarGroupLabel>{{ t('nav.content') }}</SidebarGroupLabel>
        <SidebarMenu>
            <Collapsible
                v-if="canManageCollections || collections.length"
                v-model:open="open"
                as-child
            >
                <SidebarMenuItem>
                    <SidebarMenuButton
                        v-if="canManageCollections"
                        as-child
                        :is-active="
                            isCurrentUrl(index()) ||
                            (!open && anyCollectionActive)
                        "
                        :tooltip="t('common.collections')"
                    >
                        <Link :href="index()">
                            <Database />
                            <span>{{ t('common.collections') }}</span>
                        </Link>
                    </SidebarMenuButton>
                    <SidebarMenuButton
                        v-else
                        :is-active="!open && anyCollectionActive"
                        :tooltip="t('common.collections')"
                        @click="open = !open"
                    >
                        <Database />
                        <span>{{ t('common.collections') }}</span>
                    </SidebarMenuButton>

                    <template v-if="collections.length">
                        <CollapsibleTrigger as-child>
                            <SidebarMenuAction
                                class="transition-transform data-[state=open]:rotate-90"
                                :aria-label="
                                    open
                                        ? t('nav.hideCollections')
                                        : t('nav.showCollections')
                                "
                            >
                                <ChevronRight />
                            </SidebarMenuAction>
                        </CollapsibleTrigger>

                        <CollapsibleContent>
                            <SidebarMenuSub>
                                <SidebarMenuSubItem
                                    v-for="collection in collections"
                                    :key="collection.id"
                                >
                                    <SidebarMenuSubButton
                                        as-child
                                        :is-active="isActive(collection)"
                                    >
                                        <Link
                                            :href="entriesIndex(collection.id)"
                                        >
                                            <span>{{ collection.name }}</span>
                                        </Link>
                                    </SidebarMenuSubButton>
                                </SidebarMenuSubItem>
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </template>
                </SidebarMenuItem>
            </Collapsible>

            <SidebarMenuItem v-if="canManageMedia">
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentOrParentUrl(mediaIndex())"
                    :tooltip="t('common.media')"
                >
                    <Link :href="mediaIndex()">
                        <Images />
                        <span>{{ t('common.media') }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
