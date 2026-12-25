<script setup lang="ts">
import type { CollectionField } from '../types';
import { Checkbox } from '@/components/ui/checkbox';

const props = defineProps<{
    field: CollectionField;
    id?: string;
    invalid?: boolean;
}>();
const model = defineModel<string[] | null>();

function toggle(value: string, checked: boolean): void {
    // Keep the order of the options.
    model.value = (props.field.options ?? [])
        .map((o) => o.value)
        .filter((o) =>
            o === value ? checked : (model.value ?? []).includes(o),
        );
}
</script>

<template>
    <div :id="id" role="group" :aria-label="field.name" class="grid gap-2">
        <label
            v-for="option in field.options ?? []"
            :key="option.value"
            class="flex w-fit items-center gap-2 text-sm"
        >
            <Checkbox
                :model-value="(model ?? []).includes(option.value)"
                :aria-invalid="invalid || undefined"
                @update:model-value="
                    (checked) => toggle(option.value, checked === true)
                "
            />
            {{ option.label }}
        </label>
    </div>
</template>
