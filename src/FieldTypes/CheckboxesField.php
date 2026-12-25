<?php

namespace DynamicContent\FieldTypes;

/** Any number of the options, shown as checkboxes. */
class CheckboxesField extends SelectField
{
    public function key(): string
    {
        return 'checkboxes';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.checkboxes');
    }

    public function alwaysMultiple(): bool
    {
        return true;
    }
}
