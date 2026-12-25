import type { Component } from 'vue';
import CheckboxesInput from './CheckboxesInput.vue';
import LinkInput from './LinkInput.vue';
import MarkdownInput from './MarkdownInput.vue';
import MediaInput from './MediaInput.vue';
import NumberInput from './NumberInput.vue';
import RadioInput from './RadioInput.vue';
import RangeInput from './RangeInput.vue';
import SelectInput from './SelectInput.vue';
import StringInput from './StringInput.vue';
import TextInput from './TextInput.vue';
import ToggleInput from './ToggleInput.vue';

export type FieldInputDefinition = {
    component: Component;
    /**
     * When true the component receives the whole array of values for
     * multiple fields (e.g. a multi select). Otherwise the entry form renders
     * one component per value with add / remove buttons.
     */
    handlesMultiple?: boolean;
};

/**
 * Vue inputs for each field type, keyed by FieldType::key().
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
