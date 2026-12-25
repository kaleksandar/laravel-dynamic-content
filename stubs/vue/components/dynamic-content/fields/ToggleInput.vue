<script setup lang="ts">
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import type { CollectionField } from '../types';

defineProps<{ field: CollectionField; id?: string; invalid?: boolean }>();
const model = defineModel<boolean | null>();
</script>

<template>
    <SwitchRoot
        :id="id"
        :model-value="!!model"
        :aria-invalid="invalid || undefined"
        class="inline-flex h-5 w-9 shrink-0 items-center rounded-full border border-transparent shadow-xs transition-colors outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive data-[state=checked]:bg-primary data-[state=unchecked]:bg-input dark:data-[state=unchecked]:bg-input/80"
        @update:model-value="(value) => (model = value)"
    >
        <SwitchThumb
            class="pointer-events-none block size-4 rounded-full bg-background transition-transform data-[state=checked]:translate-x-[calc(100%+1px)] data-[state=unchecked]:translate-x-px dark:data-[state=checked]:bg-primary-foreground dark:data-[state=unchecked]:bg-foreground"
        />
    </SwitchRoot>
</template>
