<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { t } from './i18n';
import ImageCropper from './ImageCropper.vue';
import { mimeForExtension } from './media';
import type { MediaItem } from './types';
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
import { crop as cropRoute } from '@/routes/dynamic-content/media';

const props = defineProps<{ media: MediaItem | null }>();
const open = defineModel<boolean>('open', { default: false });

const ratios: { label: string; value: number | null }[] = [
    { label: t('media.cropFree'), value: null },
    { label: '1:1', value: 1 },
    { label: '4:3', value: 4 / 3 },
    { label: '3:2', value: 3 / 2 },
    { label: '16:9', value: 16 / 9 },
    { label: '3:4', value: 3 / 4 },
    { label: '9:16', value: 9 / 16 },
];

const aspect = ref<number | null>(null);
const cropper = ref<InstanceType<typeof ImageCropper> | null>(null);
const processing = ref(false);
const error = ref<string | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        aspect.value = null;
        error.value = null;
    }
});

async function save(copy: boolean): Promise<void> {
    if (!props.media || !cropper.value) {
        return;
    }

    processing.value = true;
    error.value = null;

    try {
        const blob = await cropper.value.crop(
            mimeForExtension(props.media.extension),
        );
        const file = new File([blob], props.media.name, { type: blob.type });

        router.post(
            cropRoute(props.media.id).url,
            { file, copy },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => (open.value = false),
                onError: (errors) =>
                    (error.value =
                        Object.values(errors)[0] ?? t('media.cropSaveFailed')),
                onFinish: () => (processing.value = false),
            },
        );
    } catch (e) {
        error.value = e instanceof Error ? e.message : String(e);
        processing.value = false;
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[95vh] overflow-y-auto sm:max-w-4xl">
            <DialogHeader>
                <DialogTitle>{{ t('media.cropImage') }}</DialogTitle>
                <DialogDescription>
                    {{ t('media.cropDescription', { name: media?.name }) }}
                </DialogDescription>
            </DialogHeader>

            <div class="flex flex-wrap gap-1.5">
                <Button
                    v-for="ratio in ratios"
                    :key="ratio.label"
                    type="button"
                    size="sm"
                    :variant="aspect === ratio.value ? 'default' : 'outline'"
                    @click="aspect = ratio.value"
                >
                    {{ ratio.label }}
                </Button>
            </div>

            <div class="rounded-md bg-muted/50 p-2">
                <ImageCropper
                    v-if="media && open"
                    ref="cropper"
                    :src="media.url"
                    :aspect="aspect"
                />
            </div>

            <InputError :message="error ?? undefined" />

            <DialogFooter class="gap-2">
                <Button
                    type="button"
                    variant="secondary"
                    :disabled="processing"
                    @click="open = false"
                >
                    {{ t('common.cancel') }}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    :disabled="processing"
                    @click="save(true)"
                >
                    {{ t('media.saveCopy') }}
                </Button>
                <Button
                    type="button"
                    :disabled="processing"
                    @click="save(false)"
                >
                    {{ t('common.save') }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
