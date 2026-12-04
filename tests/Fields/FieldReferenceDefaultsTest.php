<?php

declare(strict_types=1);

use craft\elements\User;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\Formie;

function fieldReferenceDefaultsUser(): User
{
    $username = 'reporter' . uniqid();
    $user = new User(['username' => $username, 'email' => $username . '@example.test', 'fullName' => 'Issue Reporter']);
    Craft::$app->getElements()->saveElement($user, false);

    return $user;
}

function fieldReferenceDefaultsForm(): \verbb\formie\elements\Form
{
    return formie()->form()
        ->emailField('yourEmail', ['defaultValue' => '{user:email}'])
        ->singleLineTextField('yourName', ['defaultValue' => '{user:fullName}'])
        ->multiLineTextField('notes', ['defaultValue' => 'From {user:fullName} on {form:handle}'])
        ->singleLineTextField('plain', ['defaultValue' => 'Sizes {S, M, L} stay'])
        ->singleLineTextField('legacy', ['defaultValue' => '{userFullName} <{userEmail}>'])
        ->create();
}

// Web requests run on a fresh application, so the identity is set on it rather than the console app.
function withFieldReferenceDefaultsUser(?User $user, callable $callback): void
{
    WebRequestTestHelper::withWebRequestContext(function () use ($user, $callback): void {
        Craft::$app->getUser()->setIdentity($user);
        $callback();
    });
}

function fieldReferenceDefaultsRenderedValues(\verbb\formie\elements\Form $form): array
{
    $html = (string)Formie::$plugin->getRendering()->renderForm($form);
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $values = [];

    foreach (['yourEmail', 'yourName', 'plain', 'legacy'] as $handle) {
        $values[$handle] = $xpath->query('//input[@name="fields[' . $handle . ']"]')->item(0)?->getAttribute('value');
    }

    $values['notes'] = $xpath->query('//textarea[@name="fields[notes]"]')->item(0)?->textContent;

    return $values;
}

it('resolves user references in text field defaults for a logged-in user', function (): void {
    $user = fieldReferenceDefaultsUser();
    $form = fieldReferenceDefaultsForm();

    withFieldReferenceDefaultsUser($user, function () use ($form, $user): void {
        expect(fieldReferenceDefaultsRenderedValues($form))->toBe([
            'yourEmail' => $user->email,
            'yourName' => 'Issue Reporter',
            'plain' => 'Sizes {S, M, L} stay',
            'legacy' => 'Issue Reporter <' . $user->email . '>',
            'notes' => 'From Issue Reporter on ' . $form->handle,
        ]);
    });
});

it('resolves user references in text field defaults to empty text for a guest', function (): void {
    $form = fieldReferenceDefaultsForm();

    withFieldReferenceDefaultsUser(null, function () use ($form): void {
        expect(fieldReferenceDefaultsRenderedValues($form))->toBe([
            'yourEmail' => '',
            'yourName' => '',
            'plain' => 'Sizes {S, M, L} stay',
            'legacy' => ' <>',
            'notes' => 'From  on ' . $form->handle,
        ]);
    });
});

it('sends resolved text field defaults to client-rendered forms', function (): void {
    $user = fieldReferenceDefaultsUser();
    $form = fieldReferenceDefaultsForm();

    withFieldReferenceDefaultsUser($user, function () use ($form, $user): void {
        expect($form->getFieldByHandle('yourEmail')->getClientRenderedInput()['defaultValue'])->toBe($user->email)
            ->and($form->getFieldByHandle('yourName')->getInitialValue($form))->toBe('Issue Reporter');
    });
});

it('keeps the authored default value unresolved', function (): void {
    $form = fieldReferenceDefaultsForm();

    expect($form->getFieldByHandle('yourEmail')->getDefaultValue())->toBe('{user:email}');
});
