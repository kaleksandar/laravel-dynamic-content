import { t } from './i18n';

/** The selection of the image cropper, in pixels of the original image. */
export type Rect = { x: number; y: number; w: number; h: number };
export type Point = { x: number; y: number };
export type Size = { width: number; height: number };

export type CropHandle = 'n' | 's' | 'e' | 'w' | 'ne' | 'nw' | 'se' | 'sw';
export type DragMode = 'move' | 'new' | CropHandle;

export type Drag = {
    mode: DragMode;
    /** Where the pointer went down. */
    from: Point;
    /** The selection at that moment. */
    start: Rect;
};

const MIN = 8;

export const handleClasses: Record<CropHandle, string> = {
    nw: '-top-1.5 -left-1.5 cursor-nwse-resize',
    ne: '-top-1.5 -right-1.5 cursor-nesw-resize',
    sw: '-bottom-1.5 -left-1.5 cursor-nesw-resize',
    se: '-right-1.5 -bottom-1.5 cursor-nwse-resize',
    n: '-top-1.5 left-1/2 -translate-x-1/2 cursor-ns-resize',
    s: '-bottom-1.5 left-1/2 -translate-x-1/2 cursor-ns-resize',
    e: 'top-1/2 -right-1.5 -translate-y-1/2 cursor-ew-resize',
    w: 'top-1/2 -left-1.5 -translate-y-1/2 cursor-ew-resize',
};

/** A fixed ratio can only be resized from the corners. */
export function handlesFor(aspect: number | null): CropHandle[] {
    return aspect
        ? ['nw', 'ne', 'sw', 'se']
        : ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'];
}

function clamp(value: number, min: number, max: number): number {
    return Math.min(Math.max(value, min), max);
}

/** The pointer position in pixels of the original image. */
export function pointOnImage(
    image: HTMLImageElement,
    pointer: { clientX: number; clientY: number },
): Point {
    const bounds = image.getBoundingClientRect();
    const scale = bounds.width / image.naturalWidth;

    return {
        x: clamp(
            (pointer.clientX - bounds.left) / scale,
            0,
            image.naturalWidth,
        ),
        y: clamp(
            (pointer.clientY - bounds.top) / scale,
            0,
            image.naturalHeight,
        ),
    };
}

/** Largest selection with this ratio within 80% of the image, centered unless a center is given. */
export function initialSelection(
    { width, height }: Size,
    aspect: number | null,
    center: Point = { x: width / 2, y: height / 2 },
): Rect {
    let w = width * 0.8;
    let h = height * 0.8;

    if (aspect) {
        if (w / h > aspect) {
            w = h * aspect;
        } else {
            h = w / aspect;
        }
    }

    return {
        x: clamp(center.x - w / 2, 0, width - w),
        y: clamp(center.y - h / 2, 0, height - h),
        w,
        h,
    };
}

/** The selection after dragging the pointer to a point. */
export function dragSelection(
    { mode, from, start }: Drag,
    to: Point,
    size: Size,
    aspect: number | null,
): Rect {
    const { width, height } = size;
    const right = start.x + start.w;
    const bottom = start.y + start.h;

    switch (mode) {
        case 'move':
            return {
                ...start,
                x: clamp(start.x + to.x - from.x, 0, width - start.w),
                y: clamp(start.y + to.y - from.y, 0, height - start.h),
            };
        case 'new':
            return fromAnchor(from, to, size, aspect);
        case 'e':
            return { ...start, w: clamp(to.x - start.x, MIN, width - start.x) };
        case 's':
            return {
                ...start,
                h: clamp(to.y - start.y, MIN, height - start.y),
            };
        case 'w': {
            const x = clamp(to.x, 0, right - MIN);

            return { ...start, x, w: right - x };
        }
        case 'n': {
            const y = clamp(to.y, 0, bottom - MIN);

            return { ...start, y, h: bottom - y };
        }
        default:
            // The opposite corner stays in place.
            return fromAnchor(
                {
                    x: mode.includes('w') ? right : start.x,
                    y: mode.includes('n') ? bottom : start.y,
                },
                to,
                size,
                aspect,
            );
    }
}

/** Selection between a fixed corner and the pointer. */
function fromAnchor(
    anchor: Point,
    to: Point,
    { width, height }: Size,
    aspect: number | null,
): Rect {
    const toRight = to.x >= anchor.x;
    const toBottom = to.y >= anchor.y;
    const maxW = toRight ? width - anchor.x : anchor.x;
    const maxH = toBottom ? height - anchor.y : anchor.y;

    let w = Math.abs(to.x - anchor.x);
    let h = Math.abs(to.y - anchor.y);

    if (aspect) {
        w = Math.min(Math.max(w, h * aspect), maxW, maxH * aspect);
        h = w / aspect;
    } else {
        w = Math.min(w, maxW);
        h = Math.min(h, maxH);
    }

    w = Math.max(w, Math.min(MIN, maxW));
    h = Math.max(h, Math.min(MIN, maxH));

    return {
        x: toRight ? anchor.x : anchor.x - w,
        y: toBottom ? anchor.y : anchor.y - h,
        w,
        h,
    };
}

/** Render the selection to a new image file. */
export function cropImage(
    image: HTMLImageElement,
    { x, y, w, h }: Rect,
    type: string,
    quality = 0.92,
): Promise<Blob> {
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(w));
    canvas.height = Math.max(1, Math.round(h));
    canvas
        .getContext('2d')!
        .drawImage(image, x, y, w, h, 0, 0, canvas.width, canvas.height);

    return new Promise((resolve, reject) =>
        canvas.toBlob(
            (blob) =>
                blob ? resolve(blob) : reject(new Error(t('media.cropFailed'))),
            type,
            quality,
        ),
    );
}
