<script setup lang="ts">
import { FileIcon, ImagePlus, Lock, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { t } from '../i18n';
import { ensureMedia, mediaCache } from '../media';
import MediaPicker from '../MediaPicker.vue';
import type { CollectionField, EntryValue, MediaItem } from '../types';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    field: CollectionField;
    id?: string;
    invalid?: boolean;
}>();

/** A media id, or a list of ids for multiple fields. */
const model = defineModel<EntryValue>();

const pickerOpen = ref(false);
const failed = ref(false);

const ids = computed<number[]>(() => {
    const raw = Array.isArray(model.value)
        ? model.value
        : model.value === null ||
            model.value === undefined ||
            model.value === ''
          ? []
          : [model.value];

    return raw.map(Number).filter((id) => Number.isFinite(id) && id > 0);
});

const items = computed(() =>
    ids.value.map((id) => ({ id, media: mediaCache.get(id) ?? null })),
);

watch(
    ids,
    (value) => {
        ensureMedia(value).catch(() => (failed.value = true));
    },
    { immediate: true },
);

const imagesOnly = computed(
    () => (props.field.settings?.accept ?? 'images') === 'images',
);
const uploadDirectory = computed(() =>
    String(props.field.settings?.directory ?? ''),
);

function set(next: number[]): void {
    model.value = props.field.multiple ? next.map(String) : (next[0] ?? null);
}

function onSelect(selected: MediaItem[]): void {
    const chosen = selected.map((item) => item.id);

    set(
        props.field.multiple
            ? [...new Set([...ids.value, ...chosen])]
            : chosen.slice(0, 1),
    );
}

function remove(id: number): void {
    set(ids.value.filter((value) => value !== id));
}
</script>

<template>
    <div class="grid gap-2">
        <div
            v-if="items.length"
            :class="[
                'flex flex-wrap gap-2 rounded-md',
                invalid && 'ring-2 ring-destructive/40',
            ]"
        >
            <div
                v-for="{ id: mediaId, media } in items"
                :key="mediaId"
                class="group relative w-28 overflow-hidden rounded-md border"
            >
                <div
                    class="flex aspect-square items-center justify-center bg-muted/50"
                >
                    <img
                        v-if="media?.is_image"
                        :src="media.url"
                        :alt="media.alt ?? ''"
                        class="size-full object-cover"
                    />
                    <FileIcon v-else class="size-8 text-muted-foreground" />
                </div>
                <div class="flex items-center gap-1 px-1.5 py-1">
                    <Lock
                        v-if="media && !media.public"
                        class="size-3 shrink-0 text-muted-foreground"
                    />
                    <span
                        class="truncate text-xs"
                        :title="media?.path ?? `#${mediaId}`"
                    >
                        {{
                            media?.name ??
                            (failed
                                ? t('media.missing', { id: mediaId })
                                : t('common.loading'))
                        }}
                    </span>
                </div>
                <Button
                    type="button"
                    variant="secondary"
                    size="icon"
                    class="absolute top-1 right-1 size-6 opacity-0 transition-opacity group-focus-within:opacity-100 group-hover:opacity-100"
                    :aria-label="
                        t('common.removeNamed', {
                            name: media?.name ?? t('media.file'),
                        })
                    "
                    @click="remove(mediaId)"
                >
                    <X />
                </Button>
            </div>
        </div>

        <div>
            <Button
                :id="id"
                type="button"
                variant="outline"
                size="sm"
                :aria-invalid="invalid || undefined"
                @click="pickerOpen = true"
            >
                <ImagePlus />
                {{
                    field.multiple
                        ? t('media.addFiles')
                        : items.length
                          ? t('media.replaceFile')
                          : t('media.chooseFile')
                }}
            </Button>
        </div>

        <MediaPicker
            v-model:open="pickerOpen"
            :multiple="field.multiple"
            :images-only="imagesOnly"
            :directory="uploadDirectory"
            @select="onSelect"
        />
    </div>
</template>
