import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useEffectEvent, useLayoutEffect } from 'react';
import type { FormEvent } from 'react';
import EntryFieldInput from '@/components/dynamic-content/entry-field-input';
import { t } from '@/components/dynamic-content/i18n';
import { rememberLinks } from '@/components/dynamic-content/links';
import { rememberMedia } from '@/components/dynamic-content/media';
import type {
    CollectionField,
    DynamicCollection,
    EntryValue,
    LinkItem,
    MediaItem,
} from '@/components/dynamic-content/types';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/dynamic-content/collections';
import {
    create,
    edit,
    index as entriesIndex,
    store,
    update,
} from '@/routes/dynamic-content/entries';

type Props = {
    collection: DynamicCollection;
    fields: CollectionField[];
    entry: { id: number; created_at: string; updated_at: string } | null;
    values: Record<string, EntryValue>;
    media: Record<string, MediaItem>;
    links: Record<string, LinkItem>;
};

function titleFor(entry: Props['entry']): string {
    return entry
        ? t('entries.editNumbered', { id: entry.id })
        : t('entries.new');
}

export default function EntryForm({
    collection,
    fields,
    entry,
    values,
    media,
    links,
}: Props) {
    const title = titleFor(entry);
    const form = useForm<Record<string, EntryValue>>(values);

    // Media and links used by this entry, so inputs can show them without a request.
    // Before the effects of the inputs, which load what is missing.
    useLayoutEffect(() => rememberMedia(media), [media]);
    useLayoutEffect(() => rememberLinks(links), [links]);

    // Show what was saved. After "create", the same page component is used to edit.
    const showValues = useEffectEvent(() => {
        form.setDefaults(values);
        form.setData(values);
    });

    useEffect(() => showValues(), [values]);

    function submit(event: FormEvent): void {
        event.preventDefault();
        form.submit(
            entry
                ? update({ collection: collection.id, entry: entry.id })
                : store(collection.id),
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title={`${title} · ${collection.name}`} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Heading
                    title={title}
                    description={
                        entry
                            ? t('entries.updatedAt', {
                                  date: new Date(
                                      entry.updated_at,
                                  ).toLocaleString(),
                              })
                            : t('entries.newDescription', {
                                  name: collection.name,
                              })
                    }
                />

                <form className="max-w-2xl space-y-6" onSubmit={submit}>
                    {fields.map((field) => (
                        <EntryFieldInput
                            key={field.id}
                            field={field}
                            value={form.data[field.handle]}
                            errors={form.errors}
                            onChange={(value) =>
                                form.setData((data) => ({
                                    ...data,
                                    [field.handle]: value,
                                }))
                            }
                        />
                    ))}

                    <div className="flex items-center gap-2">
                        <Button type="submit" disabled={form.processing}>
                            {entry ? t('entries.save') : t('entries.create')}
                        </Button>
                        <Button variant="ghost" asChild>
                            <Link href={entriesIndex(collection.id)}>
                                {t('common.cancel')}
                            </Link>
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

EntryForm.layout = ({
    collection,
    entry,
    dynamicContent,
}: Props & { dynamicContent: { can: { collections: boolean } } | null }) => ({
    breadcrumbs: [
        ...(dynamicContent?.can.collections
            ? [{ title: t('common.collections'), href: index() }]
            : []),
        { title: collection.name, href: entriesIndex(collection.id) },
        {
            title: titleFor(entry),
            href: entry
                ? edit({ collection: collection.id, entry: entry.id })
                : create(collection.id),
        },
    ],
});
