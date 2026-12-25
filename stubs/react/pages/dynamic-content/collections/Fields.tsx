import { Head, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import CollectionSettingsLayout from '@/components/dynamic-content/collection-settings-layout';
import ConfirmDialog from '@/components/dynamic-content/confirm-dialog';
import FieldDialog from '@/components/dynamic-content/field-dialog';
import { t } from '@/components/dynamic-content/i18n';
import type {
    CollectionField,
    DynamicCollection,
    FieldTypeMeta,
    ValidationRuleMeta,
} from '@/components/dynamic-content/types';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/dynamic-content/collections';
import {
    destroy as destroyField,
    index as fieldsIndex,
} from '@/routes/dynamic-content/fields';

type Props = {
    collection: DynamicCollection;
    fields: CollectionField[];
    fieldTypes: FieldTypeMeta[];
    validationRules: ValidationRuleMeta[];
};

/** The type with the chosen options of its select settings, e.g. "String · Email". */
function typeLabel(
    field: CollectionField,
    type: FieldTypeMeta | undefined,
): string {
    const details = (type?.settings ?? [])
        .filter((setting) => ['select', 'multiselect'].includes(setting.type))
        .map((setting) => {
            const value = field.settings?.[setting.key];
            const chosen = Array.isArray(value) ? value : [String(value)];

            return setting.options
                .filter((o) => chosen.includes(o.value))
                .map((o) => o.label)
                .join(', ');
        })
        .filter(Boolean);

    return [type?.label ?? field.type, ...details].join(' · ');
}

export default function CollectionFields({
    collection,
    fields,
    fieldTypes,
    validationRules,
}: Props) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<CollectionField | null>(null);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [toDelete, setToDelete] = useState<CollectionField | null>(null);
    const [deleting, setDeleting] = useState(false);

    function openDialog(field: CollectionField | null): void {
        setEditing(field);
        setDialogOpen(true);
    }

    function deleteField(): void {
        if (!toDelete) {
            return;
        }

        router.visit(
            destroyField({ collection: collection.id, field: toDelete.id }),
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
            <Head title={t('fields.titleOf', { name: collection.name })} />

            <CollectionSettingsLayout collection={collection}>
                <section className="space-y-4">
                    <div className="flex items-start justify-between gap-4">
                        <Heading
                            variant="small"
                            title={t('common.fields')}
                            description={t('fields.description')}
                        />
                        <Button size="sm" onClick={() => openDialog(null)}>
                            <Plus /> {t('fields.add')}
                        </Button>
                    </div>

                    {fields.length === 0 ? (
                        <div className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                            {t('fields.empty')}
                        </div>
                    ) : (
                        <div className="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                            <table className="w-full text-sm">
                                <thead className="bg-muted/50 text-left">
                                    <tr>
                                        <th className="px-4 py-2 font-medium">
                                            #
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            {t('common.name')}
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            {t('common.handle')}
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            {t('common.type')}
                                        </th>
                                        <th className="px-4 py-2 font-medium">
                                            {t('fields.validation')}
                                        </th>
                                        <th className="px-4 py-2"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {fields.map((field) => (
                                        <tr key={field.id} className="border-t">
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {field.id}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="font-medium">
                                                    {field.name}
                                                </div>
                                                {field.instructions && (
                                                    <div className="line-clamp-1 text-xs text-muted-foreground">
                                                        {field.instructions}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs">
                                                {field.handle}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap items-center gap-1">
                                                    <Badge variant="secondary">
                                                        {typeLabel(
                                                            field,
                                                            fieldTypes.find(
                                                                (ft) =>
                                                                    ft.key ===
                                                                    field.type,
                                                            ),
                                                        )}
                                                    </Badge>
                                                    {field.multiple && (
                                                        <Badge variant="outline">
                                                            {t(
                                                                'fields.multiple',
                                                            )}
                                                        </Badge>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 font-mono text-xs">
                                                {(field.validation ?? []).join(
                                                    ' | ',
                                                ) || '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-8"
                                                        aria-label={t(
                                                            'fields.edit',
                                                        )}
                                                        onClick={() =>
                                                            openDialog(field)
                                                        }
                                                    >
                                                        <Pencil />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-8"
                                                        aria-label={t(
                                                            'fields.delete',
                                                        )}
                                                        onClick={() => {
                                                            setToDelete(field);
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
                </section>
            </CollectionSettingsLayout>

            <FieldDialog
                open={dialogOpen}
                onOpenChange={setDialogOpen}
                collectionId={collection.id}
                field={editing}
                fieldTypes={fieldTypes}
                validationRules={validationRules}
            />

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title={t('fields.deleteTitle', { name: toDelete?.name })}
                description={t('fields.deleteConfirm')}
                processing={deleting}
                onConfirm={deleteField}
            />
        </>
    );
}

CollectionFields.layout = ({ collection }: Props) => ({
    breadcrumbs: [
        { title: t('common.collections'), href: index() },
        { title: collection.name, href: fieldsIndex(collection.id) },
        { title: t('common.fields'), href: fieldsIndex(collection.id) },
    ],
});
