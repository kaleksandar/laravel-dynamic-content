import { Head, Link, router } from '@inertiajs/react';
import {
    Columns3,
    Pencil,
    Plus,
    Search,
    Settings2,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/dynamic-content/confirm-dialog';
import { t } from '@/components/dynamic-content/i18n';
import { linkKey } from '@/components/dynamic-content/links';
import PaginationLinks from '@/components/dynamic-content/pagination-links';
import SortableHeader from '@/components/dynamic-content/sortable-header';
import { Trans } from '@/components/dynamic-content/trans';
import type {
    CollectionField,
    DynamicCollection,
    Entry,
    EntryFilters,
    LinkItem,
    MediaItem,
    Paginated,
} from '@/components/dynamic-content/types';
import { useContent } from '@/components/dynamic-content/use-content';
import { useDebouncedChange } from '@/components/dynamic-content/use-debounced-change';
import { useVisibleColumns } from '@/components/dynamic-content/use-visible-columns';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index } from '@/routes/dynamic-content/collections';
import {
    create,
    destroy,
    edit,
    index as entriesIndex,
} from '@/routes/dynamic-content/entries';
import { index as fieldsIndex } from '@/routes/dynamic-content/fields';

type Props = {
    collection: DynamicCollection;
    fields: CollectionField[];
    entries: Paginated<Entry>;
    filters: EntryFilters;
    media: Record<string, MediaItem>;
    links: Record<string, LinkItem>;
};

const ALL_FIELDS = '__all__';

/** The files of a media field: up to four, and how many more there are. */
function MediaCell({ items }: { items: MediaItem[] }) {
    if (items.length === 0) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <div className="flex items-center gap-1.5">
            {items.slice(0, 4).map((item) =>
                item.is_image ? (
                    <img
                        key={item.id}
                        src={item.url}
                        alt={item.alt ?? ''}
                        title={item.name}
                        loading="lazy"
                        className="size-8 shrink-0 rounded border object-cover"
                    />
                ) : (
                    <span
                        key={item.id}
                        className="truncate text-sm"
                        title={item.path}
                    >
                        {item.name}
                    </span>
                ),
            )}
            {items.length > 4 && (
                <span className="text-xs text-muted-foreground">
                    +{items.length - 4}
                </span>
            )}
        </div>
    );
}

export default function EntriesIndex({
    collection,
    fields,
    entries,
    filters,
    media,
    links,
}: Props) {
    const { canManageCollections } = useContent();

    /* ---------------- Columns (saved per collection in the browser) ---------------- */

    const { visibleFields, setVisible, reset } = useVisibleColumns(
        collection.id,
        fields,
    );

    /* ---------------- Search & sort (kept in the URL) ---------------- */

    const [search, setSearch] = useState(filters.search);

    function load(changes: Partial<EntryFilters>): void {
        const next = { ...filters, ...changes };
        const query: Record<string, string> = {};

        if (next.search) {
            query.search = next.search;
        }

        if (next.field) {
            query.field = next.field;
        }

        if (next.sort !== 'id' || next.direction !== 'asc') {
            query.sort = next.sort;
            query.direction = next.direction;
        }

        router.get(entriesIndex(collection.id).url, query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['entries', 'filters', 'media', 'links'],
        });
    }

    useDebouncedChange(search, (value) => load({ search: value.trim() }));

    /* ---------------- Display ---------------- */

    /** Media items referenced by a media field of an entry. */
    function mediaFor(entry: Entry, field: CollectionField): MediaItem[] {
        const value = entry[field.handle];
        const ids = Array.isArray(value) ? value : value == null ? [] : [value];

        return ids
            .map((id) => media[String(id)])
            .filter((item): item is MediaItem => item !== undefined);
    }

    function display(entry: Entry, field: CollectionField): string {
        const value = entry[field.handle];
        const isLink = ['collections', 'entries', 'users'].includes(field.type);
        const labelFor = (v: unknown): string =>
            (isLink
                ? links[linkKey(field.type, v)]?.label
                : field.options?.find((o) => o.value === v)?.label) ??
            String(v);

        if (Array.isArray(value)) {
            return value.length ? value.map(labelFor).join(', ') : '—';
        }

        if (value === null || value === undefined || value === '') {
            return '—';
        }

        if (typeof value === 'boolean') {
            return value ? t('common.yes') : t('common.no');
        }

        return labelFor(value);
    }

    /* ---------------- Delete ---------------- */

    const [toDelete, setToDelete] = useState<Entry | null>(null);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);

    function deleteEntry(): void {
        if (!toDelete) {
            return;
        }

        router.visit(
            destroy({ collection: collection.id, entry: toDelete.id }),
            {
                preserveScroll: true,
                onStart: () => setDeleting(true),
                onFinish: () => {
                    setDeleting(false);
                    setConfirmOpen(false);
                },
            },
        );
    }

    return (
        <>
            <Head title={t('entries.titleOf', { name: collection.name })} />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={collection.name}
                        description={t(
                            filters.search ? 'entries.found' : 'entries.count',
                            { count: entries.total },
                        )}
                    />
                    <div className="flex gap-2">
                        {canManageCollections && (
                            <Button variant="outline" asChild>
                                <Link href={fieldsIndex(collection.id)}>
                                    <Settings2 /> {t('common.settings')}
                                </Link>
                            </Button>
                        )}
                        {fields.length > 0 && (
                            <Button asChild>
                                <Link href={create(collection.id)}>
                                    <Plus /> {t('entries.new')}
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                {fields.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        {canManageCollections ? (
                            <Trans
                                message="entries.addFieldsFirst"
                                values={{
                                    fields: (
                                        <Link
                                            href={fieldsIndex(collection.id)}
                                            className="underline"
                                        >
                                            {t('entries.addFieldsLink')}
                                        </Link>
                                    ),
                                }}
                            />
                        ) : (
                            t('entries.askForFields')
                        )}
                    </div>
                ) : (
                    <>
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="relative w-full max-w-sm">
                                <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    type="search"
                                    value={search}
                                    placeholder={t('entries.searchPlaceholder')}
                                    aria-label={t('entries.search')}
                                    className="pl-8"
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                />
                            </div>

                            <Select
                                value={filters.field ?? ALL_FIELDS}
                                onValueChange={(value) =>
                                    load({
                                        field:
                                            value === ALL_FIELDS ? null : value,
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-44"
                                    aria-label={t('entries.searchIn')}
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL_FIELDS}>
                                        {t('entries.allFields')}
                                    </SelectItem>
                                    {fields.map((field) => (
                                        <SelectItem
                                            key={field.id}
                                            value={field.handle}
                                        >
                                            {field.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="outline"
                                        className="ml-auto"
                                    >
                                        <Columns3 /> {t('entries.columns')}
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    className="w-56"
                                >
                                    <DropdownMenuLabel>
                                        {t('entries.showFields')}
                                    </DropdownMenuLabel>
                                    <DropdownMenuSeparator />
                                    {fields.map((field) => (
                                        <DropdownMenuCheckboxItem
                                            key={field.id}
                                            checked={visibleFields.includes(
                                                field,
                                            )}
                                            onCheckedChange={(checked) =>
                                                setVisible(field, checked)
                                            }
                                            onSelect={(event) =>
                                                event.preventDefault()
                                            }
                                        >
                                            {field.name}
                                        </DropdownMenuCheckboxItem>
                                    ))}
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem onSelect={reset}>
                                        {t('entries.resetColumns')}
                                    </DropdownMenuItem>
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>

                        {entries.data.length === 0 ? (
                            <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                                {filters.search
                                    ? t('entries.noResults')
                                    : t('entries.empty')}
                            </div>
                        ) : (
                            <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                                <table className="w-full text-sm">
                                    <thead className="bg-muted/50 text-left">
                                        <tr>
                                            <SortableHeader
                                                column="id"
                                                filters={filters}
                                                onSort={load}
                                            >
                                                #
                                            </SortableHeader>
                                            {visibleFields.map((field) => (
                                                <SortableHeader
                                                    key={field.id}
                                                    column={field.handle}
                                                    filters={filters}
                                                    onSort={load}
                                                >
                                                    {field.name}
                                                </SortableHeader>
                                            ))}
                                            <SortableHeader
                                                column="updated_at"
                                                filters={filters}
                                                onSort={load}
                                            >
                                                {t('entries.updated')}
                                            </SortableHeader>
                                            <th className="px-4 py-2"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {entries.data.map((entry) => (
                                            <tr
                                                key={entry.id}
                                                className="border-t"
                                            >
                                                <td className="px-4 py-3 text-muted-foreground">
                                                    {entry.id}
                                                </td>
                                                {visibleFields.map((field) => (
                                                    <td
                                                        key={field.id}
                                                        className="max-w-64 truncate px-4 py-3"
                                                    >
                                                        {field.type ===
                                                        'media' ? (
                                                            <MediaCell
                                                                items={mediaFor(
                                                                    entry,
                                                                    field,
                                                                )}
                                                            />
                                                        ) : (
                                                            display(
                                                                entry,
                                                                field,
                                                            )
                                                        )}
                                                    </td>
                                                ))}
                                                <td className="px-4 py-3 whitespace-nowrap text-muted-foreground">
                                                    {entry.updated_at
                                                        ? new Date(
                                                              entry.updated_at,
                                                          ).toLocaleString()
                                                        : '—'}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="size-8"
                                                            asChild
                                                        >
                                                            <Link
                                                                href={edit({
                                                                    collection:
                                                                        collection.id,
                                                                    entry: entry.id,
                                                                })}
                                                                aria-label={t(
                                                                    'entries.edit',
                                                                )}
                                                            >
                                                                <Pencil />
                                                            </Link>
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            className="size-8"
                                                            aria-label={t(
                                                                'entries.delete',
                                                            )}
                                                            onClick={() => {
                                                                setToDelete(
                                                                    entry,
                                                                );
                                                                setConfirmOpen(
                                                                    true,
                                                                );
                                                            }}
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {entries.last_page > 1 && (
                            <PaginationLinks links={entries.links} />
                        )}
                    </>
                )}
            </div>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title={t('entries.deleteTitle', { id: toDelete?.id })}
                description={t('entries.deleteConfirm')}
                processing={deleting}
                onConfirm={deleteEntry}
            />
        </>
    );
}

EntriesIndex.layout = ({
    collection,
    dynamicContent,
}: Props & { dynamicContent: { can: { collections: boolean } } | null }) => ({
    breadcrumbs: [
        ...(dynamicContent?.can.collections
            ? [{ title: t('common.collections'), href: index() }]
            : []),
        { title: collection.name, href: entriesIndex(collection.id) },
    ],
});
