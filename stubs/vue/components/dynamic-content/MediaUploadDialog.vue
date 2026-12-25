<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Upload, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { t } from './i18n';
import { folderLabel } from './media';
import { Trans } from './Trans';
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
import { store } from '@/routes/dynamic-content/media';

const props = defineProps<{
    directory: string;
    maxSize: number;
    /** Files dropped on the page before the dialog opened. */
    initialFiles?: File[];
}>();

const open = defineModel<boolean>('open', { default: false });

const form = useForm<{ files: File[]; directory: string; public: boolean }>({
    files: [],
    directory: '',
    public: true,
});
const input = ref<HTMLInputElement | null>(null);
const dragging = ref(false);

watch(open, (isOpen) => {
    if (isOpen) {
        form.reset();
        form.clearErrors();
        form.files = [...(props.initialFiles ?? [])];
    }
});

const tooLarge = computed(() =>
    form.files.filter((file) => file.size > props.maxSize * 1024),
);

const fileErrors = computed(() =>
    Object.entries(form.errors as Record<string, string | undefined>)
        .filter(([key]) => key.startsWith('files.'))
        .map(([key, message]) => {
            const file = form.files[Number(key.split('.')[1])];

            return file ? `${file.name}: ${message}` : message;
        }),
);

function add(files: FileList | File[] | null | undefined): void {
    form.files = [...form.files, ...Array.from(files ?? [])];
}

function onDrop(event: DragEvent): void {
    dragging.value = false;
    add(event.dataTransfer?.files);
}

function remove(index: number): void {
    form.files = form.files.filter((_, i) => i !== index);
}

function formatSize(bytes: number): string {
    return bytes > 1024 * 1024
        ? `${(bytes / 1024 / 1024).toFixed(1)} MB`
        : `${Math.ceil(bytes / 1024)} KB`;
}

function submit(): void {
    form.directory = props.directory;
    form.submit(store(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-lg">
            <form class="space-y-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ t('media.uploadFiles') }}</DialogTitle>
                    <DialogDescription>
                        <Trans message="media.uploadDescription">
                            <template #folder>
                                <span class="font-mono">{{
                                    folderLabel(directory)
                                }}</span>
                            </template>
                            <template #size>
                                {{ formatSize(maxSize * 1024) }}
                            </template>
                        </Trans>
                    </DialogDescription>
                </DialogHeader>

                <button
                    type="button"
                    :class="[
                        'flex w-full flex-col items-center gap-2 rounded-md border-2 border-dashed px-4 py-8 text-sm text-muted-foreground transition-colors',
                        dragging
                            ? 'border-primary bg-primary/5'
                            : 'hover:bg-muted/50',
                    ]"
                    @click="input?.click()"
                    @dragover.prevent="dragging = true"
                    @dragleave.prevent="dragging = false"
                    @drop.prevent="onDrop"
                >
                    <Upload class="size-6" />
                    {{ t('media.dropOrClick') }}
                </button>
                <input
                    ref="input"
                    type="file"
                    multiple
                    class="hidden"
                    @change="
                        add(($event.target as HTMLInputElement).files);
                        ($event.target as HTMLInputElement).value = '';
                    "
                />

                <ul
                    v-if="form.files.length"
                    class="max-h-48 divide-y overflow-y-auto rounded-md border text-sm"
                >
                    <li
                        v-for="(file, index) in form.files"
                        :key="`${file.name}-${index}`"
                        class="flex items-center gap-2 px-3 py-1.5"
                    >
                        <span class="flex-1 truncate">{{ file.name }}</span>
                        <span
                            :class="[
                                'text-xs',
                                tooLarge.includes(file)
                                    ? 'text-destructive'
                                    : 'text-muted-foreground',
                            ]"
                        >
                            {{ formatSize(file.size) }}
                        </span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-7"
                            :aria-label="
                                t('common.removeNamed', { name: file.name })
                            "
                            @click="remove(index)"
                        >
                            <X />
                        </Button>
                    </li>
                </ul>

                <label class="flex items-start gap-3 text-sm">
                    <Checkbox v-model="form.public" class="mt-0.5" />
                    <span>
                        <span class="font-medium">{{ t('media.public') }}</span>
                        <span class="block text-muted-foreground">
                            {{ t('media.uploadPublicHelp') }}
                        </span>
                    </span>
                </label>

                <div v-if="form.progress" class="h-1.5 rounded bg-muted">
                    <div
                        class="h-full rounded bg-primary transition-[width]"
                        :style="{ width: `${form.progress.percentage ?? 0}%` }"
                    />
                </div>

                <InputError :message="form.errors.files" />
                <InputError
                    v-for="message in fileErrors"
                    :key="message"
                    :message="message"
                />

                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        @click="open = false"
                    >
                        {{ t('common.cancel') }}
                    </Button>
                    <Button
                        type="submit"
                        :disabled="
                            form.processing ||
                            form.files.length === 0 ||
                            tooLarge.length > 0
                        "
                    >
                        {{
                            form.files.length
                                ? t('media.uploadCount', {
                                      count: form.files.length,
                                  })
                                : t('media.uploadFiles')
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
