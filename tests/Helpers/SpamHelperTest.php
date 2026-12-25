<?php

declare(strict_types=1);

use verbb\formie\helpers\SpamHelper;

use craft\elements\GlobalSet;
use craft\fieldlayoutelements\CustomField;
use craft\fields\PlainText;
use craft\models\FieldLayout;
use craft\models\FieldLayoutTab;

it('matches plain spam keywords as whole words', function (): void {
    $match = SpamHelper::checkContent('this message contains blocked-keyword text', null, ['blocked-keyword']);

    expect($match)->toBeArray()
        ->and($match['type'])->toBe('text')
        ->and($match['value'])->toBe('blocked-keyword');
});

it('matches logical spam keyword rules', function (): void {
    $match = SpamHelper::checkContent('bulk offer only', null, ['[match: spam AND bulk]']);

    expect($match)->toBeFalse();

    $match = SpamHelper::checkContent('spam bulk offer', null, ['[match: spam AND bulk]']);

    expect($match)->toBeArray()
        ->and($match['value'])->toBe('[match: spam AND bulk]');
});

it('matches ip rules including cidr notation', function (): void {
    $match = SpamHelper::checkContent('safe-content', '10.0.0.15', ['[ip: 10.0.0.0/24]']);

    expect($match)->toBeArray()
        ->and($match['type'])->toBe('ip')
        ->and($match['value'])->toBe('[ip: 10.0.0.0/24]');
});

it('normalizes blocked domain lists for global email rules', function (): void {
    $domains = SpamHelper::parseDomainList(" Mailinator.COM \n tempmail.net\n");

    expect($domains)->toBe(['mailinator.com', 'tempmail.net']);
});

it('builds spam reasons for keyword and email matches', function (): void {
    expect(SpamHelper::spamReasonFromMatch([
        'type' => 'text',
        'value' => 'blocked-keyword',
    ]))->toContain('blocked-keyword');

    expect(SpamHelper::spamReasonFromEmailMatch([
        'type' => 'blockedEmailDomain',
        'value' => 'mailinator.com',
    ]))->toContain('mailinator.com');
});

it('negates a keyword or group with NOT', function (string $rule, string $content, bool $matches): void {
    expect((bool)SpamHelper::checkContent($content, null, [$rule]))->toBe($matches);
})->with([
    'missing keyword' => ['[match: NOT client]', 'an unrelated message', true],
    'present keyword' => ['[match: NOT client]', 'a message from a client', false],
    'after AND, missing' => ['[match: spam AND NOT client]', 'spam offer', true],
    'after AND, present' => ['[match: spam AND NOT client]', 'spam offer for a client', false],
    'group with no match' => ['[match: NOT (client OR partner)]', 'an unrelated message', true],
    'group with a match' => ['[match: NOT (client OR partner)]', 'from a partner', false],
    'phrase with a lowercase not' => ['[match: not interested]', 'an unrelated message', false],
    'phrase that starts with a lowercase not' => ['[match: not interested]', 'I am not interested', true],
    'phrase with NOT inside it' => ['[match: DO NOT REPLY]', 'an unrelated message', false],
    'phrase with a matching NOT inside it' => ['[match: DO NOT REPLY]', 'please DO NOT REPLY here', true],
]);

it('reads keyword lines from a Global Set field', function (): void {
    $key = bin2hex(random_bytes(4));
    $field = new PlainText(['name' => 'Spam Keywords ' . $key, 'handle' => 'spamKeywords' . $key, 'multiline' => true]);
    expect(Craft::$app->getFields()->saveField($field))->toBeTrue();

    $layout = new FieldLayout(['type' => GlobalSet::class]);
    $tab = new FieldLayoutTab(['name' => 'Content', 'layout' => $layout]);
    $tab->setElements([new CustomField($field)]);
    $layout->setTabs([$tab]);

    $globalSet = new GlobalSet(['name' => 'Forms ' . $key, 'handle' => 'forms' . $key]);
    $globalSet->setFieldLayout($layout);
    expect(Craft::$app->getGlobals()->saveSet($globalSet), json_encode($globalSet->getErrors()))->toBeTrue();

    $globalSet = Craft::$app->getGlobals()->getSetByHandle('forms' . $key);
    $globalSet->setFieldValue('spamKeywords' . $key, "blocked-keyword\n[match: spam AND bulk]");
    expect(Craft::$app->getElements()->saveElement($globalSet))->toBeTrue();
    Craft::$app->getGlobals()->reset();

    $form = formie()->form()->singleLineTextField('message')->create();
    $submission = formie()->submission($form)->with(['message' => 'Hello'])->save();
    $keywords = "first\n{forms$key.spamKeywords$key}\n{forms$key.missing}";
    $expected = ['first', 'blocked-keyword', '[match: spam AND bulk]'];

    expect(array_slice(SpamHelper::resolveKeywordLines($keywords), 0, 3))->toBe($expected)
        ->and(array_slice(SpamHelper::resolveKeywordLines($keywords, $submission), 0, 3))->toBe($expected);
});
