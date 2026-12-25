import { useEffect, useEffectEvent, useState } from 'react';
import { useCache } from '../cache';
import Combobox from '../combobox';
import type { ComboboxOption } from '../combobox';
import { t } from '../i18n';
import type { MessageKey } from '../i18n';
import { browseLinks, linkCache, linkKey } from '../links';
import type { LinkItem } from '../types';
import { useDebouncedChange } from '../use-debounced-change';
import type { FieldInputProps } from './types';

const placeholders: Record<string, { one: MessageKey; many: MessageKey }> = {
    collections: {
        one: 'inputs.selectCollection',
        many: 'inputs.selectCollections',
    },
    entries: { one: 'inputs.selectEntry', many: 'inputs.selectEntries' },
    users: { one: 'inputs.selectUser', many: 'inputs.selectUsers' },
};

type Result = { links: LinkItem[]; more: boolean; failed: boolean };

const nothing: Result = { links: [], more: false, failed: false };

/** Entries of the same collection together, under its name. */
function toOptions(links: LinkItem[]): ComboboxOption[] {
    const groups = new Map<string, ComboboxOption[]>();

    for (const link of links) {
        const key = link.collection === null ? '' : link.value.split(':', 1)[0];
        const group = groups.get(key) ?? [];
        group.push({
            value: link.value,
            label: link.label,
            heading: link.collection,
        });
        groups.set(key, group);
    }

    return [...groups.values()].flat();
}

/** Value: a collection or user id, or "collection_id:entry_id", or a list of them. */
export default function LinkInput({
    field,
    value,
    onChange,
    id,
    invalid,
}: FieldInputProps) {
    const cache = useCache(linkCache);
    const [search, setSearch] = useState('');
    /** What to load, null while the list is closed. */
    const [term, setTerm] = useState<string | null>(null);
    const [result, setResult] = useState<Result>(nothing);
    const [loading, setLoading] = useState(false);

    const selected = (Array.isArray(value) ? value : [value])
        .filter((v) => v !== null && v !== undefined && v !== '')
        .map(String);

    const placeholder = placeholders[field.type] ?? {
        one: 'inputs.selectOption',
        many: 'inputs.selectOptions',
    };

    function find(next: string | null): void {
        if (next !== term) {
            setTerm(next);
            setLoading(next !== null);
        }
    }

    useDebouncedChange(
        search,
        (next) => {
            if (term !== null) {
                find(next.trim());
            }
        },
        250,
    );

    const browse = useEffectEvent((text: string) => {
        // Collections an entries field is limited to (empty = all).
        const allowed = field.settings?.collections;

        return browseLinks(
            field.type,
            text,
            Array.isArray(allowed) ? allowed : [],
        );
    });

    // The server searches.
    useEffect(() => {
        if (term === null) {
            return;
        }

        let latest = true;
        const show = (next: Result) => {
            if (latest) {
                setResult(next);
                setLoading(false);
            }
        };

        browse(term).then(
            (found) => show({ ...found, failed: false }),
            () => show({ ...nothing, failed: true }),
        );

        return () => {
            latest = false;
        };
    }, [term]);

    return (
        <Combobox
            id={id}
            name={field.name}
            placeholder={t(field.multiple ? placeholder.many : placeholder.one)}
            multiple={field.multiple}
            invalid={invalid}
            options={toOptions(result.links)}
            selected={selected}
            // Fall back to the raw value when the linked item no longer exists.
            labels={selected.map(
                (v) => cache.get(linkKey(field.type, v))?.label ?? v,
            )}
            onChange={(next) =>
                onChange(field.multiple ? next : (next[0] ?? null))
            }
            search={search}
            onSearch={setSearch}
            onOpenChange={(open) => find(open ? '' : null)}
            empty={
                loading
                    ? t('common.loading')
                    : result.failed
                      ? t('inputs.linksFailed')
                      : t('inputs.linksEmpty')
            }
            footer={
                result.more && (
                    <p className="px-2 py-1.5 text-xs text-muted-foreground">
                        {t('inputs.linksMore')}
                    </p>
                )
            }
        />
    );
}
