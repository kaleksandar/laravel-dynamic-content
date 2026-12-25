<script setup lang="ts">
import { ChevronDown, X } from '@lucide/vue';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { computed, nextTick, ref } from 'vue';
import { t } from './i18n';
import type { ValidationRuleMeta } from './types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type SelectedRule = { name: string; parameters: string };

const props = defineProps<{
    rules: ValidationRuleMeta[];
    id?: string;
    errors?: Record<string, string | undefined>;
}>();

const selected = defineModel<SelectedRule[]>({ required: true });

const search = ref('');
const root = ref<HTMLElement | null>(null);

const byName = computed(
    () => new Map(props.rules.map((rule) => [rule.name, rule])),
);

/** "max:255" typed in the search box selects "max" with parameters "255". */
const typed = computed(() => {
    const [name, ...rest] = search.value.trim().split(':');

    return {
        name: name
            .trim()
            .toLowerCase()
            .replace(/[\s-]+/g, '_'),
        parameters: rest.length ? rest.join(':') : null,
    };
});

const available = computed(() => {
    const taken = new Set(selected.value.map((rule) => rule.name));
    const term = typed.value.name;
    const text = search.value.trim().toLowerCase();

    return props.rules.filter(
        (rule) =>
            !taken.has(rule.name) &&
            (term === '' ||
                rule.name.includes(term) ||
                (typed.value.parameters === null &&
                    rule.description.toLowerCase().includes(text))),
    );
});

function meta(name: string): ValidationRuleMeta | undefined {
    return byName.value.get(name);
}

function add(rule: ValidationRuleMeta | null): void {
    if (!rule) {
        return;
    }

    const parameters =
        rule.parameters !== 'none' && typed.value.name === rule.name
            ? (typed.value.parameters ?? '')
            : '';

    selected.value = [...selected.value, { name: rule.name, parameters }];
    search.value = '';

    if (rule.parameters === 'required' && parameters === '') {
        nextTick(() =>
            root.value
                ?.querySelector<HTMLInputElement>(
                    `[data-rule-param="${rule.name}"]`,
                )
                ?.focus(),
        );
    }
}

function remove(index: number): void {
    selected.value = selected.value.filter((_, i) => i !== index);
}

function setParameters(index: number, value: string | number): void {
    selected.value = selected.value.map((rule, i) =>
        i === index ? { ...rule, parameters: String(value) } : rule,
    );
}

function errorFor(index: number): string | undefined {
    return props.errors?.[`validation.${index}`];
}
</script>

<template>
    <div ref="root" class="grid gap-2">
        <ComboboxRoot
            :model-value="null"
            :ignore-filter="true"
            :open-on-click="true"
            @update:model-value="
                (rule) => add(rule as ValidationRuleMeta | null)
            "
        >
            <ComboboxAnchor
                class="flex h-9 w-full items-center rounded-md border border-input bg-transparent shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 dark:bg-input/30"
            >
                <ComboboxInput
                    :id="id"
                    v-model="search"
                    class="h-full min-w-0 flex-1 bg-transparent px-3 text-base outline-none placeholder:text-muted-foreground md:text-sm"
                    :placeholder="t('fields.rulesPlaceholder')"
                    @keydown.enter.prevent
                />
                <ComboboxTrigger
                    class="flex h-full items-center px-2 text-muted-foreground"
                    :aria-label="t('fields.rulesShow')"
                >
                    <ChevronDown class="size-4" />
                </ComboboxTrigger>
            </ComboboxAnchor>

            <ComboboxPortal>
                <ComboboxContent
                    position="popper"
                    :side-offset="4"
                    class="z-50 max-h-72 w-(--reka-combobox-trigger-width) overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:animate-in data-[state=open]:fade-in-0"
                >
                    <ComboboxViewport class="max-h-72 overflow-y-auto p-1">
                        <ComboboxEmpty
                            class="py-6 text-center text-sm text-muted-foreground"
                        >
                            {{ t('fields.rulesEmpty') }}
                        </ComboboxEmpty>
                        <ComboboxItem
                            v-for="rule in available"
                            :key="rule.name"
                            :value="rule"
                            :text-value="rule.name"
                            class="flex cursor-default flex-col items-start gap-0.5 rounded-sm px-2 py-1.5 text-sm outline-hidden select-none data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground"
                        >
                            <span class="font-mono">
                                {{ rule.name
                                }}<span
                                    v-if="rule.parameters !== 'none'"
                                    class="text-muted-foreground"
                                    >:{{ rule.placeholder }}</span
                                >
                            </span>
                            <span class="text-xs text-muted-foreground">
                                {{ rule.description }}
                            </span>
                        </ComboboxItem>
                    </ComboboxViewport>
                </ComboboxContent>
            </ComboboxPortal>
        </ComboboxRoot>

        <ul v-if="selected.length" class="grid gap-1.5">
            <li
                v-for="(rule, index) in selected"
                :key="rule.name"
                class="grid gap-1"
            >
                <div class="flex items-center gap-2">
                    <span
                        class="inline-flex h-8 shrink-0 items-center rounded-md border bg-muted px-2 font-mono text-sm"
                        :title="meta(rule.name)?.description"
                    >
                        {{ rule.name }}
                    </span>
                    <template v-if="meta(rule.name)?.parameters !== 'none'">
                        <span class="text-muted-foreground">:</span>
                        <Input
                            :model-value="rule.parameters"
                            :data-rule-param="rule.name"
                            :placeholder="
                                meta(rule.name)?.placeholder ??
                                t('fields.ruleParameters')
                            "
                            :aria-label="
                                t('fields.ruleParametersOf', {
                                    name: rule.name,
                                })
                            "
                            :aria-invalid="!!errorFor(index) || undefined"
                            class="h-8 flex-1 font-mono"
                            @update:model-value="
                                (value) => setParameters(index, value)
                            "
                        />
                    </template>
                    <span v-else class="flex-1" />
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="size-8"
                        :aria-label="
                            t('common.removeNamed', { name: rule.name })
                        "
                        @click="remove(index)"
                    >
                        <X />
                    </Button>
                </div>
                <p v-if="errorFor(index)" class="text-sm text-destructive">
                    {{ errorFor(index) }}
                </p>
            </li>
        </ul>
    </div>
</template>
