import { useEffect, useImperativeHandle, useRef, useState } from 'react';
import type { PointerEvent as ReactPointerEvent, Ref } from 'react';
import {
    cropImage,
    dragSelection,
    handleClasses,
    handlesFor,
    initialSelection,
    pointOnImage,
} from './crop';
import type { DragMode, Rect, Size } from './crop';
import { t } from './i18n';
import { cn } from '@/lib/utils';

export type ImageCropperHandle = {
    /** Render the selection to a new image file. */
    crop: (type: string) => Promise<Blob>;
};

/**
 * Lightweight image cropper: drag the selection to move it, drag the
 * handles to resize it, or drag on the image to draw a new selection.
 * The crop itself happens in the browser on a canvas (see crop()).
 * Give it the image as key when the image can change.
 */
export default function ImageCropper({
    src,
    aspect,
    ref,
}: {
    src: string;
    /** Width / height ratio, null for a free selection. */
    aspect: number | null;
    ref?: Ref<ImageCropperHandle>;
}) {
    const image = useRef<HTMLImageElement>(null);
    const stopDragging = useRef<(() => void) | null>(null);

    /** Size of the original image, null until it is loaded. */
    const [natural, setNatural] = useState<Size | null>(null);
    const [scale, setScale] = useState(1);
    const [rect, setRect] = useState<Rect>({ x: 0, y: 0, w: 0, h: 0 });
    const [usedAspect, setUsedAspect] = useState(aspect);

    if (aspect !== usedAspect) {
        setUsedAspect(aspect);

        if (natural) {
            setRect(
                initialSelection(natural, aspect, {
                    x: rect.x + rect.w / 2,
                    y: rect.y + rect.h / 2,
                }),
            );
        }
    }

    // Layout size, which the opening animation of the dialog doesn't change.
    useEffect(() => {
        if (!natural) {
            return;
        }

        const img = image.current!;
        const observer = new ResizeObserver(() =>
            setScale(img.offsetWidth / natural.width),
        );
        observer.observe(img);

        return () => observer.disconnect();
    }, [natural]);

    useEffect(() => () => stopDragging.current?.(), []);

    useImperativeHandle(ref, () => ({
        crop: (type) =>
            image.current && natural
                ? cropImage(image.current, rect, type)
                : Promise.reject(new Error(t('media.cropNotLoaded'))),
    }));

    function onLoad(): void {
        const img = image.current!;
        const size = { width: img.naturalWidth, height: img.naturalHeight };

        setNatural(size);
        setScale(img.offsetWidth / size.width);
        setRect(initialSelection(size, aspect));
    }

    function start(event: ReactPointerEvent, mode: DragMode): void {
        if (!natural || event.button !== 0) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        const img = image.current!;
        const drag = { mode, from: pointOnImage(img, event), start: rect };

        const move = (e: PointerEvent) =>
            setRect(dragSelection(drag, pointOnImage(img, e), natural, aspect));
        const stop = () => {
            window.removeEventListener('pointermove', move);
            window.removeEventListener('pointerup', stop);
        };

        stopDragging.current = stop;
        window.addEventListener('pointermove', move);
        window.addEventListener('pointerup', stop);
    }

    return (
        <div className="flex justify-center">
            <div
                className="relative inline-block touch-none overflow-hidden select-none"
                onPointerDown={(event) => start(event, 'new')}
            >
                <img
                    ref={image}
                    src={src}
                    alt=""
                    draggable={false}
                    className="block max-h-[55vh] max-w-full"
                    onLoad={onLoad}
                />

                {natural && (
                    <div
                        className="absolute cursor-move border border-white shadow-[0_0_0_9999px_rgba(0,0,0,0.55)]"
                        style={{
                            left: rect.x * scale,
                            top: rect.y * scale,
                            width: rect.w * scale,
                            height: rect.h * scale,
                        }}
                        onPointerDown={(event) => start(event, 'move')}
                    >
                        {/* Rule of thirds */}
                        <div className="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3">
                            {Array.from({ length: 9 }, (_, cell) => (
                                <div
                                    key={cell}
                                    className="border border-white/30"
                                />
                            ))}
                        </div>

                        {handlesFor(aspect).map((handle) => (
                            <span
                                key={handle}
                                className={cn(
                                    'absolute size-3 rounded-sm border border-black/40 bg-white',
                                    handleClasses[handle],
                                )}
                                onPointerDown={(event) => start(event, handle)}
                            />
                        ))}

                        <span className="pointer-events-none absolute top-1 left-1 rounded bg-black/70 px-1.5 py-0.5 font-mono text-xs whitespace-nowrap text-white">
                            {Math.round(rect.w)} × {Math.round(rect.h)}
                        </span>
                    </div>
                )}
            </div>
        </div>
    );
}
