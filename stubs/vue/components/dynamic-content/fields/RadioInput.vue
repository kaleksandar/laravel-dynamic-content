<script setup lang="ts">
import { RadioGroupIndicator, RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { computed } from 'vue';
import { t } from '../i18n';
import type { CollectionField } from '../types';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    field: CollectionField;
    id?: string;
    invalid?: boolean;
}>();
const model = defineModel<string | null>();

const canClear = computed(
    () => !!model.value && !props.field.validation?.includes('required'),
);
</script>

<template>
    <div>
        <RadioGroupRoot
            :id="id"
            :model-value="model ?? null"
            :aria-label="field.name"
            class="grid gap-2"
            @update:model-value="(value) => (model = value as string)"
        >
            <label
                v-for="option in field.options ?? []"
                :key="option.value"
                class="flex w-fit items-center gap-2 text-sm"
            >
                <RadioGroupItem
                    :value="option.value"
                    :aria-invalid="invalid || undefined"
                    class="flex size-4 shrink-0 items-center justify-center rounded-full border border-input shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive dark:bg-input/30"
                >
                    <RadioGroupIndicator
                        class="size-2 rounded-full bg-primary"
                    />
                </RadioGroupItem>
                {{ option.label }}
            </label>
        </RadioGroupRoot>
        <Button
            v-if="canClear"
            type="button"
            variant="link"
            size="sm"
            class="h-auto px-0 pt-2 text-muted-foreground"
            :aria-label="t('common.clearNamed', { name: field.name })"
            @click="model = null"
        >
            {{ t('common.clear') }}
        </Button>
    </div>
</template>
