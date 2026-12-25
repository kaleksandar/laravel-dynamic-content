<?php

namespace DynamicContent\FieldTypes;

use DynamicContent\Models\CollectionField;

/** A number picked with a slider between a minimum and a maximum. */
class RangeField extends FloatField
{
    public function key(): string
    {
        return 'range';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.range');
    }

    public function settings(): array
    {
        return [
            'min' => ['label' => __('dynamic-content::fields.settings.min'), 'type' => 'number', 'required' => true, 'default' => 0],
            'max' => [
                'label' => __('dynamic-content::fields.settings.max'),
                'type' => 'number',
                'required' => true,
                'default' => 100,
                'rules' => ['gt:settings.min'],
            ],
            'step' => [
                'label' => __('dynamic-content::fields.settings.step'),
                'type' => 'number',
                'required' => true,
                'default' => 1,
                'rules' => ['gt:0'],
            ],
        ];
    }

    public function valueRules(CollectionField $field): array
    {
        return ['numeric', 'min:'.$field->setting('min'), 'max:'.$field->setting('max')];
    }
}
