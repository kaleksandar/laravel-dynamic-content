<script setup lang="ts">
import { Head, router, setLayoutProps } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref, watchEffect } from 'vue';
import CollectionSettingsLayout from '@/components/dynamic-content/CollectionSettingsLayout.vue';
import ConfirmDialog from '@/components/dynamic-content/ConfirmDialog.vue';
import FieldDialog from '@/components/dynamic-content/FieldDialog.vue';
import { t } from '@/components/dynamic-content/i18n';
import type {
    CollectionField,
    DynamicCollection,
    FieldTypeMeta,
    ValidationRuleMeta,
} from '@/components/dynamic-content/types';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/dynamic-content/collections';
import {
    destroy as destroyField,
    index as fieldsIndex,
} from '@/routes/dynamic-content/fields';

const props = defineProps<{
    collection: DynamicCollection;
    fields: CollectionField[];
    fieldTypes: FieldTypeMeta[];
    validationRules: ValidationRuleMeta[];
}>();

watchEffect(() =>
    setLayoutProps({
        breadcrumbs: [
            { title: t('common.collections'), href: index() },
            {
                title: props.collection.name,
                href: fieldsIndex(props.collection.id),
            },
            {
                title: t('common.fields'),
                href: fieldsIndex(props.collection.id),
            },
        ],
    }),
);

const fieldDialogOpen = ref(false);
const editingField = ref<CollectionField | null>(null);

function openFieldDialog(field: CollectionField | null): void {
    editingField.value = field;
    fieldDialogOpen.value = true;
}

const fieldToDelete = ref<CollectionField | null>(null);
const confirmOpen = ref(false);
const deleting = ref(false);

function askDeleteField(field: CollectionField): void {
    fieldToDelete.value = field;
    confirmOpen.value = true;
}

function deleteField(): void {
    if (!fieldToDelete.value) {
        return;
    }

    router.visit(
        destroyField({
            collection: props.collection.id,
            field: fieldToDelete.value.id,
        }),
        {
            preserveScroll: true,
            onStart: () => (deleting.value = true),
            onFinish: () => {
                deleting.value = false;
                confirmOpen.value = false;
            },
        },
    );
}

function typeLabel(field: CollectionField): string {
    const type = props.fieldTypes.find((t) => t.key === field.type);
    const label = type?.label ?? field.type;
    // Show the chosen options of select settings, e.g. "String · Email".
    const details = (type?.settings ?? [])
        .filter((setting) => ['select', 'multiselect'].includes(setting.type))
        .map((setting) => {
            const value = field.settings?.[setting.key];
            const chosen = Array.isArray(value) ? value : [String(value)];

            return setting.options
                .filter((o) => chosen.includes(o.value))
                .map((o) => o.label)
                .join(', ');
        })
        .filter(Boolean);

    return [label, ...details].join(' · ');
}
</script>

<template>
    <Head :title="t('fields.titleOf', { name: collection.name })" />

    <CollectionSettingsLayout :collection="collection">
        <section class="space-y-4">
            <div class="flex items-start justify-between gap-4">
                <Heading
                    variant="small"
                    :title="t('common.fields')"
                    :description="t('fields.description')"
                />
                <Button size="sm" @click="openFieldDialog(null)">
                    <Plus /> {{ t('fields.add') }}
                </Button>
            </div>

            <div
                v-if="fields.length === 0"
                class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                {{ t('fields.empty') }}
            </div>

            <div
                v-else
                class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
            >
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">#</th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('common.name') }}
                            </th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('common.handle') }}
                            </th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('common.type') }}
                            </th>
                            <th class="px-4 py-2 font-medium">
                                {{ t('fields.validation') }}
                            </th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="field in fields"
                            :key="field.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ field.id }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ field.name }}</div>
                                <div
                                    v-if="field.instructions"
                                    class="line-clamp-1 text-xs text-muted-foreground"
                                >
                                    {{ field.instructions }}
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                {{ field.handle }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-1">
                                    <Badge variant="secondary">
                                        {{ typeLabel(field) }}
                                    </Badge>
                                    <Badge
                                        v-if="field.multiple"
                                        variant="outline"
                                        >{{ t('fields.multiple') }}</Badge
                                    >
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                {{
                                    (field.validation ?? []).join(' | ') || '—'
                                }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="t('fields.edit')"
                                        @click="openFieldDialog(field)"
                                    >
                                        <Pencil />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="t('fields.delete')"
                                        @click="askDeleteField(field)"
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </CollectionSettingsLayout>

    <FieldDialog
        v-model:open="fieldDialogOpen"
        :collection-id="collection.id"
        :field="editingField"
        :field-types="fieldTypes"
        :validation-rules="validationRules"
    />

    <ConfirmDialog
        v-model:open="confirmOpen"
        :title="t('fields.deleteTitle', { name: fieldToDelete?.name })"
        :description="t('fields.deleteConfirm')"
        :processing="deleting"
        @confirm="deleteField"
    />
</template>
