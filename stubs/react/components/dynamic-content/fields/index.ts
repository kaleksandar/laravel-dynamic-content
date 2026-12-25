import type { ComponentType } from 'react';
import CheckboxesInput from './checkboxes-input';
import LinkInput from './link-input';
import MarkdownInput from './markdown-input';
import MediaInput from './media-input';
import NumberInput from './number-input';
import RadioInput from './radio-input';
import RangeInput from './range-input';
import SelectInput from './select-input';
import StringInput from './string-input';
import TextInput from './text-input';
import ToggleInput from './toggle-input';
import type { FieldInputProps } from './types';

export type FieldInputDefinition = {
    component: ComponentType<FieldInputProps>;
    /**
     * When true the component receives the whole array of values for
     * multiple fields (e.g. a multi select). Otherwise the entry form renders
     * one component per value with add / remove buttons.
     */
    handlesMultiple?: boolean;
};

/**
 * React inputs for each field type, keyed by FieldType::key().
 * Register new field types here.
 */
export const fieldInputs: Record<string, FieldInputDefinition> = {
    string: { component: StringInput },
    text: { component: TextInput },
    markdown: { component: MarkdownInput },
    integer: { component: NumberInput },
    float: { component: NumberInput },
    range: { component: RangeInput },
    toggle: { component: ToggleInput },
    select: { component: SelectInput, handlesMultiple: true },
    radio: { component: RadioInput },
    checkboxes: { component: CheckboxesInput, handlesMultiple: true },
    media: { component: MediaInput, handlesMultiple: true },
    collections: { component: LinkInput, handlesMultiple: true },
    entries: { component: LinkInput, handlesMultiple: true },
    users: { component: LinkInput, handlesMultiple: true },
};

export function resolveFieldInput(type: string): FieldInputDefinition {
    return fieldInputs[type] ?? { component: StringInput };
}
