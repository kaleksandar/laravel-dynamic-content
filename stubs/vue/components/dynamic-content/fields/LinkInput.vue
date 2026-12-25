<script setup lang="ts">
import { Check, ChevronDown, Search, X } from '@lucide/vue';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxGroup,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxLabel,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { t } from '../i18n';
import type { MessageKey } from '../i18n';
import { browseLinks, linkCache, linkKey } from '../links';
import type { CollectionField, EntryValue, LinkItem } from '../types';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{
    field: CollectionField;
    id?: string;
    invalid?: boolean;
}>();

/** A collection or user id, or "collection_id:entry_id", or a list of them for multiple fields. */
const model = defineModel<EntryValue>();

const selected = computed<string[]>(() =>
    (Array.isArray(model.value) ? model.value : [model.value])
        .filter((value) => value !== null && value !== undefined)
        .map(String)
        .filter((value) => value !== ''),
);

// Fall back to the raw value when the linked item no longer exists.
const labels = computed(() =>
    selected.value.map(
        (value) =>
            linkCache.get(linkKey(props.field.type, value))?.label ?? value,
    ),
);

const placeholders: Record<string, { one: MessageKey; many: MessageKey }> = {
    collections: {
        one: 'inputs.selectCollection',
        many: 'inputs.selectCollections',
    },
    entries: { one: 'inputs.selectEntry', many: 'inputs.selectEntries' },
    users: { one: 'inputs.selectUser', many: 'inputs.selectUsers' },
};

const placeholder = computed(() => {
    const keys = placeholders[props.field.type] ?? {
        one: 'inputs.selectOption',
        many: 'inputs.selectOptions',
    };

    return t(props.field.multiple ? keys.many : keys.one);
});

function select(value: unknown): void {
    model.value = props.field.multiple
        ? Array.isArray(value)
            ? value.map(String)
            : []
        : ((value as string | null | undefined) ?? null);
}

function clear(): void {
    model.value = props.field.multiple ? [] : null;

    // The clear button disappears, so keep focus on the field.
    if (props.id) {
        document.getElementById(props.id)?.focus();
    }
}

/* ---------------- Loading (the server searches) ---------------- */

/** Collections an entries field is limited to (empty = all). */
const allowedCollections = computed<string[]>(() => {
    const value = props.field.settings?.collections;

    return Array.isArray(value) ? value : [];
});

const open = ref(false);
const search = ref('');
const items = ref<LinkItem[]>([]);
const more = ref(false);
const loading = ref(false);
const failed = ref(false);

/** Items grouped under their collection; one unnamed group for collections and users. */
const groups = computed(() => {
    const byCollection = new Map<
        string,
        { name: string | null; items: LinkItem[] }
    >();

    for (const item of items.value) {
        const key = item.collection === null ? '' : item.value.split(':', 1)[0];
        const group = byCollection.get(key) ?? {
            name: item.collection,
            items: [],
        };
        group.items.push(item);
        byCollection.set(key, group);
    }

    return [...byCollection].map(([key, group]) => ({ key, ...group }));
});

let latest = 0;
let timer: ReturnType<typeof setTimeout> | undefined;

async function load(): Promise<void> {
    const request = ++latest;
    loading.value = true;
    failed.value = false;

    try {
        const result = await browseLinks(
            props.field.type,
            search.value.trim(),
            allowedCollections.value,
        );

        if (request === latest) {
            items.value = result.links;
            more.value = result.more;
        }
    } catch {
        if (request === latest) {
            items.value = [];
            more.value = false;
            failed.value = true;
        }
    } finally {
        if (request === latest) {
            loading.value = false;
        }
    }
}

watch(open, (isOpen) => {
    clearTimeout(timer);

    if (isOpen) {
        search.value = '';
        load();
    }
});

watch(search, () => {
    clearTimeout(timer);

    if (open.value) {
        timer = setTimeout(load, 250);
    }
});

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <ComboboxRoot
        v-model:open="open"
        :model-value="field.multiple ? selected : (selected[0] ?? null)"
        :multiple="field.multiple"
        ignore-filter
        @update:model-value="select"
    >
        <ComboboxAnchor class="relative w-full">
            <ComboboxTrigger
                :id="id"
                tabindex="0"
                :aria-label="`${field.name}: ${labels.join(', ') || placeholder}`"
                :aria-invalid="invalid || undefined"
                class="flex min-h-9 w-full items-center gap-2 rounded-md border border-input bg-transparent py-1.5 pr-9 pl-3 text-left text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:bg-input/30 dark:hover:bg-input/50 dark:aria-invalid:ring-destructive/40"
                :class="{ 'pr-15': selected.length }"
            >
                <span v-if="!selected.length" class="text-muted-foreground">
                    {{ placeholder }}
                </span>
                <span
                    v-else-if="field.multiple"
                    class="flex min-w-0 flex-wrap gap-1"
                >
                    <Badge
                        v-for="(label, index) in labels"
                        :key="selected[index]"
                        variant="secondary"
                        class="max-w-full"
                    >
                        <span class="truncate">{{ label }}</span>
                    </Badge>
                </span>
                <span v-else class="truncate">{{ labels[0] }}</span>
                <ChevronDown
                    class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground opacity-50"
                />
            </ComboboxTrigger>
            <button
                v-if="selected.length"
                type="button"
                :aria-label="t('common.clearNamed', { name: field.name })"
                class="absolute top-1/2 right-8 -translate-y-1/2 rounded-sm p-1 text-muted-foreground outline-none hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50"
                @click="clear"
            >
                <X class="size-3.5" />
            </button>
        </ComboboxAnchor>

        <ComboboxPortal>
            <ComboboxContent
                position="popper"
                :side-offset="4"
                class="z-50 max-h-(--reka-combobox-content-available-height) w-(--reka-combobox-trigger-width) overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md"
            >
                <div class="flex items-center gap-2 border-b px-3">
                    <Search class="size-4 shrink-0 text-muted-foreground" />
                    <ComboboxInput
                        v-model="search"
                        :display-value="() => ''"
                        :aria-label="
                            t('common.searchNamed', { name: field.name })
                        "
                        :placeholder="t('common.search')"
                        class="h-9 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    />
                </div>
                <ComboboxViewport class="max-h-64 overflow-y-auto p-1">
                    <p
                        v-if="!items.length"
                        class="py-4 text-center text-sm text-muted-foreground"
                    >
                        {{
                            loading
                                ? t('common.loading')
                                : failed
                                  ? t('inputs.linksFailed')
                                  : t('inputs.linksEmpty')
                        }}
                    </p>
                    <ComboboxGroup v-for="group in groups" :key="group.key">
                        <ComboboxLabel
                            v-if="group.name !== null"
                            class="px-2 py-1.5 text-xs text-muted-foreground"
                        >
                            {{ group.name }}
                        </ComboboxLabel>
                        <ComboboxItem
                            v-for="item in group.items"
                            :key="item.value"
                            :value="item.value"
                            :text-value="item.label"
                            class="relative flex w-full cursor-default items-center rounded-sm py-1.5 pr-8 pl-2 text-sm outline-hidden select-none data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground"
                        >
                            <span class="truncate">{{ item.label }}</span>
                            <ComboboxItemIndicator class="absolute right-2">
                                <Check class="size-4 text-muted-foreground" />
                            </ComboboxItemIndicator>
                        </ComboboxItem>
                    </ComboboxGroup>
                    <p
                        v-if="more"
                        class="px-2 py-1.5 text-xs text-muted-foreground"
                    >
                        {{ t('inputs.linksMore') }}
                    </p>
                </ComboboxViewport>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
