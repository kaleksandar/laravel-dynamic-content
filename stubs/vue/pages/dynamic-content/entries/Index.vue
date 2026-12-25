<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Columns3,
    Pencil,
    Plus,
    Search,
    Settings2,
    Trash2,
} from '@lucide/vue';
import { onBeforeUnmount, ref, watch, watchEffect } from 'vue';
import ConfirmDialog from '@/components/dynamic-content/ConfirmDialog.vue';
import { t } from '@/components/dynamic-content/i18n';
import { linkKey } from '@/components/dynamic-content/links';
import { Trans } from '@/components/dynamic-content/Trans';
import type {
    CollectionField,
    DynamicCollection,
    Entry,
    LinkItem,
    MediaItem,
    EntryFilters,
    Paginated,
} from '@/components/dynamic-content/types';
import { useContent } from '@/components/dynamic-content/useContent';
import { useVisibleColumns } from '@/components/dynamic-content/useVisibleColumns';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index } from '@/routes/dynamic-content/collections';
import {
    create,
    destroy,
    edit,
    index as entriesIndex,
} from '@/routes/dynamic-content/entries';
import { index as fieldsIndex } from '@/routes/dynamic-content/fields';

const props = defineProps<{
    collection: DynamicCollection;
    fields: CollectionField[];
    entries: Paginated<Entry>;
    filters: EntryFilters;
    media: Record<string, MediaItem>;
    links: Record<string, LinkItem>;
}>();

const { canManageCollections } = useContent();

watchEffect(() =>
    setLayoutProps({
        breadcrumbs: [
            ...(canManageCollections.value
                ? [{ title: t('common.collections'), href: index() }]
                : []),
            {
                title: props.collection.name,
                href: entriesIndex(props.collection.id),
            },
        ],
    }),
);

/* ---------------- Columns (saved per collection in the browser) ---------------- */

const { visibleFields, isVisible, setVisible, reset } = useVisibleColumns(
    () => props.collection.id,
    () => props.fields,
);

/* ---------------- Search & sort (kept in the URL) ---------------- */

const ALL_FIELDS = '__all__';
const search = ref(props.filters.search);
const searchField = ref(props.filters.field ?? ALL_FIELDS);

function load(changes: Partial<EntryFilters>): void {
    const filters = { ...props.filters, ...changes };
    const query: Record<string, string> = {};

    if (filters.search) {
        query.search = filters.search;
    }
    if (filters.field) {
        query.field = filters.field;
    }
    if (filters.sort !== 'id' || filters.direction !== 'asc') {
        query.sort = filters.sort;
        query.direction = filters.direction;
    }

    router.get(entriesIndex(props.collection.id).url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['entries', 'filters', 'media', 'links'],
    });
}

let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(search, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => load({ search: value.trim() }), 300);
});

watch(searchField, (value) =>
    load({ field: value === ALL_FIELDS ? null : value }),
);

onBeforeUnmount(() => clearTimeout(searchTimer));

function sortBy(column: string): void {
    const direction =
        props.filters.sort === column && props.filters.direction === 'asc'
            ? 'desc'
            : 'asc';

    load({ sort: column, direction });
}

function sortIcon(column: string) {
    if (props.filters.sort !== column) {
        return ArrowUpDown;
    }

    return props.filters.direction === 'asc' ? ArrowUp : ArrowDown;
}

function ariaSort(column: string): 'ascending' | 'descending' | undefined {
    if (props.filters.sort !== column) {
        return undefined;
    }

    return props.filters.direction === 'asc' ? 'ascending' : 'descending';
}

/* ---------------- Display ---------------- */

/** Media items referenced by a media field of an entry. */
function mediaFor(entry: Entry, field: CollectionField): MediaItem[] {
    const value = entry[field.handle];
    const ids = Array.isArray(value) ? value : value == null ? [] : [value];

    return ids
        .map((id) => props.media[String(id)])
        .filter((item): item is MediaItem => item !== undefined);
}

function display(entry: Entry, field: CollectionField): string {
    const value = entry[field.handle];
    const isLink = ['collections', 'entries', 'users'].includes(field.type);
    const labelFor = (v: unknown): string =>
        (isLink
            ? props.links[linkKey(field.type, v)]?.label
            : field.options?.find((o) => o.value === v)?.label) ?? String(v);

    if (Array.isArray(value)) {
        return value.length ? value.map(labelFor).join(', ') : '—';
    }

    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (typeof value === 'boolean') {
        return value ? t('common.yes') : t('common.no');
    }

    return labelFor(value);
}

function formatDate(value: string | null): string {
    return value ? new Date(value).toLocaleString() : '—';
}

/* ---------------- Delete ---------------- */

const entryToDelete = ref<Entry | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

function askDelete(entry: Entry): void {
    entryToDelete.value = entry;
    confirmOpen.value = true;
}

function deleteEntry(): void {
    if (!entryToDelete.value) {
        return;
    }

    router.visit(
        destroy({
            collection: props.collection.id,
            entry: entryToDelete.value.id,
        }),
        {
            preserveScroll: true,
            onStart: () => (deleting.value = true),
            onFinish: () => {
                deleting.value = false;
                confirmOpen.value = false;
            },
        },
    );
}
</script>

<template>
    <Head :title="t('entries.titleOf', { name: collection.name })" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="collection.name"
                :description="
                    t(filters.search ? 'entries.found' : 'entries.count', {
                        count: entries.total,
                    })
                "
            />
            <div class="flex gap-2">
                <Button v-if="canManageCollections" variant="outline" as-child>
                    <Link :href="fieldsIndex(collection.id)">
                        <Settings2 /> {{ t('common.settings') }}
                    </Link>
                </Button>
                <Button v-if="fields.length" as-child>
                    <Link :href="create(collection.id)">
                        <Plus /> {{ t('entries.new') }}
                    </Link>
                </Button>
            </div>
        </div>

        <div
            v-if="fields.length === 0"
            class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            <template v-if="canManageCollections">
                <Trans message="entries.addFieldsFirst">
                    <template #fields>
                        <Link
                            :href="fieldsIndex(collection.id)"
                            class="underline"
                        >
                            {{ t('entries.addFieldsLink') }}
                        </Link>
                    </template>
                </Trans>
            </template>
            <template v-else>
                {{ t('entries.askForFields') }}
            </template>
        </div>

        <template v-else>
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative w-full max-w-sm">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        :placeholder="t('entries.searchPlaceholder')"
                        :aria-label="t('entries.search')"
                        class="pl-8"
                    />
                </div>

                <Select v-model="searchField">
                    <SelectTrigger
                        class="w-44"
                        :aria-label="t('entries.searchIn')"
                    >
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem :value="ALL_FIELDS">{{
                            t('entries.allFields')
                        }}</SelectItem>
                        <SelectItem
                            v-for="field in fields"
                            :key="field.id"
                            :value="field.handle"
                        >
                            {{ field.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button variant="outline" class="ml-auto">
                            <Columns3 /> {{ t('entries.columns') }}
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="w-56">
                        <DropdownMenuLabel>{{
                            t('entries.showFields')
                        }}</DropdownMenuLabel>
                        <DropdownMenuSeparator />
                        <DropdownMenuCheckboxItem
                            v-for="field in fields"
                            :key="field.id"
                            :model-value="isVisible(field)"
                            @update:model-value="
                                (checked: boolean) => setVisible(field, checked)
                            "
                            @select.prevent
                        >
                            {{ field.name }}
                        </DropdownMenuCheckboxItem>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem @select="reset">
                            {{ t('entries.resetColumns') }}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            <div
                v-if="entries.data.length === 0"
                class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                {{
                    filters.search ? t('entries.noResults') : t('entries.empty')
                }}
            </div>

            <div
                v-else
                class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            >
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th
                                class="px-2 py-1 font-medium"
                                :aria-sort="ariaSort('id')"
                            >
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="font-medium"
                                    @click="sortBy('id')"
                                >
                                    #
                                    <component
                                        :is="sortIcon('id')"
                                        class="size-3.5 text-muted-foreground"
                                    />
                                </Button>
                            </th>
                            <th
                                v-for="field in visibleFields"
                                :key="field.id"
                                class="px-2 py-1 font-medium"
                                :aria-sort="ariaSort(field.handle)"
                            >
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="font-medium"
                                    @click="sortBy(field.handle)"
                                >
                                    {{ field.name }}
                                    <component
                                        :is="sortIcon(field.handle)"
                                        class="size-3.5 text-muted-foreground"
                                    />
                                </Button>
                            </th>
                            <th
                                class="px-2 py-1 font-medium"
                                :aria-sort="ariaSort('updated_at')"
                            >
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="font-medium"
                                    @click="sortBy('updated_at')"
                                >
                                    {{ t('entries.updated') }}
                                    <component
                                        :is="sortIcon('updated_at')"
                                        class="size-3.5 text-muted-foreground"
                                    />
                                </Button>
                            </th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="entry in entries.data"
                            :key="entry.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ entry.id }}
                            </td>
                            <td
                                v-for="field in visibleFields"
                                :key="field.id"
                                class="max-w-64 truncate px-4 py-3"
                            >
                                <div
                                    v-if="field.type === 'media'"
                                    class="flex items-center gap-1.5"
                                >
                                    <template
                                        v-for="item in mediaFor(
                                            entry,
                                            field,
                                        ).slice(0, 4)"
                                        :key="item.id"
                                    >
                                        <img
                                            v-if="item.is_image"
                                            :src="item.url"
                                            :alt="item.alt ?? ''"
                                            :title="item.name"
                                            loading="lazy"
                                            class="size-8 shrink-0 rounded border object-cover"
                                        />
                                        <span
                                            v-else
                                            class="truncate text-sm"
                                            :title="item.path"
                                        >
                                            {{ item.name }}
                                        </span>
                                    </template>
                                    <span
                                        v-if="mediaFor(entry, field).length > 4"
                                        class="text-xs text-muted-foreground"
                                    >
                                        +{{ mediaFor(entry, field).length - 4 }}
                                    </span>
                                    <span
                                        v-if="!mediaFor(entry, field).length"
                                        class="text-muted-foreground"
                                    >
                                        —
                                    </span>
                                </div>
                                <template v-else>
                                    {{ display(entry, field) }}
                                </template>
                            </td>
                            <td
                                class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                            >
                                {{ formatDate(entry.updated_at) }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="t('entries.edit')"
                                        as-child
                                    >
                                        <Link
                                            :href="
                                                edit({
                                                    collection: collection.id,
                                                    entry: entry.id,
                                                })
                                            "
                                        >
                                            <Pencil />
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="t('entries.delete')"
                                        @click="askDelete(entry)"
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav
                v-if="entries.last_page > 1"
                class="flex flex-wrap items-center gap-1"
                :aria-label="t('common.pagination')"
            >
                <template v-for="link in entries.links" :key="link.label">
                    <Button
                        v-if="link.url"
                        :variant="link.active ? 'default' : 'outline'"
                        size="sm"
                        as-child
                    >
                        <Link :href="link.url" preserve-scroll>
                            <span v-html="link.label" />
                        </Link>
                    </Button>
                    <Button v-else variant="outline" size="sm" disabled>
                        <span v-html="link.label" />
                    </Button>
                </template>
            </nav>
        </template>
    </div>

    <ConfirmDialog
        v-model:open="confirmOpen"
        :title="t('entries.deleteTitle', { id: entryToDelete?.id })"
        :description="t('entries.deleteConfirm')"
        :processing="deleting"
        @confirm="deleteEntry"
    />
</template>
