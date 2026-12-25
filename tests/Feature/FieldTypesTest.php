<?php

use DynamicContent\FieldTypes\MarkdownField;
use DynamicContent\Models\Collection;
use DynamicContent\Models\CollectionField;
use DynamicContent\Tests\Fixtures\User;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->collection = Collection::create(['name' => 'Items', 'handle' => 'items']);
    $this->choices = [['label' => 'Small', 'value' => 's'], ['label' => 'Large', 'value' => 'l']];

    $this->add = function (string $type, array $data = []): CollectionField {
        $this->post(route('dynamic-content.fields.store', $this->collection), [
            'name' => $type, 'handle' => $type, 'type' => $type, ...$data,
        ])->assertSessionHasNoErrors();

        return $this->collection->fields()->where('handle', $data['handle'] ?? $type)->firstOrFail();
    };
    $this->save = fn (array $values) => $this->post(route('dynamic-content.entries.store', $this->collection), $values);
    $this->repo = fn () => $this->collection->fresh()->entryRepository();
    $this->ids = fn (array $query) => collect(
        $this->get(route('dynamic-content.entries.index', [$this->collection, ...$query]))
            ->assertOk()->viewData('page')['props']['entries']['data']
    )->pluck('id')->all();
});

test('every new type stores typed values', function () {
    ($this->add)('markdown');
    ($this->add)('integer');
    ($this->add)('float');
    ($this->add)('range', ['settings' => ['min' => 0, 'max' => 1, 'step' => 0.1]]);
    ($this->add)('toggle');
    ($this->add)('radio', ['options' => $this->choices]);
    ($this->add)('checkboxes', ['options' => $this->choices]);

    ($this->save)([
        'markdown' => '# Hi', 'integer' => '-7', 'float' => '1.25', 'range' => 0.3,
        'toggle' => true, 'radio' => 's', 'checkboxes' => ['s', 'l'],
    ])->assertSessionHasNoErrors();

    $repo = ($this->repo)();
    expect($repo->values($repo->all()->first()))->toBe([
        'markdown' => '# Hi', 'integer' => -7, 'float' => 1.25, 'range' => 0.3,
        'toggle' => true, 'radio' => 's', 'checkboxes' => ['s', 'l'],
    ]);

    ($this->save)([])->assertSessionHasNoErrors();
    expect($repo->values($repo->all()->last()))->toBe([
        'markdown' => null, 'integer' => null, 'float' => null, 'range' => null,
        'toggle' => false, 'radio' => null, 'checkboxes' => [],
    ]);
});

test('every new type rejects invalid values', function () {
    ($this->add)('integer');
    ($this->add)('float');
    ($this->add)('range', ['settings' => ['min' => 5, 'max' => 10, 'step' => 1]]);
    ($this->add)('toggle');
    ($this->add)('radio', ['options' => $this->choices]);
    ($this->add)('checkboxes', ['options' => $this->choices]);

    ($this->save)([
        'integer' => '1.5', 'float' => 'abc', 'range' => 11, 'toggle' => 'maybe', 'radio' => 'x', 'checkboxes' => ['s', 'x'],
    ])->assertSessionHasErrors(['integer', 'float', 'range', 'toggle', 'radio', 'checkboxes.1']);
    ($this->save)(['range' => 4])->assertSessionHasErrors('range');
});

test('min and max rules compare numbers', function () {
    ($this->add)('integer', ['validation' => ['min:5', 'max:20']]);

    ($this->save)(['integer' => '4'])->assertSessionHasErrors('integer');
    ($this->save)(['integer' => '12'])->assertSessionHasNoErrors();
});

test('range settings must make sense', function () {
    $store = fn (array $settings) => $this->post(route('dynamic-content.fields.store', $this->collection), [
        'name' => 'R', 'handle' => 'r', 'type' => 'range', 'settings' => $settings,
    ]);

    $store(['min' => 10, 'max' => 10, 'step' => 1])->assertSessionHasErrors('settings.max');
    $store(['min' => 0, 'max' => 10, 'step' => 0])->assertSessionHasErrors('settings.step');
    $store(['min' => -1.5, 'max' => 10, 'step' => 0.5])->assertSessionHasNoErrors();
});

test('defaults are cast to the type', function () {
    ($this->add)('integer', ['default' => '5']);
    ($this->add)('toggle', ['default' => '1']);
    ($this->add)('checkboxes', ['default' => 's, l', 'options' => $this->choices]);
    ($this->add)('float', ['handle' => 'floats', 'multiple' => true, 'default' => '1.5, 2']);

    expect(($this->repo)()->values())->toBe([
        'integer' => 5, 'toggle' => true, 'checkboxes' => ['s', 'l'], 'floats' => [1.5, 2.0],
    ]);
});

test('checkboxes are always multiple, toggle and radio never are', function () {
    $checkboxes = ($this->add)('checkboxes', ['options' => $this->choices, 'multiple' => false]);
    $toggle = ($this->add)('toggle', ['multiple' => true]);
    $radio = ($this->add)('radio', ['options' => $this->choices, 'multiple' => true]);
    $direct = $this->collection->fields()->create([
        'name' => 'Direct', 'handle' => 'direct', 'type' => 'checkboxes', 'options' => $this->choices,
    ]);

    expect($checkboxes->multiple)->toBeTrue()
        ->and($direct->fresh()->multiple)->toBeTrue()
        ->and($toggle->multiple)->toBeFalse()
        ->and($radio->multiple)->toBeFalse()
        ->and(Schema::getColumnListing($this->collection->entriesTable()))
        ->toContain('toggle', 'radio')->not->toContain('checkboxes', 'direct');

    $change = fn (CollectionField $field, string $type) => $this->put(
        route('dynamic-content.fields.update', [$this->collection, $field]),
        [...$field->only(['name', 'handle', 'options']), 'type' => $type],
    );

    $change($radio, 'checkboxes')->assertSessionHasErrors('type');
    $change($checkboxes, 'radio')->assertSessionHasErrors('type');
    $change($radio, 'select')->assertSessionHasNoErrors();
    $change($checkboxes, 'select')->assertSessionHasNoErrors();

    expect($checkboxes->fresh()->multiple)->toBeTrue();
});

test('numbers sort numerically and toggles sort off before on', function () {
    ($this->add)('integer');
    ($this->add)('integer', ['handle' => 'many', 'multiple' => true]);
    ($this->add)('toggle');
    $repo = ($this->repo)();
    $a = $repo->create(['integer' => 10, 'many' => [10], 'toggle' => true])->id;
    $b = $repo->create(['integer' => 9, 'many' => [9, 100], 'toggle' => false])->id;
    $c = $repo->create(['integer' => 11, 'many' => [11]])->id;

    expect(($this->ids)(['sort' => 'integer']))->toBe([$b, $a, $c])
        ->and(($this->ids)(['sort' => 'many']))->toBe([$b, $a, $c])
        ->and(($this->ids)(['sort' => 'toggle']))->toBe([$b, $c, $a]);
});

test('searching for a number does not match toggles', function () {
    ($this->add)('integer');
    ($this->add)('toggle');
    $repo = ($this->repo)();
    $one = $repo->create(['integer' => 1, 'toggle' => false])->id;
    $repo->create(['integer' => 2, 'toggle' => true]);

    expect(($this->ids)(['search' => '1']))->toBe([$one])
        ->and(($this->ids)(['search' => '1', 'field' => 'toggle']))->toBe([]);
});

test('markdown preview renders safe html', function () {
    $html = $this->postJson(route('dynamic-content.markdown.preview'), [
        'markdown' => "## Title\n\n**bold** <script>alert(1)</script> [x](javascript:alert(1))",
    ])->assertOk()->json('html');

    expect($html)->toContain('<h2>Title</h2>', '<strong>bold</strong>')
        ->not->toContain('<script', 'javascript:')
        ->and(MarkdownField::toHtml(null))->toBe('');

    $this->postJson(route('dynamic-content.markdown.preview'), ['markdown' => ''])->assertOk()->assertJson(['html' => '']);

    auth()->logout();
    $this->postJson(route('dynamic-content.markdown.preview'), ['markdown' => 'x'])->assertUnauthorized();
});
