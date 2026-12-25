<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Crop,
    FileIcon,
    Folder,
    FolderPlus,
    Lock,
    Pencil,
    Search,
    Trash2,
    Upload,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/dynamic-content/ConfirmDialog.vue';
import { t } from '@/components/dynamic-content/i18n';
import { folderLabel, folderTrail } from '@/components/dynamic-content/media';
import MediaCropDialog from '@/components/dynamic-content/MediaCropDialog.vue';
import MediaEditDialog from '@/components/dynamic-content/MediaEditDialog.vue';
import MediaUploadDialog from '@/components/dynamic-content/MediaUploadDialog.vue';
import type {
    MediaItem,
    MediaListing,
} from '@/components/dynamic-content/types';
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
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index } from '@/routes/dynamic-content/media';

const props = defineProps<
    MediaListing & {
        directories: string[];
    }
>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: t('common.media'), href: index() }],
    },
});

const searching = computed(() => props.filters.search !== '');
const trail = computed(() => folderTrail(props.filters.directory));

function folderUrl(directory: string): string {
    return index.url({ query: { directory: directory || undefined } });
}

/* ---------------- Search ---------------- */

const search = ref(props.filters.search);
let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(search, (value) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(
            index.url({
                query: {
                    directory: props.filters.directory || undefined,
                    search: value.trim() || undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 300);
});

/* ---------------- New folder ---------------- */

const folderOpen = ref(false);
const folderName = ref('');
const folderError = ref<string | null>(null);

watch(folderOpen, (isOpen) => {
    if (isOpen) {
        folderName.value = '';
        folderError.value = null;
    }
});

/** Folders exist once they contain a file, so this opens the (empty) folder. */
function createFolder(): void {
    const name = folderName.value.trim().replace(/^\/+|\/+$/g, '');

    if (name === '') {
        folderError.value = t('media.folderRequired');

        return;
    }

    folderOpen.value = false;
    router.visit(
        folderUrl(
            props.filters.directory
                ? `${props.filters.directory}/${name}`
                : name,
        ),
    );
}

/* ---------------- Upload ---------------- */

const uploadOpen = ref(false);
const droppedFiles = ref<File[]>([]);
const pageDragging = ref(false);

function openUpload(files: File[] = []): void {
    droppedFiles.value = files;
    uploadOpen.value = true;
}

function onPageDrop(event: DragEvent): void {
    pageDragging.value = false;
    const files = Array.from(event.dataTransfer?.files ?? []);

    if (files.length) {
        openUpload(files);
    }
}

function onPageDragOver(event: DragEvent): void {
    if (event.dataTransfer?.types.includes('Files') && !uploadOpen.value) {
        pageDragging.value = true;
    }
}

/* ---------------- Edit / crop / delete ---------------- */

const selected = ref<MediaItem | null>(null);
const editOpen = ref(false);
const cropOpen = ref(false);
const deleteOpen = ref(false);
const deleting = ref(false);

// Keep the open dialog in sync after a save reloads the page props.
watch(
    () => props.media.data,
    (items) => {
        if (selected.value) {
            selected.value =
                items.find((item) => item.id === selected.value!.id) ??
                selected.value;
        }
    },
);

function openEdit(item: MediaItem): void {
    selected.value = item;
    editOpen.value = true;
}

function openCrop(item: MediaItem): void {
    selected.value = item;
    editOpen.value = false;
    cropOpen.value = true;
}

function askDelete(item: MediaItem): void {
    selected.value = item;
    editOpen.value = false;
    deleteOpen.value = true;
}

function deleteMedia(): void {
    if (!selected.value) {
        return;
    }

    router.visit(destroy(selected.value.id), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            deleteOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('common.media')" />

    <div
        class="relative flex h-full flex-1 flex-col gap-6 p-4"
        @dragover.prevent="onPageDragOver"
        @dragleave.self="pageDragging = false"
        @drop.prevent="onPageDrop"
    >
        <div
            v-if="pageDragging"
            class="pointer-events-none absolute inset-2 z-10 flex items-center justify-center rounded-xl border-2 border-dashed border-primary bg-primary/5 text-sm font-medium text-primary"
        >
            {{
                t('media.dropToFolder', {
                    folder: folderLabel(filters.directory),
                })
            }}
        </div>

        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="t('common.media')"
                :description="t('media.description')"
            />

            <div class="flex flex-wrap gap-2">
                <Button variant="outline" @click="folderOpen = true">
                    <FolderPlus /> {{ t('media.newFolder') }}
                </Button>
                <Button @click="openUpload()"
                    ><Upload /> {{ t('media.upload') }}</Button
                >
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <nav
                class="flex flex-wrap items-center gap-1 text-sm"
                :aria-label="t('media.folder')"
            >
                <template v-if="searching">
                    <span class="text-muted-foreground">
                        {{ t('media.searchResults') }}
                    </span>
                </template>
                <template v-else>
                    <Link
                        :href="folderUrl('')"
                        :class="[
                            'rounded px-1.5 py-0.5 hover:bg-muted',
                            trail.length === 0 && 'font-medium',
                        ]"
                    >
                        {{ t('media.all') }}
                    </Link>
                    <template v-for="(part, i) in trail" :key="part.path">
                        <ChevronRight class="size-3.5 text-muted-foreground" />
                        <Link
                            :href="folderUrl(part.path)"
                            :class="[
                                'rounded px-1.5 py-0.5 hover:bg-muted',
                                i === trail.length - 1 && 'font-medium',
                            ]"
                        >
                            {{ part.name }}
                        </Link>
                    </template>
                </template>
            </nav>

            <div class="relative w-full sm:w-64">
                <Search
                    class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    :placeholder="t('media.search')"
                    class="pl-8"
                    :aria-label="t('media.search')"
                />
            </div>
        </div>

        <div
            v-if="folders.length"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6"
        >
            <Link
                v-for="folder in folders"
                :key="folder.path"
                :href="folderUrl(folder.path)"
                class="flex items-center gap-3 rounded-lg border px-3 py-2.5 transition-colors hover:bg-muted/50"
            >
                <Folder class="size-5 shrink-0 text-muted-foreground" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium">
                        {{ folder.name }}
                    </span>
                    <span class="block text-xs text-muted-foreground">
                        {{ t('media.fileCount', { count: folder.count }) }}
                    </span>
                </span>
            </Link>
        </div>

        <div
            v-if="media.data.length"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6"
        >
            <div
                v-for="item in media.data"
                :key="item.id"
                class="group relative overflow-hidden rounded-lg border"
            >
                <button
                    type="button"
                    class="block w-full text-left"
                    @click="openEdit(item)"
                >
                    <div
                        class="flex aspect-square items-center justify-center bg-muted/50"
                    >
                        <img
                            v-if="item.is_image"
                            :src="item.url"
                            :alt="item.alt ?? ''"
                            loading="lazy"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex flex-col items-center gap-1 text-muted-foreground"
                        >
                            <FileIcon class="size-10" />
                            <span class="font-mono text-xs uppercase">
                                {{ item.extension || t('media.file') }}
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 px-2.5 py-2">
                        <Lock
                            v-if="!item.public"
                            class="size-3.5 shrink-0 text-muted-foreground"
                            :aria-label="t('media.private')"
                        />
                        <span class="truncate text-sm" :title="item.name">
                            {{ item.name }}
                        </span>
                    </div>
                    <div
                        v-if="searching && item.directory"
                        class="-mt-1.5 truncate px-2.5 pb-2 font-mono text-xs text-muted-foreground"
                    >
                        {{ item.directory }}
                    </div>
                </button>

                <div
                    class="absolute top-2 right-2 flex gap-1 opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100"
                >
                    <Button
                        variant="secondary"
                        size="icon"
                        class="size-7"
                        :aria-label="t('common.editNamed', { name: item.name })"
                        @click="openEdit(item)"
                    >
                        <Pencil />
                    </Button>
                    <Button
                        v-if="item.can_crop"
                        variant="secondary"
                        size="icon"
                        class="size-7"
                        :aria-label="t('media.cropNamed', { name: item.name })"
                        @click="openCrop(item)"
                    >
                        <Crop />
                    </Button>
                    <Button
                        variant="secondary"
                        size="icon"
                        class="size-7 text-destructive"
                        :aria-label="
                            t('common.deleteNamed', { name: item.name })
                        "
                        @click="askDelete(item)"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </div>
        </div>

        <div
            v-else-if="!folders.length"
            class="flex flex-1 flex-col items-center justify-center gap-3 rounded-xl border border-dashed p-10 text-center"
        >
            <Upload class="size-8 text-muted-foreground" />
            <p class="text-sm text-muted-foreground">
                {{ searching ? t('media.noResults') : t('media.folderEmpty') }}
            </p>
            <Button v-if="!searching" variant="outline" @click="openUpload()">
                <Upload /> {{ t('media.uploadFiles') }}
            </Button>
        </div>

        <div
            v-if="media.last_page > 1"
            class="flex items-center justify-between gap-4 text-sm text-muted-foreground"
        >
            <span>
                {{
                    t('media.range', {
                        from: media.from,
                        to: media.to,
                        total: media.total,
                    })
                }}
            </span>
            <div class="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!media.prev_page_url"
                    @click="
                        media.prev_page_url &&
                        router.visit(media.prev_page_url, {
                            preserveScroll: true,
                        })
                    "
                >
                    <ChevronLeft /> {{ t('common.previous') }}
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="!media.next_page_url"
                    @click="
                        media.next_page_url &&
                        router.visit(media.next_page_url, {
                            preserveScroll: true,
                        })
                    "
                >
                    {{ t('common.next') }} <ChevronRight />
                </Button>
            </div>
        </div>
    </div>

    <Dialog v-model:open="folderOpen">
        <DialogContent class="sm:max-w-md">
            <form class="space-y-5" @submit.prevent="createFolder">
                <DialogHeader>
                    <DialogTitle>{{ t('media.newFolder') }}</DialogTitle>
                    <DialogDescription>
                        {{
                            t('media.newFolderDescription', {
                                folder: folderLabel(filters.directory),
                            })
                        }}
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-2">
                    <Label for="folder-name">{{ t('common.name') }}</Label>
                    <Input id="folder-name" v-model="folderName" autofocus />
                    <InputError :message="folderError ?? undefined" />
                </div>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        @click="folderOpen = false"
                    >
                        {{ t('common.cancel') }}
                    </Button>
                    <Button type="submit">{{ t('media.openFolder') }}</Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <MediaUploadDialog
        v-model:open="uploadOpen"
        :directory="filters.directory"
        :max-size="maxSize"
        :initial-files="droppedFiles"
    />

    <MediaEditDialog
        v-model:open="editOpen"
        :media="selected"
        :directories="directories"
        @crop="openCrop"
        @delete="askDelete"
    />

    <MediaCropDialog v-model:open="cropOpen" :media="selected" />

    <ConfirmDialog
        v-model:open="deleteOpen"
        :title="t('media.deleteTitle')"
        :description="t('media.deleteConfirm', { name: selected?.name })"
        :processing="deleting"
        @confirm="deleteMedia"
    />
</template>
