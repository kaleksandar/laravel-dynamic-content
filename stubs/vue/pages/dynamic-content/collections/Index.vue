<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Database, List, Plus, Settings2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import { toHandle } from '@/components/dynamic-content/handle';
import { t } from '@/components/dynamic-content/i18n';
import { useContent } from '@/components/dynamic-content/useContent';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store } from '@/routes/dynamic-content/collections';
import { index as entriesIndex } from '@/routes/dynamic-content/entries';
import { index as fieldsIndex } from '@/routes/dynamic-content/fields';

type CollectionRow = {
    id: number;
    name: string;
    handle: string;
    fields_count: number;
    entries_count: number;
};

defineProps<{ collections: CollectionRow[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('common.collections'), href: index() }],
    },
});

const { canManageEntries } = useContent();

const open = ref(false);
const handleTouched = ref(false);
const form = useForm({ name: '', handle: '' });

watch(
    () => form.name,
    (name) => {
        if (!handleTouched.value) {
            form.handle = toHandle(name);
        }
    },
);

watch(open, (isOpen) => {
    if (isOpen) {
        form.reset();
        form.clearErrors();
        handleTouched.value = false;
    }
});

function submit(): void {
    form.submit(store(), { onSuccess: () => (open.value = false) });
}
</script>

<template>
    <Head :title="t('common.collections')" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="t('common.collections')"
                :description="t('collections.description')"
            />

            <Dialog v-model:open="open">
                <DialogTrigger as-child>
                    <Button><Plus /> {{ t('collections.new') }}</Button>
                </DialogTrigger>
                <DialogContent>
                    <form class="space-y-5" @submit.prevent="submit">
                        <DialogHeader>
                            <DialogTitle>{{
                                t('collections.new')
                            }}</DialogTitle>
                            <DialogDescription>
                                {{ t('collections.newDescription') }}
                            </DialogDescription>
                        </DialogHeader>

                        <div class="grid gap-2">
                            <Label for="collection-name">{{
                                t('common.name')
                            }}</Label>
                            <Input
                                id="collection-name"
                                v-model="form.name"
                                :placeholder="t('collections.namePlaceholder')"
                                required
                            />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="collection-handle">{{
                                t('common.handle')
                            }}</Label>
                            <Input
                                id="collection-handle"
                                v-model="form.handle"
                                class="font-mono"
                                :placeholder="
                                    t('collections.handlePlaceholder')
                                "
                                required
                                @input="handleTouched = true"
                            />
                            <InputError :message="form.errors.handle" />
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
                                {{ t('collections.create') }}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>

        <div
            v-if="collections.length === 0"
            class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed p-12 text-center"
        >
            <Database class="size-8 text-muted-foreground" />
            <p class="font-medium">{{ t('collections.empty') }}</p>
            <p class="text-sm text-muted-foreground">
                {{ t('collections.emptyDescription') }}
            </p>
        </div>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border"
        >
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-2 font-medium">
                            {{ t('common.name') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('common.handle') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('common.fields') }}
                        </th>
                        <th class="px-4 py-2 font-medium">
                            {{ t('common.entries') }}
                        </th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="collection in collections"
                        :key="collection.id"
                        class="border-t"
                    >
                        <td class="px-4 py-3 font-medium">
                            <Link
                                :href="
                                    canManageEntries
                                        ? entriesIndex(collection.id)
                                        : fieldsIndex(collection.id)
                                "
                                class="hover:underline"
                            >
                                {{ collection.name }}
                            </Link>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">
                            {{ collection.handle }}
                        </td>
                        <td class="px-4 py-3">{{ collection.fields_count }}</td>
                        <td class="px-4 py-3">
                            {{ collection.entries_count }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <Button variant="outline" size="sm" as-child>
                                    <Link :href="fieldsIndex(collection.id)">
                                        <Settings2 /> {{ t('common.settings') }}
                                    </Link>
                                </Button>
                                <Button
                                    v-if="canManageEntries"
                                    size="sm"
                                    as-child
                                >
                                    <Link :href="entriesIndex(collection.id)">
                                        <List /> {{ t('common.entries') }}
                                    </Link>
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
