<?php

use DynamicContent\FieldTypes\FieldTypeRegistry;
use DynamicContent\Support\ValidationRules;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

/** @return list<string> */
function usedTranslationKeys(): array
{
    return collect(File::allFiles(__DIR__.'/../../src'))
        ->flatMap(function ($file) {
            // Keys with a variable in them are checked below.
            preg_match_all("/'(dynamic-content::[\w.-]+)'/", $file->getContents(), $matches);

            return $matches[1];
        })
        ->unique()->values()->all();
}

test('every translation used in the code exists, and every translation is used', function () {
    $used = usedTranslationKeys();
    expect($used)->not->toBeEmpty();

    foreach ($used as $key) {
        expect(Lang::has($key))->toBeTrue("Missing translation [{$key}].");
    }

    $defined = collect(['messages', 'validation', 'fields', 'mail'])
        ->flatMap(fn (string $file) => collect(Lang::get("dynamic-content::{$file}"))->dot()->keys()->map(fn ($key) => "dynamic-content::{$file}.{$key}"));

    expect($defined->diff($used)->values()->all())->toBe([]);
});

test('validation rules and field types have texts', function () {
    expect(array_keys(Lang::get('dynamic-content::rules')))->toBe(array_keys(ValidationRules::definitions()))
        ->and(ValidationRules::definitions()['required']['description'])->toBe('Must be present and not empty.')
        ->and(ValidationRules::problem('max'))->toBe('The rule [max] needs parameters (e.g. max:255).');

    foreach (app(FieldTypeRegistry::class)->toArray() as $type) {
        expect(json_encode($type))->not->toContain('dynamic-content::');
    }
});

test('the app can translate and change texts', function () {
    Lang::addLines(['messages.entry_created' => 'Запис создаден.'], 'mk', 'dynamic-content');

    expect(trans('dynamic-content::messages.entry_created', locale: 'mk'))->toBe('Запис создаден.')
        ->and(trans('dynamic-content::messages.entry_updated', locale: 'mk'))->toBe('Entry updated.');
});
