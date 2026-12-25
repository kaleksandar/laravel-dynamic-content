<script setup lang="ts">
import { computed } from 'vue';
import type { CollectionField } from '../types';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    field: CollectionField;
    id?: string;
    invalid?: boolean;
}>();
const model = defineModel<string | number | null>();

const inputType = computed(() =>
    String(props.field.settings?.input_type ?? 'text'),
);
</script>

<template>
    <Input
        :id="id"
        v-model="model as string"
        :type="inputType"
        :step="inputType === 'number' ? 'any' : undefined"
        :aria-invalid="invalid || undefined"
        :class="inputType === 'color' ? 'w-20 p-1' : undefined"
    />
</template>
