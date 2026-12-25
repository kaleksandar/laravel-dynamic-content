<script setup lang="ts">
import type { CollectionField } from '../types';
import { Input } from '@/components/ui/input';

defineProps<{ field: CollectionField; id?: string; invalid?: boolean }>();
const model = defineModel<string | number | null>();
</script>

<template>
    <Input
        :id="id"
        type="number"
        :step="field.type === 'integer' ? 1 : 'any'"
        :model-value="model ?? ''"
        :aria-invalid="invalid || undefined"
        @update:model-value="(value) => (model = value === '' ? null : value)"
    />
</template>
