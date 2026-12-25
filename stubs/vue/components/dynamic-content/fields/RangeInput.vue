<script setup lang="ts">
import { computed } from 'vue';
import { t } from '../i18n';
import type { CollectionField } from '../types';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    field: CollectionField;
    id?: string;
    invalid?: boolean;
}>();
const model = defineModel<string | number | null>();

const min = computed(() => Number(props.field.settings?.min ?? 0));
const max = computed(() => Number(props.field.settings?.max ?? 100));
const step = computed(() => Number(props.field.settings?.step ?? 1));
const isEmpty = computed(() => model.value == null || model.value === '');

function slide(event: Event): void {
    model.value = Number((event.target as HTMLInputElement).value);
}
</script>

<template>
    <div class="flex items-center gap-3">
        <!-- "value" has to come after min, max and step, or it gets clamped. -->
        <input
            :id="id"
            type="range"
            :min="min"
            :max="max"
            :step="step"
            :value="isEmpty ? min : model"
            :aria-invalid="invalid || undefined"
            :class="[
                'h-9 min-w-0 flex-1 cursor-pointer accent-primary',
                { 'opacity-50': isEmpty },
            ]"
            @input="slide"
        />
        <!-- Shows the exact value, and can be emptied. -->
        <Input
            type="number"
            :min="min"
            :max="max"
            :step="step"
            :model-value="model ?? ''"
            :aria-label="t('inputs.fieldValue', { name: field.name })"
            :aria-invalid="invalid || undefined"
            class="w-24"
            @update:model-value="
                (value) => (model = value === '' ? null : value)
            "
        />
    </div>
</template>
