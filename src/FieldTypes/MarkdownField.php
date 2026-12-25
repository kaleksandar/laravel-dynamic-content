<?php

namespace DynamicContent\FieldTypes;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Str;

/** Stores Markdown source. Use MarkdownField::toHtml() to render it. */
class MarkdownField extends TextField
{
    public function key(): string
    {
        return 'markdown';
    }

    public function label(): string
    {
        return __('dynamic-content::fields.types.markdown');
    }

    public function column(Blueprint $table, string $name): ColumnDefinition
    {
        return $table->longText($name)->nullable();
    }

    /** Render Markdown to HTML that is safe to output: raw HTML and unsafe links are removed. */
    public static function toHtml(?string $markdown): string
    {
        return Str::markdown($markdown ?? '', [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 100,
        ]);
    }
}
