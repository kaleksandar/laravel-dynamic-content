import type { CollectionField, EntryValue } from '../types';

/** Props of every field input. Multiple fields get a list when the input "handlesMultiple". */
export type FieldInputProps = {
    field: CollectionField;
    value: EntryValue | undefined;
    onChange: (value: EntryValue) => void;
    id?: string;
    invalid?: boolean;
};

/** The value of a text or number input, which can't be null. */
export function inputValue(value: EntryValue | undefined): string | number {
    return typeof value === 'number' ? value : String(value ?? '');
}
