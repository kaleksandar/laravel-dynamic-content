<script setup lang="ts">
import { Check, ChevronDown, Search, X } from '@lucide/vue';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { computed } from 'vue';
import { t } from '../i18n';
import type { CollectionField } from '../types';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{
    field: Pick<CollectionField, 'name' | 'multiple' | 'options'>;
    id?: string;
    invalid?: boolean;
}>();
const model = defineModel<string | string[] | null>();

const options = computed(() => props.field.options ?? []);

const selected = computed<string[]>(() => {
    if (Array.isArray(model.value)) {
        return model.value;
    }

    return model.value ? [model.value] : [];
});

// Fall back to the raw value when its option no longer exists.
const labels = computed(() =>
    selected.value.map(
        (value) => options.value.find((o) => o.value === value)?.label ?? value,
    ),
);

const placeholder = computed(() =>
    props.field.multiple ? t('inputs.selectOptions') : t('inputs.selectOption'),
);

function select(value: unknown): void {
    if (props.field.multiple) {
        const next = Array.isArray(value) ? value : [];

        // Keep the order of the options.
        model.value = options.value
            .map((o) => o.value)
            .filter((o) => next.includes(o));
    } else {
        model.value = (value as string | null | undefined) ?? null;
    }
}

function clear(): void {
    model.value = props.field.multiple ? [] : null;

    // The clear button disappears, so keep focus on the field.
    if (props.id) {
        document.getElementById(props.id)?.focus();
    }
}
</script>

<template>
    <ComboboxRoot
        :model-value="field.multiple ? selected : (selected[0] ?? null)"
        :multiple="field.multiple"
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
                        :display-value="() => ''"
                        :aria-label="
                            t('common.searchNamed', { name: field.name })
                        "
                        :placeholder="t('common.search')"
                        class="h-9 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    />
                </div>
                <ComboboxViewport class="max-h-64 overflow-y-auto p-1">
                    <ComboboxEmpty
                        class="py-4 text-center text-sm text-muted-foreground"
                    >
                        {{ t('inputs.noOptions') }}
                    </ComboboxEmpty>
                    <ComboboxItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        :text-value="option.label"
                        class="relative flex w-full cursor-default items-center rounded-sm py-1.5 pr-8 pl-2 text-sm outline-hidden select-none data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground"
                    >
                        {{ option.label }}
                        <ComboboxItemIndicator class="absolute right-2">
                            <Check class="size-4 text-muted-foreground" />
                        </ComboboxItemIndicator>
                    </ComboboxItem>
                </ComboboxViewport>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
