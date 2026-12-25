import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import CollectionSettingsLayout from '@/components/dynamic-content/collection-settings-layout';
import ConfirmDialog from '@/components/dynamic-content/confirm-dialog';
import { t } from '@/components/dynamic-content/i18n';
import type { DynamicCollection } from '@/components/dynamic-content/types';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    destroy,
    edit,
    index,
    update,
} from '@/routes/dynamic-content/collections';
import { index as fieldsIndex } from '@/routes/dynamic-content/fields';

type Props = {
    collection: DynamicCollection;
    entriesCount: number;
};

export default function CollectionSettings({
    collection,
    entriesCount,
}: Props) {
    const form = useForm({ name: collection.name, handle: collection.handle });
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);

    function save(event: FormEvent): void {
        event.preventDefault();
        form.submit(update(collection.id), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    }

    function deleteCollection(): void {
        router.visit(destroy(collection.id), {
            onStart: () => setDeleting(true),
            onFinish: () => setDeleting(false),
        });
    }

    return (
        <>
            <Head
                title={t('collections.settingsOf', { name: collection.name })}
            />

            <CollectionSettingsLayout collection={collection}>
                <div className="max-w-xl space-y-12">
                    <section className="space-y-6">
                        <Heading
                            variant="small"
                            title={t('collections.general')}
                            description={t('collections.generalDescription')}
                        />
                        <form className="space-y-6" onSubmit={save}>
                            <div className="grid gap-2">
                                <Label htmlFor="settings-name">
                                    {t('common.name')}
                                </Label>
                                <Input
                                    id="settings-name"
                                    value={form.data.name}
                                    required
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                />
                                <InputError message={form.errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="settings-handle">
                                    {t('common.handle')}
                                </Label>
                                <Input
                                    id="settings-handle"
                                    value={form.data.handle}
                                    className="font-mono"
                                    required
                                    onChange={(event) =>
                                        form.setData(
                                            'handle',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={form.errors.handle} />
                            </div>
                            <Button
                                type="submit"
                                disabled={form.processing || !form.isDirty}
                            >
                                {t('common.save')}
                            </Button>
                        </form>
                    </section>

                    <section className="space-y-6">
                        <Heading
                            variant="small"
                            title={t('collections.delete')}
                            description={t('collections.deleteDescription')}
                        />
                        <div className="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
                            <div className="space-y-0.5 text-red-600 dark:text-red-100">
                                <p className="font-medium">
                                    {t('collections.warning')}
                                </p>
                                <p className="text-sm">
                                    {t('collections.deleteWarning', {
                                        count: entriesCount,
                                    })}
                                </p>
                            </div>
                            <Button
                                variant="destructive"
                                onClick={() => setConfirmOpen(true)}
                            >
                                {t('collections.delete')}
                            </Button>
                        </div>
                    </section>
                </div>
            </CollectionSettingsLayout>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title={t('collections.deleteTitle', { name: collection.name })}
                description={t('collections.deleteConfirm')}
                processing={deleting}
                onConfirm={deleteCollection}
            />
        </>
    );
}

CollectionSettings.layout = ({ collection }: Props) => ({
    breadcrumbs: [
        { title: t('common.collections'), href: index() },
        { title: collection.name, href: fieldsIndex(collection.id) },
        { title: t('collections.general'), href: edit(collection.id) },
    ],
});
