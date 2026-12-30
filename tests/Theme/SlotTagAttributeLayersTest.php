<?php

declare(strict_types=1);

use verbb\formie\models\SlotTag;

// Empty layers are skipped when a tag's attributes are composed. These cases cover each combination of empty and
// filled layers, including the order of the attributes, as that's the order they're rendered in.

it('composes the same attributes with and without empty layers', function(array $instance, array $render, array $expected): void {
    $tag = SlotTag::make('input')
        ->core(['type' => 'text', 'class' => 'core', 'data-field' => 'name', 'aria-label' => 'Name', 'disabled' => false])
        ->theme(['title' => 'Theme', 'class' => 'theme shared', 'data' => ['field' => 'theme', 'size' => 0], 'style' => 'color: red', 'hidden' => null]);

    if ($instance) {
        $tag->instanceAttributes($instance);
    }

    expect($tag->attributesForRender($render))->toBe($expected);

    // An empty layer that's been set mustn't differ from one that hasn't.
    if (!$instance) {
        expect($tag->instanceAttributes([])->attributesForRender($render))->toBe($expected);
    }
})->with([
    'no instance or render attributes' => [
        [],
        [],
        [
            'title' => 'Theme',
            'type' => 'text',
            'class' => ['theme', 'shared', 'core'],
            'data' => ['field' => 'name', 'size' => 0],
            'style' => ['color' => 'red'],
            'aria' => ['label' => 'Name'],
        ],
    ],
    'only empty render attributes' => [
        [],
        ['title' => null, 'id' => false, 'class' => ''],
        [
            'title' => 'Theme',
            'type' => 'text',
            'class' => ['theme', 'shared', 'core'],
            'data' => ['field' => 'name', 'size' => 0],
            'style' => ['color' => 'red'],
            'aria' => ['label' => 'Name'],
        ],
    ],
    'instance attributes' => [
        ['id' => 'instance', 'class' => ['shared', 'instance'], 'data-size' => 1, 'style' => ['color' => 'blue']],
        [],
        [
            'title' => 'Theme',
            'id' => 'instance',
            'type' => 'text',
            'class' => ['theme', 'shared', 'instance', 'core'],
            'data' => ['field' => 'name', 'size' => 1],
            'style' => ['color' => 'blue'],
            'aria' => ['label' => 'Name'],
        ],
    ],
    'render attributes' => [
        [],
        ['title' => 'Render', 'class' => 'render', 'aria-label' => 'Render', 'aria-busy' => 'true'],
        [
            'title' => 'Render',
            'type' => 'text',
            'class' => ['theme', 'shared', 'render', 'core'],
            'data' => ['field' => 'name', 'size' => 0],
            'style' => ['color' => 'red'],
            'aria' => ['label' => 'Name', 'busy' => 'true'],
        ],
    ],
    'instance and render attributes' => [
        ['id' => 'instance', 'title' => 'Instance'],
        ['id' => 'render', 'reset' => true, 'class' => 'render'],
        [
            'title' => 'Instance',
            'id' => 'render',
            'type' => 'text',
            'class' => ['render', 'core'],
            'data' => ['field' => 'name', 'size' => 0],
            'style' => ['color' => 'red'],
            'aria' => ['label' => 'Name'],
        ],
    ],
]);

it('normalizes theme attributes when every other layer is empty', function(): void {
    $tag = SlotTag::make('div')->theme(['class' => 'one two one', 'data-state' => 'open', 'title' => '']);

    expect($tag->attributesForRender())->toBe([
        'class' => ['one', 'two'],
        'data' => ['state' => 'open'],
        'style' => [],
        'aria' => [],
    ]);
});

it('keeps an instance layer that was set with nothing empty, so it is skipped', function(): void {
    $tag = SlotTag::make('input')->core(['type' => 'text'])->instanceAttributes([])->instanceAttributes(['title' => '', 'hidden' => false]);

    expect($tag->instanceAttributes)->toBe([])
        ->and($tag->instanceAttributes(['title' => 'Name'])->instanceAttributes([])->attributesForRender()['title'])->toBe('Name');
});
