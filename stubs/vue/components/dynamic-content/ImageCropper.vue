<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import {
    cropImage,
    dragSelection,
    handleClasses,
    handlesFor,
    initialSelection,
    pointOnImage,
} from './crop';
import type { Drag, DragMode, Rect } from './crop';
import { t } from './i18n';

/**
 * Lightweight image cropper: drag the selection to move it, drag the
 * handles to resize it, or drag on the image to draw a new selection.
 * The crop itself happens in the browser on a canvas (see crop()).
 */
const props = defineProps<{
    src: string;
    /** Width / height ratio, null for a free selection. */
    aspect: number | null;
}>();

const image = ref<HTMLImageElement | null>(null);
const natural = ref({ width: 0, height: 0 });
const scale = ref(1);
const rect = ref<Rect>({ x: 0, y: 0, w: 0, h: 0 });
const loaded = ref(false);

let observer: ResizeObserver | null = null;
let drag: Drag | null = null;

const box = computed(() => ({
    left: `${rect.value.x * scale.value}px`,
    top: `${rect.value.y * scale.value}px`,
    width: `${rect.value.w * scale.value}px`,
    height: `${rect.value.h * scale.value}px`,
}));

const size = computed(
    () => `${Math.round(rect.value.w)} × ${Math.round(rect.value.h)}`,
);

function onLoad(): void {
    const img = image.value!;
    natural.value = { width: img.naturalWidth, height: img.naturalHeight };
    updateScale();
    rect.value = initialSelection(natural.value, props.aspect);
    loaded.value = true;

    observer?.disconnect();
    observer = new ResizeObserver(updateScale);
    observer.observe(img);
}

/** Layout size, which the opening animation of the dialog doesn't change. */
function updateScale(): void {
    if (image.value && natural.value.width) {
        scale.value = image.value.offsetWidth / natural.value.width;
    }
}

watch(
    () => props.aspect,
    (aspect) => {
        if (loaded.value) {
            const { x, y, w, h } = rect.value;
            rect.value = initialSelection(natural.value, aspect, {
                x: x + w / 2,
                y: y + h / 2,
            });
        }
    },
);

watch(
    () => props.src,
    () => (loaded.value = false),
);

function start(event: PointerEvent, mode: DragMode): void {
    if (!loaded.value || event.button !== 0) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    drag = {
        mode,
        from: pointOnImage(image.value!, event),
        start: { ...rect.value },
    };

    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', stop, { once: true });
}

function move(event: PointerEvent): void {
    if (drag) {
        rect.value = dragSelection(
            drag,
            pointOnImage(image.value!, event),
            natural.value,
            props.aspect,
        );
    }
}

function stop(): void {
    drag = null;
    window.removeEventListener('pointermove', move);
    window.removeEventListener('pointerup', stop);
}

onBeforeUnmount(() => {
    stop();
    observer?.disconnect();
});

/** Render the selection to a new image file. */
function crop(type: string): Promise<Blob> {
    return image.value && loaded.value
        ? cropImage(image.value, rect.value, type)
        : Promise.reject(new Error(t('media.cropNotLoaded')));
}

defineExpose({ crop });
</script>

<template>
    <div class="flex justify-center">
        <div
            class="relative inline-block touch-none overflow-hidden select-none"
            @pointerdown="start($event, 'new')"
        >
            <img
                ref="image"
                :src="src"
                alt=""
                draggable="false"
                class="block max-h-[55vh] max-w-full"
                @load="onLoad"
            />

            <div
                v-if="loaded"
                class="absolute cursor-move border border-white shadow-[0_0_0_9999px_rgba(0,0,0,0.55)]"
                :style="box"
                @pointerdown="start($event, 'move')"
            >
                <!-- Rule of thirds -->
                <div
                    class="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3"
                >
                    <div
                        v-for="cell in 9"
                        :key="cell"
                        class="border border-white/30"
                    />
                </div>

                <span
                    v-for="handle in handlesFor(aspect)"
                    :key="handle"
                    :class="[
                        'absolute size-3 rounded-sm border border-black/40 bg-white',
                        handleClasses[handle],
                    ]"
                    @pointerdown="start($event, handle)"
                />

                <span
                    class="pointer-events-none absolute top-1 left-1 rounded bg-black/70 px-1.5 py-0.5 font-mono text-xs whitespace-nowrap text-white"
                >
                    {{ size }}
                </span>
            </div>
        </div>
    </div>
</template>
