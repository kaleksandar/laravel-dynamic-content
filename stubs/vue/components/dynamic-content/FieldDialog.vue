<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import SelectInput from './fields/SelectInput.vue';
import { toHandle } from './handle';
import { t } from './i18n';
import Textarea from './Textarea.vue';
import type {
    CollectionField,
    FieldOption,
    FieldSettingValue,
    FieldTypeMeta,
    ValidationRuleMeta,
} from './types';
import { Trans } from './Trans';
import ValidationRulesInput from './ValidationRulesInput.vue';
import type { SelectedRule } from './ValidationRulesInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { store, update } from '@/routes/dynamic-content/fields';

const props = defineProps<{
    collectionId: number;
    field: CollectionField | null;
    fieldTypes: FieldTypeMeta[];
    validationRules: ValidationRuleMeta[];
}>();

const open = defineModel<boolean>('open', { default: false });

type FieldForm = {
    name: string;
    handle: string;
    instructions: string;
    type: string;
    settings: Record<string, FieldSettingValue>;
    multiple: boolean;
    options: FieldOption[];
    default: string;
    validation: SelectedRule[];
};

const form = useForm<FieldForm>(blankForm());
const handleTouched = ref(false);

/** Settings of a type, keeping current values and filling in defaults. */
function settingsFor(
    type: FieldTypeMeta | undefined,
    current: Record<string, FieldSettingValue> | null = null,
): Record<string, FieldSettingValue> {
    return Object.fromEntries(
        (type?.settings ?? []).map((setting) => {
            const value = current?.[setting.key];

            if (setting.type === 'multiselect') {
                const chosen = Array.isArray(value)
                    ? value
                    : Array.isArray(setting.default)
                      ? setting.default
                      : [];

                return [
                    setting.key,
                    chosen.filter((v) =>
                        setting.options.some((o) => o.value === v),
                    ),
                ];
            }

            const valid =
                value !== undefined &&
                value !== null &&
                (setting.type !== 'select' ||
                    setting.options.some((o) => o.value === String(value)));

            return [
                setting.key,
                valid
                    ? value
                    : (setting.default ??
                      (setting.type === 'boolean' ? false : null)),
            ];
        }),
    );
}

function parseRule(rule: string): SelectedRule {
    const index = rule.indexOf(':');

    return index === -1
        ? { name: rule, parameters: '' }
        : { name: rule.slice(0, index), parameters: rule.slice(index + 1) };
}

function blankForm(): FieldForm {
    const type = props.fieldTypes[0];

    return {
        name: '',
        handle: '',
        instructions: '',
        type: type?.key ?? 'string',
        settings: settingsFor(type),
        multiple: false,
        options: [],
        default: '',
        validation: [],
    };
}

function fromField(field: CollectionField): FieldForm {
    return {
        name: field.name,
        handle: field.handle,
        instructions: field.instructions ?? '',
        type: field.type,
        settings: settingsFor(
            props.fieldTypes.find((t) => t.key === field.type),
            field.settings,
        ),
        multiple: field.multiple,
        options: (field.options ?? []).map((o) => ({ ...o })),
        default: field.default ?? '',
        validation: (field.validation ?? []).map(parseRule),
    };
}

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    const data = props.field ? fromField(props.field) : blankForm();
    form.defaults(data);
    form.reset();
    form.clearErrors();
    handleTouched.value = props.field !== null;
});

const isEditing = computed(() => props.field !== null);

/** An existing field cannot switch between single and multiple values. */
const availableTypes = computed(() => {
    if (!props.field) {
        return props.fieldTypes;
    }

    return props.fieldTypes.filter((t) =>
        props.field?.multiple ? t.supports_multiple : !t.always_multiple,
    );
});

const selectedType = computed(() =>
    props.fieldTypes.find((t) => t.key === form.type),
);

watch(
    () => form.type,
    (_, oldKey) => {
        const type = selectedType.value;
        const oldType = props.fieldTypes.find((t) => t.key === oldKey);
        form.settings = settingsFor(type, form.settings);

        if (type?.supports_options && form.options.length === 0) {
            form.options.push({ label: '', value: '' });
        }

        if (!isEditing.value) {
            if (type?.always_multiple) {
                form.multiple = true;
            } else if (!type?.supports_multiple || oldType?.always_multiple) {
                form.multiple = false;
            }
        }
    },
);

watch(
    () => form.name,
    (name) => {
        if (!handleTouched.value) {
            form.handle = toHandle(name);
        }
    },
);

function addOption(): void {
    form.options.push({ label: '', value: '' });
}

function removeOption(index: number): void {
    form.options.splice(index, 1);
}

function optionLabelChanged(option: FieldOption, oldLabel: string): void {
    if (option.value === '' || option.value === toHandle(oldLabel)) {
        option.value = toHandle(option.label);
    }
}

function submit(): void {
    const route = props.field
        ? update({ collection: props.collectionId, field: props.field.id })
        : store(props.collectionId);

    form.transform((data) => ({
        ...data,
        settings: data.settings,
        options: selectedType.value?.supports_options ? data.options : [],
        validation: data.validation.map((rule) => {
            const parameters = rule.parameters.trim();

            return parameters === '' ? rule.name : `${rule.name}:${parameters}`;
        }),
    })).submit(route, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}

/** The default is stored as text; same truthy values as the server. */
const defaultIsOn = computed(() =>
    ['1', 'true', 'on', 'yes'].includes(form.default.toLowerCase()),
);

const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const settingErrors = computed(() =>
    Object.fromEntries(
        Object.entries(errors.value)
            .filter(([key]) => key.startsWith('settings.'))
            .map(([key, message]) => [key.slice('settings.'.length), message]),
    ),
);

const optionErrors = computed(() =>
    Object.entries(form.errors)
        .filter(([key]) => key.startsWith('options.'))
        .map(([, message]) => message),
);
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
            <form class="space-y-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>
                        {{ field ? t('fields.edit') : t('fields.add') }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ t('fields.dialogDescription') }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="field-name">{{ t('common.name') }}</Label>
                        <Input id="field-name" v-model="form.name" required />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="field-handle">{{
                            t('common.handle')
                        }}</Label>
                        <Input
                            id="field-handle"
                            v-model="form.handle"
                            class="font-mono"
                            required
                            @input="handleTouched = true"
                        />
                        <InputError :message="form.errors.handle" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="field-instructions">{{
                        t('fields.instructions')
                    }}</Label>
                    <Textarea
                        id="field-instructions"
                        v-model="form.instructions"
                        rows="2"
                        :placeholder="t('fields.instructionsPlaceholder')"
                    />
                    <InputError :message="form.errors.instructions" />
                </div>

                <div class="grid items-start gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="field-type">{{ t('common.type') }}</Label>
                        <Select v-model="form.type">
                            <SelectTrigger id="field-type" class="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="type in availableTypes"
                                    :key="type.key"
                                    :value="type.key"
                                >
                                    {{ type.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.type" />
                    </div>

                    <div
                        v-for="setting in selectedType?.settings ?? []"
                        :key="setting.key"
                        class="grid gap-2"
                    >
                        <template v-if="setting.type === 'boolean'">
                            <label
                                class="flex items-center gap-3 text-sm sm:mt-7"
                            >
                                <Checkbox
                                    :model-value="!!form.settings[setting.key]"
                                    @update:model-value="
                                        (value) =>
                                            (form.settings[setting.key] =
                                                value === true)
                                    "
                                />
                                <span class="font-medium">
                                    {{ setting.label }}
                                </span>
                            </label>
                        </template>
                        <template v-else-if="setting.type === 'multiselect'">
                            <Label :for="`field-setting-${setting.key}`">
                                {{ setting.label }}
                            </Label>
                            <SelectInput
                                :id="`field-setting-${setting.key}`"
                                :model-value="
                                    form.settings[setting.key] as string[]
                                "
                                :field="{
                                    name: setting.label,
                                    multiple: true,
                                    options: setting.options,
                                }"
                                :invalid="!!settingErrors[setting.key]"
                                @update:model-value="
                                    (value) =>
                                        (form.settings[setting.key] =
                                            value ?? [])
                                "
                            />
                        </template>
                        <template v-else>
                            <Label :for="`field-setting-${setting.key}`">
                                {{ setting.label }}
                            </Label>
                            <Select
                                v-if="setting.type === 'select'"
                                :model-value="
                                    form.settings[setting.key] == null
                                        ? undefined
                                        : String(form.settings[setting.key])
                                "
                                @update:model-value="
                                    (value) =>
                                        (form.settings[setting.key] =
                                            value == null
                                                ? null
                                                : String(value))
                                "
                            >
                                <SelectTrigger
                                    :id="`field-setting-${setting.key}`"
                                    class="w-full"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in setting.options"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <Input
                                v-else
                                :id="`field-setting-${setting.key}`"
                                :type="
                                    setting.type === 'number'
                                        ? 'number'
                                        : 'text'
                                "
                                :step="
                                    setting.type === 'number'
                                        ? 'any'
                                        : undefined
                                "
                                :model-value="
                                    (form.settings[setting.key] ?? '') as
                                        | string
                                        | number
                                "
                                :required="setting.required"
                                @update:model-value="
                                    (value) =>
                                        (form.settings[setting.key] =
                                            value === '' ? null : value)
                                "
                            />
                        </template>
                        <p
                            v-if="setting.help"
                            class="text-xs text-muted-foreground"
                        >
                            {{ setting.help }}
                        </p>
                        <InputError :message="settingErrors[setting.key]" />
                    </div>
                </div>

                <label
                    v-if="
                        selectedType?.supports_multiple &&
                        !selectedType.always_multiple
                    "
                    :class="[
                        'flex items-start gap-3 text-sm',
                        { 'cursor-not-allowed opacity-70': isEditing },
                    ]"
                >
                    <Checkbox
                        v-model="form.multiple"
                        class="mt-0.5"
                        :disabled="isEditing"
                    />
                    <span>
                        <span class="font-medium">{{
                            t('fields.multipleValues')
                        }}</span>
                        <span class="block text-muted-foreground">
                            {{
                                isEditing
                                    ? t('fields.multipleFixed')
                                    : t('fields.multipleHelp')
                            }}
                        </span>
                    </span>
                </label>

                <div v-if="selectedType?.supports_options" class="grid gap-2">
                    <Label>{{ t('fields.options') }}</Label>
                    <div
                        v-for="(option, index) in form.options"
                        :key="index"
                        class="flex items-center gap-2"
                    >
                        <Input
                            :model-value="option.label"
                            :placeholder="t('fields.optionLabel')"
                            @update:model-value="
                                (value) => {
                                    const old = option.label;
                                    option.label = String(value);
                                    optionLabelChanged(option, old);
                                }
                            "
                        />
                        <Input
                            v-model="option.value"
                            :placeholder="t('fields.optionValue')"
                            class="font-mono"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            :aria-label="t('fields.removeOption')"
                            @click="removeOption(index)"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                    <div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addOption"
                        >
                            <Plus /> {{ t('fields.addOption') }}
                        </Button>
                    </div>
                    <InputError :message="form.errors.options" />
                    <InputError
                        v-for="message in optionErrors"
                        :key="message"
                        :message="message"
                    />
                </div>

                <label
                    v-if="form.type === 'toggle'"
                    class="flex items-center gap-3 text-sm"
                >
                    <Checkbox
                        :model-value="defaultIsOn"
                        @update:model-value="
                            (value) =>
                                (form.default = value === true ? '1' : '')
                        "
                    />
                    <span class="font-medium">{{
                        t('fields.onByDefault')
                    }}</span>
                </label>
                <div v-else class="grid gap-2">
                    <Label for="field-default">{{
                        t('fields.defaultValue')
                    }}</Label>
                    <Input id="field-default" v-model="form.default" />
                    <p
                        v-if="form.multiple"
                        class="text-xs text-muted-foreground"
                    >
                        {{ t('fields.defaultMultipleHelp') }}
                    </p>
                    <InputError :message="form.errors.default" />
                </div>

                <div class="grid gap-2">
                    <Label for="field-validation">{{
                        t('fields.rules')
                    }}</Label>
                    <ValidationRulesInput
                        id="field-validation"
                        v-model="form.validation"
                        :rules="validationRules"
                        :errors="errors"
                    />
                    <p class="text-xs text-muted-foreground">
                        <Trans message="fields.rulesHelp">
                            <template #example>
                                <code>max:3</code>
                            </template>
                        </Trans>
                    </p>
                    <InputError :message="form.errors.validation" />
                </div>

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        @click="open = false"
                    >
                        {{ t('common.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ field ? t('fields.save') : t('fields.add') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
