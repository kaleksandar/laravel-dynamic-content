import { useState } from 'react';
import Combobox from '../combobox';
import { t } from '../i18n';
import type { CollectionField } from '../types';
import type { FieldInputProps } from './types';

export default function SelectInput({
    field,
    value,
    onChange,
    id,
    invalid,
}: Omit<FieldInputProps, 'field'> & {
    field: Pick<CollectionField, 'name' | 'multiple' | 'options'>;
}) {
    const [search, setSearch] = useState('');

    const options = field.options ?? [];
    const selected = Array.isArray(value)
        ? value
        : value
          ? [String(value)]
          : [];
    const term = search.trim().toLowerCase();

    return (
        <Combobox
            id={id}
            name={field.name}
            placeholder={
                field.multiple
                    ? t('inputs.selectOptions')
                    : t('inputs.selectOption')
            }
            multiple={field.multiple}
            invalid={invalid}
            options={options.filter((o) =>
                o.label.toLowerCase().includes(term),
            )}
            selected={selected}
            // Fall back to the raw value when its option no longer exists.
            labels={selected.map(
                (v) => options.find((o) => o.value === v)?.label ?? v,
            )}
            onChange={(next) =>
                onChange(
                    field.multiple
                        ? // Keep the order of the options.
                          options
                              .map((o) => o.value)
                              .filter((o) => next.includes(o))
                        : (next[0] ?? null),
                )
            }
            search={search}
            onSearch={setSearch}
            empty={t('inputs.noOptions')}
        />
    );
}
