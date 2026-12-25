<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { computed } from 'vue';
import { resolveFieldInput } from './fields';
import { t } from './i18n';
import type { CollectionField, EntryValue } from './types';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    field: CollectionField;
    errors: Record<string, string | undefined>;
}>();

const model = defineModel<EntryValue>();

const input = computed(() => resolveFieldInput(props.field.type));
const id = computed(() => `entry-field-${props.field.handle}`);
const required = computed(() =>
    (props.field.validation ?? []).includes('required'),
);

const items = computed<string[]>(() =>
    Array.isArray(model.value) ? model.value : [],
);

const messages = computed(() =>
    Object.entries(props.errors)
        .filter(
            ([key]) =>
                key === props.field.handle ||
                key.startsWith(`${props.field.handle}.`),
        )
        .map(([, message]) => message),
);

function setItem(index: number, value: unknown): void {
    const next = [...items.value];
    next[index] = value === null || value === undefined ? '' : String(value);
    model.value = next;
}

function addItem(): void {
    model.value = [...items.value, ''];
}

function removeItem(index: number): void {
    model.value = items.value.filter((_, i) => i !== index);
}
</script>

<template>
    <div class="grid gap-2">
        <Label :for="id">
            {{ field.name }}
            <span v-if="required" class="text-destructive">*</span>
        </Label>
        <p
            v-if="field.instructions"
            class="-mt-1 text-sm text-muted-foreground"
        >
            {{ field.instructions }}
        </p>

        <template v-if="field.multiple && !input.handlesMultiple">
            <div
                v-for="(item, index) in items"
                :key="index"
                class="flex items-start gap-2"
            >
                <div class="flex-1">
                    <component
                        :is="input.component"
                        :id="index === 0 ? id : undefined"
                        :field="field"
                        :model-value="item"
                        :invalid="!!errors[`${field.handle}.${index}`]"
                        @update:model-value="
                            (value: unknown) => setItem(index, value)
                        "
                    />
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="t('entries.removeValue')"
                    @click="removeItem(index)"
                >
                    <X />
                </Button>
            </div>
            <div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="addItem"
                >
                    <Plus /> {{ t('entries.addValue') }}
                </Button>
            </div>
        </template>

        <component
            :is="input.component"
            v-else
            :id="id"
            v-model="model"
            :field="field"
            :invalid="messages.length > 0"
        />

        <InputError
            v-for="message in messages"
            :key="message"
            :message="message"
        />
    </div>
</template>
