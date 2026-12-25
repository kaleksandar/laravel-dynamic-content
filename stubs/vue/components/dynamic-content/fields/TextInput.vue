<script setup lang="ts">
import Textarea from '../Textarea.vue';
import type { CollectionField } from '../types';

defineProps<{ field: CollectionField; id?: string; invalid?: boolean }>();
const model = defineModel<string | null>();
</script>

<template>
    <Textarea
        :id="id"
        v-model="model"
        rows="4"
        :aria-invalid="invalid || undefined"
    />
</template>
