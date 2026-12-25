<script setup lang="ts">
import { Head, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import { ref, watchEffect } from 'vue';
import CollectionSettingsLayout from '@/components/dynamic-content/CollectionSettingsLayout.vue';
import ConfirmDialog from '@/components/dynamic-content/ConfirmDialog.vue';
import { t } from '@/components/dynamic-content/i18n';
import type { DynamicCollection } from '@/components/dynamic-content/types';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    destroy,
    edit,
    index,
    update,
} from '@/routes/dynamic-content/collections';
import { index as fieldsIndex } from '@/routes/dynamic-content/fields';

const props = defineProps<{
    collection: DynamicCollection;
    entriesCount: number;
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
                title: t('collections.general'),
                href: edit(props.collection.id),
            },
        ],
    }),
);

const form = useForm({
    name: props.collection.name,
    handle: props.collection.handle,
});

function save(): void {
    form.submit(update(props.collection.id), {
        preserveScroll: true,
        onSuccess: () => form.defaults(),
    });
}

const confirmOpen = ref(false);
const deleting = ref(false);

function deleteCollection(): void {
    router.visit(destroy(props.collection.id), {
        onStart: () => (deleting.value = true),
        onFinish: () => (deleting.value = false),
    });
}
</script>

<template>
    <Head :title="t('collections.settingsOf', { name: collection.name })" />

    <CollectionSettingsLayout :collection="collection">
        <div class="max-w-xl space-y-12">
            <section class="space-y-6">
                <Heading
                    variant="small"
                    :title="t('collections.general')"
                    :description="t('collections.generalDescription')"
                />
                <form class="space-y-6" @submit.prevent="save">
                    <div class="grid gap-2">
                        <Label for="settings-name">{{
                            t('common.name')
                        }}</Label>
                        <Input
                            id="settings-name"
                            v-model="form.name"
                            required
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="settings-handle">{{
                            t('common.handle')
                        }}</Label>
                        <Input
                            id="settings-handle"
                            v-model="form.handle"
                            class="font-mono"
                            required
                        />
                        <InputError :message="form.errors.handle" />
                    </div>
                    <Button
                        type="submit"
                        :disabled="form.processing || !form.isDirty"
                    >
                        {{ t('common.save') }}
                    </Button>
                </form>
            </section>

            <section class="space-y-6">
                <Heading
                    variant="small"
                    :title="t('collections.delete')"
                    :description="t('collections.deleteDescription')"
                />
                <div
                    class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
                >
                    <div class="space-y-0.5 text-red-600 dark:text-red-100">
                        <p class="font-medium">
                            {{ t('collections.warning') }}
                        </p>
                        <p class="text-sm">
                            {{
                                t('collections.deleteWarning', {
                                    count: entriesCount,
                                })
                            }}
                        </p>
                    </div>
                    <Button variant="destructive" @click="confirmOpen = true">
                        {{ t('collections.delete') }}
                    </Button>
                </div>
            </section>
        </div>
    </CollectionSettingsLayout>

    <ConfirmDialog
        v-model:open="confirmOpen"
        :title="t('collections.deleteTitle', { name: collection.name })"
        :description="t('collections.deleteConfirm')"
        :processing="deleting"
        @confirm="deleteCollection"
    />
</template>
