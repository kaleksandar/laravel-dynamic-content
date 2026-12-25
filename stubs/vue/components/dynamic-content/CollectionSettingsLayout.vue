<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { List, Settings2, TextCursorInput } from '@lucide/vue';
import { t } from './i18n';
import type { DynamicCollection } from './types';
import { useContent } from './useContent';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit } from '@/routes/dynamic-content/collections';
import { index as entriesIndex } from '@/routes/dynamic-content/entries';
import { index as fieldsIndex } from '@/routes/dynamic-content/fields';
import type { NavItem } from '@/types';

const props = defineProps<{ collection: DynamicCollection }>();

const navItems: NavItem[] = [
    {
        title: t('common.fields'),
        href: fieldsIndex(props.collection.id),
        icon: TextCursorInput,
    },
    {
        title: t('collections.general'),
        href: edit(props.collection.id),
        icon: Settings2,
    },
];

const { isCurrentUrl } = useCurrentUrl();
const { canManageEntries } = useContent();
</script>

<template>
    <div class="px-4 py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="t('collections.settingsOf', { name: collection.name })"
                :description="
                    t('collections.handleOf', { handle: collection.handle })
                "
            />
            <Button v-if="canManageEntries" variant="outline" as-child>
                <Link :href="entriesIndex(collection.id)">
                    <List /> {{ t('common.entries') }}
                </Link>
            </Button>
        </div>

        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full max-w-xl lg:w-48">
                <nav
                    class="flex flex-col space-y-1 space-x-0"
                    :aria-label="t('collections.settingsNav')"
                >
                    <Button
                        v-for="item in navItems"
                        :key="toUrl(item.href)"
                        variant="ghost"
                        :class="[
                            'w-full justify-start',
                            { 'bg-muted': isCurrentUrl(item.href) },
                        ]"
                        as-child
                    >
                        <Link :href="item.href">
                            <component :is="item.icon" class="h-4 w-4" />
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-6 lg:hidden" />

            <div class="min-w-0 flex-1">
                <slot />
            </div>
        </div>
    </div>
</template>
