<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check, Copy, Crop, Download, FileIcon, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import { t } from './i18n';
import Textarea from './Textarea.vue';
import type { MediaItem } from './types';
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
import { file, update } from '@/routes/dynamic-content/media';

const props = defineProps<{
    media: MediaItem | null;
    directories: string[];
}>();

const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ crop: [MediaItem]; delete: [MediaItem] }>();

const form = useForm({ alt: '', directory: '', public: true });
const copied = ref(false);

watch(open, (isOpen) => {
    if (isOpen && props.media) {
        form.defaults({
            alt: props.media.alt ?? '',
            directory: props.media.directory,
            public: props.media.public,
        });
        form.reset();
        form.clearErrors();
        copied.value = false;
    }
});

function absoluteUrl(url: string): string {
    return new URL(url, window.location.origin).toString();
}

async function copyUrl(): Promise<void> {
    if (!props.media) {
        return;
    }

    await navigator.clipboard.writeText(absoluteUrl(props.media.url));
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
}

function submit(): void {
    if (!props.media) {
        return;
    }

    form.submit(update(props.media.id), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            v-if="media"
            class="max-h-[95vh] overflow-y-auto sm:max-w-3xl"
        >
            <form class="space-y-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle class="truncate pr-6">
                        {{ media.name }}
                    </DialogTitle>
                    <DialogDescription class="font-mono text-xs break-all">
                        {{ media.path }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-5 md:grid-cols-[1fr_1fr]">
                    <div
                        class="flex min-h-48 items-center justify-center overflow-hidden rounded-md border bg-[repeating-conic-gradient(var(--color-muted)_0_25%,transparent_0_50%)] bg-size-[16px_16px]"
                    >
                        <img
                            v-if="media.is_image"
                            :src="media.url"
                            :alt="media.alt ?? ''"
                            class="max-h-80 object-contain"
                        />
                        <div
                            v-else
                            class="flex flex-col items-center gap-2 text-muted-foreground"
                        >
                            <FileIcon class="size-12" />
                            <span class="font-mono text-sm uppercase">
                                {{ media.extension || t('media.file') }}
                            </span>
                        </div>
                    </div>

                    <div class="grid content-start gap-4">
                        <div class="grid gap-2">
                            <Label for="media-alt">{{
                                t('media.altText')
                            }}</Label>
                            <Textarea
                                id="media-alt"
                                v-model="form.alt"
                                rows="3"
                                :placeholder="t('media.altPlaceholder')"
                            />
                            <InputError :message="form.errors.alt" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="media-directory">{{
                                t('media.folder')
                            }}</Label>
                            <Input
                                id="media-directory"
                                v-model="form.directory"
                                list="media-directories"
                                class="font-mono"
                                :placeholder="t('media.rootFolder')"
                            />
                            <datalist id="media-directories">
                                <option
                                    v-for="directory in directories"
                                    :key="directory"
                                    :value="directory"
                                />
                            </datalist>
                            <p class="text-xs text-muted-foreground">
                                {{ t('media.folderHelp') }}
                            </p>
                            <InputError :message="form.errors.directory" />
                        </div>

                        <label class="flex items-start gap-3 text-sm">
                            <Checkbox v-model="form.public" class="mt-0.5" />
                            <span>
                                <span class="font-medium">{{
                                    t('media.public')
                                }}</span>
                                <span class="block text-muted-foreground">
                                    {{ t('media.publicHelp') }}
                                </span>
                            </span>
                        </label>

                        <div class="grid gap-2">
                            <Label for="media-url">{{ t('media.url') }}</Label>
                            <div class="flex gap-2">
                                <Input
                                    id="media-url"
                                    :model-value="absoluteUrl(media.url)"
                                    readonly
                                    class="font-mono text-xs"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    :aria-label="t('media.copyUrl')"
                                    @click="copyUrl"
                                >
                                    <Check v-if="copied" />
                                    <Copy v-else />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>

                <DialogFooter class="gap-2 sm:justify-between">
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="destructive"
                            @click="emit('delete', media)"
                        >
                            <Trash2 /> {{ t('common.delete') }}
                        </Button>
                        <Button
                            v-if="media.can_crop"
                            type="button"
                            variant="outline"
                            @click="emit('crop', media)"
                        >
                            <Crop /> {{ t('media.crop') }}
                        </Button>
                        <Button variant="outline" as-child>
                            <a
                                :href="
                                    file.url(media.id, {
                                        query: { download: 1 },
                                    })
                                "
                            >
                                <Download /> {{ t('media.download') }}
                            </a>
                        </Button>
                    </div>
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            @click="open = false"
                        >
                            {{ t('common.cancel') }}
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            {{ t('common.save') }}
                        </Button>
                    </div>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
