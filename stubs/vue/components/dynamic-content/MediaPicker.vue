<script setup lang="ts">
import {
    Check,
    ChevronLeft,
    ChevronRight,
    FileIcon,
    Folder,
    Lock,
    Search,
    Upload,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { t } from './i18n';
import { browseMedia, folderTrail, uploadMedia } from './media';
import type { MediaItem, MediaListing } from './types';
import { useContent } from './useContent';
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
import { Spinner } from '@/components/ui/spinner';

const props = defineProps<{
    multiple: boolean;
    imagesOnly: boolean;
    /** Folder opened first, uploads go to the folder that is open. */
    directory: string;
}>();

const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ select: [MediaItem[]] }>();

const { canManageMedia } = useContent();

const current = ref('');
const search = ref('');
const page = ref(1);
const listing = ref<MediaListing | null>(null);
const loading = ref(false);
const uploading = ref(false);
const error = ref<string | null>(null);
const chosen = ref<MediaItem[]>([]);
const fileInput = ref<HTMLInputElement | null>(null);

const trail = computed(() => folderTrail(current.value));
const accept = computed(() => (props.imagesOnly ? 'image/*' : undefined));

watch(open, (isOpen) => {
    if (isOpen) {
        current.value = props.directory;
        search.value = '';
        page.value = 1;
        chosen.value = [];
        error.value = null;
        load();
    }
});

let searchTimer: ReturnType<typeof setTimeout> | undefined;

watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        page.value = 1;
        load();
    }, 300);
});

let requestId = 0;

async function load(): Promise<void> {
    const id = ++requestId;
    loading.value = true;

    try {
        const result = await browseMedia({
            directory: current.value,
            search: search.value.trim(),
            page: page.value,
            images: props.imagesOnly,
        });

        if (id === requestId) {
            listing.value = result;
            error.value = null;

            if (!search.value.trim()) {
                current.value = result.filters.directory;
            }
        }
    } catch (e) {
        if (id === requestId) {
            error.value = e instanceof Error ? e.message : String(e);
        }
    } finally {
        if (id === requestId) {
            loading.value = false;
        }
    }
}

function openFolder(directory: string): void {
    current.value = directory;
    search.value = '';
    page.value = 1;
    load();
}

function goToPage(next: number): void {
    page.value = next;
    load();
}

function isChosen(item: MediaItem): boolean {
    return chosen.value.some((c) => c.id === item.id);
}

function toggle(item: MediaItem): void {
    if (!props.multiple) {
        chosen.value = isChosen(item) ? [] : [item];

        return;
    }

    chosen.value = isChosen(item)
        ? chosen.value.filter((c) => c.id !== item.id)
        : [...chosen.value, item];
}

function pickNow(item: MediaItem): void {
    if (!props.multiple) {
        emit('select', [item]);
        open.value = false;
    }
}

function confirm(): void {
    emit('select', chosen.value);
    open.value = false;
}

async function upload(files: FileList | null): Promise<void> {
    if (!files?.length) {
        return;
    }

    uploading.value = true;
    error.value = null;

    try {
        const items = await uploadMedia(Array.from(files), current.value);
        const usable = props.imagesOnly
            ? items.filter((item) => item.is_image)
            : items;

        chosen.value = props.multiple
            ? [...chosen.value, ...usable]
            : usable.slice(-1);
        search.value = '';
        await load();

        // After loading, which clears the error.
        if (usable.length < items.length) {
            error.value = t('media.pickOnlyImages');
        }
    } catch (e) {
        error.value = e instanceof Error ? e.message : String(e);
    } finally {
        uploading.value = false;

        if (fileInput.value) {
            fileInput.value.value = '';
        }
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="flex max-h-[90vh] flex-col sm:max-w-4xl">
            <DialogHeader>
                <DialogTitle>
                    {{ multiple ? t('media.pickMany') : t('media.pickOne') }}
                </DialogTitle>
                <DialogDescription>
                    {{
                        canManageMedia
                            ? t(
                                  imagesOnly
                                      ? 'media.pickOrUploadImages'
                                      : 'media.pickOrUploadFiles',
                              )
                            : t(
                                  imagesOnly
                                      ? 'media.pickImages'
                                      : 'media.pickFiles',
                              )
                    }}
                </DialogDescription>
            </DialogHeader>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav
                    class="flex flex-wrap items-center gap-1 text-sm"
                    :aria-label="t('media.folder')"
                >
                    <button
                        type="button"
                        class="rounded px-1.5 py-0.5 hover:bg-muted"
                        @click="openFolder('')"
                    >
                        {{ t('media.all') }}
                    </button>
                    <template v-for="part in trail" :key="part.path">
                        <ChevronRight class="size-3.5 text-muted-foreground" />
                        <button
                            type="button"
                            class="rounded px-1.5 py-0.5 hover:bg-muted"
                            @click="openFolder(part.path)"
                        >
                            {{ part.name }}
                        </button>
                    </template>
                </nav>
                <div class="flex flex-wrap gap-2">
                    <div class="relative w-full sm:w-56">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            :placeholder="t('media.searchPlaceholder')"
                            class="pl-8"
                            :aria-label="t('media.searchMedia')"
                        />
                    </div>
                    <Button
                        v-if="canManageMedia"
                        type="button"
                        variant="outline"
                        :disabled="uploading"
                        @click="fileInput?.click()"
                    >
                        <Spinner v-if="uploading" />
                        <Upload v-else />
                        {{ t('media.upload') }}
                    </Button>
                    <input
                        v-if="canManageMedia"
                        ref="fileInput"
                        type="file"
                        class="hidden"
                        :multiple="multiple"
                        :accept="accept"
                        @change="
                            upload(($event.target as HTMLInputElement).files)
                        "
                    />
                </div>
            </div>

            <InputError :message="error ?? undefined" />

            <div class="min-h-64 flex-1 overflow-y-auto">
                <div
                    v-if="loading && !listing"
                    class="flex h-64 items-center justify-center"
                >
                    <Spinner />
                </div>

                <template v-else-if="listing">
                    <div
                        v-if="listing.folders.length"
                        class="mb-3 grid grid-cols-2 gap-2 sm:grid-cols-4"
                    >
                        <button
                            v-for="folder in listing.folders"
                            :key="folder.path"
                            type="button"
                            class="flex items-center gap-2 rounded-md border px-3 py-2 text-left text-sm hover:bg-muted/50"
                            @click="openFolder(folder.path)"
                        >
                            <Folder
                                class="size-4 shrink-0 text-muted-foreground"
                            />
                            <span class="truncate">{{ folder.name }}</span>
                        </button>
                    </div>

                    <div
                        v-if="listing.media.data.length"
                        :class="[
                            'grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6',
                            loading && 'opacity-60',
                        ]"
                    >
                        <button
                            v-for="item in listing.media.data"
                            :key="item.id"
                            type="button"
                            :class="[
                                'relative overflow-hidden rounded-md border text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                isChosen(item) &&
                                    'border-primary ring-2 ring-primary',
                            ]"
                            :aria-pressed="isChosen(item)"
                            @click="toggle(item)"
                            @dblclick="pickNow(item)"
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
                                <FileIcon
                                    v-else
                                    class="size-8 text-muted-foreground"
                                />
                            </div>
                            <div class="flex items-center gap-1 px-2 py-1.5">
                                <Lock
                                    v-if="!item.public"
                                    class="size-3 shrink-0 text-muted-foreground"
                                />
                                <span class="truncate text-xs">
                                    {{ item.name }}
                                </span>
                            </div>
                            <span
                                v-if="isChosen(item)"
                                class="absolute top-1.5 right-1.5 flex size-5 items-center justify-center rounded-full bg-primary text-primary-foreground"
                            >
                                <Check class="size-3.5" />
                            </span>
                        </button>
                    </div>

                    <p
                        v-else-if="!listing.folders.length"
                        class="py-16 text-center text-sm text-muted-foreground"
                    >
                        {{
                            search
                                ? t('media.noResults')
                                : canManageMedia
                                  ? t('media.pickEmptyUpload')
                                  : t('media.pickEmpty')
                        }}
                    </p>

                    <div
                        v-if="listing.media.last_page > 1"
                        class="mt-3 flex items-center justify-end gap-2"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="page <= 1"
                            @click="goToPage(page - 1)"
                        >
                            <ChevronLeft /> {{ t('common.previous') }}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="page >= listing.media.last_page"
                            @click="goToPage(page + 1)"
                        >
                            {{ t('common.next') }} <ChevronRight />
                        </Button>
                    </div>
                </template>
            </div>

            <DialogFooter class="gap-2">
                <Button type="button" variant="secondary" @click="open = false">
                    {{ t('common.cancel') }}
                </Button>
                <Button
                    type="button"
                    :disabled="chosen.length === 0"
                    @click="confirm"
                >
                    {{ t('media.use', { count: Math.max(chosen.length, 1) }) }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
