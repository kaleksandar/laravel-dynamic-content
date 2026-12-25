import { Head, Link, useForm } from '@inertiajs/react';
import { Database, List, Plus, Settings2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toHandle } from '@/components/dynamic-content/handle';
import { t } from '@/components/dynamic-content/i18n';
import { useContent } from '@/components/dynamic-content/use-content';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index, store } from '@/routes/dynamic-content/collections';
import { index as entriesIndex } from '@/routes/dynamic-content/entries';
import { index as fieldsIndex } from '@/routes/dynamic-content/fields';

type CollectionRow = {
    id: number;
    name: string;
    handle: string;
    fields_count: number;
    entries_count: number;
};

function NewCollectionForm({ onClose }: { onClose: () => void }) {
    const form = useForm({ name: '', handle: '' });
    const [handleTouched, setHandleTouched] = useState(false);

    function submit(event: FormEvent): void {
        event.preventDefault();
        form.submit(store(), { onSuccess: onClose });
    }

    return (
        <form className="space-y-5" onSubmit={submit}>
            <DialogHeader>
                <DialogTitle>{t('collections.new')}</DialogTitle>
                <DialogDescription>
                    {t('collections.newDescription')}
                </DialogDescription>
            </DialogHeader>

            <div className="grid gap-2">
                <Label htmlFor="collection-name">{t('common.name')}</Label>
                <Input
                    id="collection-name"
                    value={form.data.name}
                    placeholder={t('collections.namePlaceholder')}
                    required
                    onChange={({ target: { value: name } }) =>
                        form.setData((data) => ({
                            name,
                            handle: handleTouched
                                ? data.handle
                                : toHandle(name),
                        }))
                    }
                />
                <InputError message={form.errors.name} />
            </div>

            <div className="grid gap-2">
                <Label htmlFor="collection-handle">{t('common.handle')}</Label>
                <Input
                    id="collection-handle"
                    value={form.data.handle}
                    className="font-mono"
                    placeholder={t('collections.handlePlaceholder')}
                    required
                    onChange={(event) => {
                        setHandleTouched(true);
                        form.setData('handle', event.target.value);
                    }}
                />
                <InputError message={form.errors.handle} />
            </div>

            <DialogFooter className="gap-2">
                <Button type="button" variant="secondary" onClick={onClose}>
                    {t('common.cancel')}
                </Button>
                <Button type="submit" disabled={form.processing}>
                    {t('collections.create')}
                </Button>
            </DialogFooter>
        </form>
    );
}

export default function CollectionsIndex({
    collections,
}: {
    collections: CollectionRow[];
}) {
    const { canManageEntries } = useContent();
    const [open, setOpen] = useState(false);

    return (
        <>
            <Head title={t('common.collections')} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={t('common.collections')}
                        description={t('collections.description')}
                    />

                    <Dialog open={open} onOpenChange={setOpen}>
                        <DialogTrigger asChild>
                            <Button>
                                <Plus /> {t('collections.new')}
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <NewCollectionForm onClose={() => setOpen(false)} />
                        </DialogContent>
                    </Dialog>
                </div>

                {collections.length === 0 ? (
                    <div className="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed p-12 text-center">
                        <Database className="size-8 text-muted-foreground" />
                        <p className="font-medium">{t('collections.empty')}</p>
                        <p className="text-sm text-muted-foreground">
                            {t('collections.emptyDescription')}
                        </p>
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        <table className="w-full text-sm">
                            <thead className="bg-muted/50 text-left">
                                <tr>
                                    <th className="px-4 py-2 font-medium">
                                        {t('common.name')}
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        {t('common.handle')}
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        {t('common.fields')}
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        {t('common.entries')}
                                    </th>
                                    <th className="px-4 py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                {collections.map((collection) => (
                                    <tr
                                        key={collection.id}
                                        className="border-t"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            <Link
                                                href={
                                                    canManageEntries
                                                        ? entriesIndex(
                                                              collection.id,
                                                          )
                                                        : fieldsIndex(
                                                              collection.id,
                                                          )
                                                }
                                                className="hover:underline"
                                            >
                                                {collection.name}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs">
                                            {collection.handle}
                                        </td>
                                        <td className="px-4 py-3">
                                            {collection.fields_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            {collection.entries_count}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={fieldsIndex(
                                                            collection.id,
                                                        )}
                                                    >
                                                        <Settings2 />{' '}
                                                        {t('common.settings')}
                                                    </Link>
                                                </Button>
                                                {canManageEntries && (
                                                    <Button size="sm" asChild>
                                                        <Link
                                                            href={entriesIndex(
                                                                collection.id,
                                                            )}
                                                        >
                                                            <List />{' '}
                                                            {t(
                                                                'common.entries',
                                                            )}
                                                        </Link>
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}

CollectionsIndex.layout = {
    breadcrumbs: [{ title: t('common.collections'), href: index() }],
};
