<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { computed, watch, watchEffect } from 'vue';
import EntryFieldInput from '@/components/dynamic-content/EntryFieldInput.vue';
import { t } from '@/components/dynamic-content/i18n';
import type {
    CollectionField,
    DynamicCollection,
    EntryValue,
    FieldTypeMeta,
    LinkItem,
    MediaItem,
} from '@/components/dynamic-content/types';
import { rememberLinks } from '@/components/dynamic-content/links';
import { rememberMedia } from '@/components/dynamic-content/media';
import { useContent } from '@/components/dynamic-content/useContent';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/dynamic-content/collections';
import {
    create,
    edit,
    index as entriesIndex,
    store,
    update,
} from '@/routes/dynamic-content/entries';

const props = defineProps<{
    collection: DynamicCollection;
    fields: CollectionField[];
    fieldTypes: FieldTypeMeta[];
    entry: { id: number; created_at: string; updated_at: string } | null;
    values: Record<string, EntryValue>;
    media: Record<string, MediaItem>;
    links: Record<string, LinkItem>;
}>();

// Media and links used by this entry, so inputs can show them without a request.
watchEffect(() => rememberMedia(props.media));
watchEffect(() => rememberLinks(props.links));

const { canManageCollections } = useContent();

const title = computed(() =>
    props.entry
        ? t('entries.editNumbered', { id: props.entry.id })
        : t('entries.new'),
);

watchEffect(() =>
    setLayoutProps({
        breadcrumbs: [
            ...(canManageCollections.value
                ? [{ title: t('common.collections'), href: index() }]
                : []),
            {
                title: props.collection.name,
                href: entriesIndex(props.collection.id),
            },
            {
                title: title.value,
                href: props.entry
                    ? edit({
                          collection: props.collection.id,
                          entry: props.entry.id,
                      })
                    : create(props.collection.id),
            },
        ],
    }),
);

const form = useForm<Record<string, EntryValue>>({ ...props.values });

// After redirecting from "create" to "edit" the same page component is reused.
watch(
    () => props.values,
    (values) => {
        form.defaults({ ...values });
        form.reset();
    },
);

function submit(): void {
    const route = props.entry
        ? update({ collection: props.collection.id, entry: props.entry.id })
        : store(props.collection.id);

    form.submit(route, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${title} · ${collection.name}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <Heading
            :title="title"
            :description="
                entry
                    ? t('entries.updatedAt', {
                          date: new Date(entry.updated_at).toLocaleString(),
                      })
                    : t('entries.newDescription', { name: collection.name })
            "
        />

        <form class="max-w-2xl space-y-6" @submit.prevent="submit">
            <EntryFieldInput
                v-for="field in fields"
                :key="field.id"
                v-model="form[field.handle]"
                :field="field"
                :errors="form.errors"
            />

            <div class="flex items-center gap-2">
                <Button type="submit" :disabled="form.processing">
                    {{ entry ? t('entries.save') : t('entries.create') }}
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="entriesIndex(collection.id)">{{
                        t('common.cancel')
                    }}</Link>
                </Button>
            </div>
        </form>
    </div>
</template>
