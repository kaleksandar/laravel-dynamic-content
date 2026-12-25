<?php

namespace DynamicContent\FieldTypes;

use DynamicContent\Models\CollectionField;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;

class StringField extends FieldType
{
    public function key(): string
    {
        return 'string';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.string');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->string($name)->nullable();
    }

    public function settings(): array
    {
        return [
            'input_type' => [
                'label' => __('dynamic-content::fields.settings.input_type'),
                'type' => 'select',
                'required' => true,
                'default' => 'text',
                'options' => $this->inputTypes(),
            ],
        ];
    }

    /** @return array<string, string> value => label */
    protected function inputTypes(): array
    {
        return [
            'text' => __('dynamic-content::fields.input_types.text'),
            'email' => __('dynamic-content::fields.input_types.email'),
            'url' => __('dynamic-content::fields.input_types.url'),
            'number' => __('dynamic-content::fields.input_types.number'),
            'tel' => __('dynamic-content::fields.input_types.tel'),
            'password' => __('dynamic-content::fields.input_types.password'),
            'date' => __('dynamic-content::fields.input_types.date'),
            'datetime-local' => __('dynamic-content::fields.input_types.datetime-local'),
            'time' => __('dynamic-content::fields.input_types.time'),
            'color' => __('dynamic-content::fields.input_types.color'),
        ];
    }

    public function sortExpression(string $column, CollectionField $field): string
    {
        return $field->setting('input_type') === 'number'
            ? "cast({$column} as decimal(30, 10))"
            : parent::sortExpression($column, $field);
    }

    public function valueRules(CollectionField $field): array
    {
        return match ($field->setting('input_type')) {
            'email' => ['string', 'email', 'max:255'],
            'url' => ['string', 'url', 'max:255'],
            'number' => ['numeric'],
            'date', 'datetime-local' => ['date'],
            'time' => ['date_format:H:i,H:i:s'],
            'color' => ['regex:/^#[0-9a-fA-F]{6}$/'],
            default => ['string', 'max:255'],
        };
    }
}
