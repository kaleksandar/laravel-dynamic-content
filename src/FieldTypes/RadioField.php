<?php

namespace DynamicContent\FieldTypes;

/** One of the options, shown as radio buttons. */
class RadioField extends SelectField
{
    public function key(): string
    {
        return 'radio';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.radio');
    }

    public function supportsMultiple(): bool
    {
        return false;
    }
}
