import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { t } from './i18n';
import ImageCropper from './image-cropper';
import type { ImageCropperHandle } from './image-cropper';
import { mimeForExtension } from './media';
import type { MediaItem } from './types';
import InputError from '@/components/input-error';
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

const ratios: { label: string; value: number | null }[] = [
    { label: t('media.cropFree'), value: null },
    { label: '1:1', value: 1 },
    { label: '4:3', value: 4 / 3 },
    { label: '3:2', value: 3 / 2 },
    { label: '16:9', value: 16 / 9 },
    { label: '3:4', value: 3 / 4 },
    { label: '9:16', value: 9 / 16 },
];

function CropForm({
    media,
    onClose,
}: {
    media: MediaItem;
    onClose: () => void;
}) {
    const cropper = useRef<ImageCropperHandle>(null);
    const [aspect, setAspect] = useState<number | null>(null);
    const [processing, setProcessing] = useState(false);
    const [error, setError] = useState<string | null>(null);

    function save(copy: boolean): void {
        if (!cropper.current) {
            return;
        }

        setProcessing(true);
        setError(null);

        cropper.current
            .crop(mimeForExtension(media.extension))
            .then((blob) => {
                const file = new File([blob], media.name, { type: blob.type });

                router.post(
                    cropRoute(media.id).url,
                    { file, copy },
                    {
                        forceFormData: true,
                        preserveScroll: true,
                        onSuccess: onClose,
                        onError: (errors) =>
                            setError(
                                Object.values(errors)[0] ??
                                    t('media.cropSaveFailed'),
                            ),
                        onFinish: () => setProcessing(false),
                    },
                );
            })
            .catch((e: unknown) => {
                setError(e instanceof Error ? e.message : String(e));
                setProcessing(false);
            });
    }

    return (
        <>
            <DialogHeader>
                <DialogTitle>{t('media.cropImage')}</DialogTitle>
                <DialogDescription>
                    {t('media.cropDescription', { name: media.name })}
                </DialogDescription>
            </DialogHeader>

            <div className="flex flex-wrap gap-1.5">
                {ratios.map((ratio) => (
                    <Button
                        key={ratio.label}
                        type="button"
                        size="sm"
                        variant={aspect === ratio.value ? 'default' : 'outline'}
                        onClick={() => setAspect(ratio.value)}
                    >
                        {ratio.label}
                    </Button>
                ))}
            </div>

            <div className="rounded-md bg-muted/50 p-2">
                <ImageCropper
                    key={media.url}
                    ref={cropper}
                    src={media.url}
                    aspect={aspect}
                />
            </div>

            <InputError message={error ?? undefined} />

            <DialogFooter className="gap-2">
                <Button
                    type="button"
                    variant="secondary"
                    disabled={processing}
                    onClick={onClose}
                >
                    {t('common.cancel')}
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={processing}
                    onClick={() => save(true)}
                >
                    {t('media.saveCopy')}
                </Button>
                <Button
                    type="button"
                    disabled={processing}
                    onClick={() => save(false)}
                >
                    {t('common.save')}
                </Button>
            </DialogFooter>
        </>
    );
}

export default function MediaCropDialog({
    media,
    open,
    onOpenChange,
}: {
    media: MediaItem | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[95vh] overflow-y-auto sm:max-w-4xl">
                {media && (
                    <CropForm
                        media={media}
                        onClose={() => onOpenChange(false)}
                    />
                )}
            </DialogContent>
        </Dialog>
    );
}
