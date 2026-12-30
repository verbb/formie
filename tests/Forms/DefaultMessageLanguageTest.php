<?php

declare(strict_types=1);

use Tests\Support\WebRequestTestHelper;
use verbb\formie\elements\Form;
use verbb\formie\Formie;
use verbb\formie\models\FormSettings;
use verbb\formie\models\RichText;
use verbb\formie\models\Stencil;
use verbb\formie\records\Form as FormRecord;
use verbb\formie\services\Stencils;

use craft\helpers\Json;

const DEFAULT_MESSAGES_EN = ['errorMessage' => 'Couldn’t save submission due to errors.', 'successMessage' => 'Submission saved.'];
const DEFAULT_MESSAGES_NL = ['errorMessage' => 'Kon inzending niet opslaan vanwege fouten.', 'successMessage' => 'Inzending opgeslagen.'];

function defaultMessagesInLanguage(string $language, callable $callback): mixed
{
    $previous = Craft::$app->language;
    Craft::$app->language = $language;

    try {
        return $callback();
    } finally {
        Craft::$app->language = $previous;
    }
}

function defaultMessagesText(FormSettings $settings): array
{
    return ['errorMessage' => (string)$settings->errorMessage, 'successMessage' => (string)$settings->successMessage];
}

function defaultMessagesStored(int $formId): array
{
    $settings = Json::decodeIfJson(FormRecord::findOne($formId)->settings);

    return ['errorMessage' => $settings['errorMessage'], 'successMessage' => $settings['successMessage']];
}

function defaultMessagesReload(int $formId, string $language): array
{
    Formie::$plugin->getForms()->invalidateFormCaches();

    return defaultMessagesInLanguage($language, fn() => defaultMessagesText(Form::find()->id($formId)->status(null)->one()->settings));
}

function defaultMessagesForm(string $language = 'nl'): Form
{
    return defaultMessagesInLanguage($language, fn() => formie()->form(['title' => 'Default Messages'])->singleLineTextField('fullName')->create());
}

it('shows untouched default messages in the language of each request instead of the author', function (string $author): void {
    $form = defaultMessagesForm($author);

    expect(defaultMessagesStored((int)$form->id))->toBe(['errorMessage' => [], 'successMessage' => []])
        ->and(defaultMessagesReload((int)$form->id, 'en'))->toBe(DEFAULT_MESSAGES_EN)
        ->and(defaultMessagesReload((int)$form->id, 'nl'))->toBe(DEFAULT_MESSAGES_NL);
})->with(['Dutch author' => 'nl', 'English author' => 'en']);

it('leaves default messages blank in the builder and when the builder posts them back', function (): void {
    $form = defaultMessagesForm();

    defaultMessagesInLanguage('nl', function() use ($form): void {
        $form = Form::find()->id($form->id)->status(null)->one();
        $settings = Json::decode(Json::encode(Formie::$plugin->getForms()->getFormBuilderVariables($form)['canonicalData']['settings']));

        expect($settings['errorMessage'])->toBe([])
            ->and($settings['successMessage'])->toBe([])
            ->and($form->settings->getFormBuilderConfig()['errorMessage'])->toBe([])
            ->and($form->settings->getFormBuilderConfig()['successMessage'])->toBe([]);

        WebRequestTestHelper::withWebRequestContext(function($request) use ($form, $settings): void {
            Craft::$app->language = 'nl';
            $request->setBodyParams(['id' => $form->id, 'title' => $form->title, 'handle' => $form->handle, 'settings' => $settings]);
            $posted = Formie::$plugin->getForms()->buildFormFromPost();

            // The builder's preview renders the posted form without saving it.
            expect(defaultMessagesText($posted->settings))->toBe(DEFAULT_MESSAGES_NL)
                ->and(Craft::$app->getElements()->saveElement($posted))->toBeTrue();
        }, ['method' => 'POST']);
    });

    expect(defaultMessagesStored((int)$form->id))->toBe(['errorMessage' => [], 'successMessage' => []]);
});

it('keeps messages that were written for a form', function (): void {
    $form = defaultMessagesForm();
    $custom = ['errorMessage' => 'Check your answers.', 'successMessage' => 'Thanks!'];

    defaultMessagesInLanguage('nl', function() use ($form): void {
        $form->settings->setAttributes(['errorMessage' => '<p>Check your answers.</p>'], false);
        // Changing the default's own object is still a change.
        $form->settings->successMessage->setValue('<p>Thanks!</p>');
        expect(Craft::$app->getElements()->saveElement($form))->toBeTrue();
    });

    expect(defaultMessagesReload((int)$form->id, 'en'))->toBe($custom)
        ->and(defaultMessagesReload((int)$form->id, 'nl'))->toBe($custom);
});

it('keeps default text already saved with a form when it is saved again', function (): void {
    $form = defaultMessagesForm('en');
    $record = FormRecord::findOne($form->id);
    $settings = Json::decodeIfJson($record->settings);

    foreach (DEFAULT_MESSAGES_NL as $attribute => $text) {
        $settings[$attribute] = RichText::from('<p>' . $text . '</p>')->getSchema();
    }

    $record->settings = $settings;
    $record->save(false);
    Formie::$plugin->getForms()->invalidateFormCaches();

    defaultMessagesInLanguage('nl', fn() => Craft::$app->getElements()->saveElement(Form::find()->id($form->id)->status(null)->one()));

    expect(defaultMessagesReload((int)$form->id, 'en'))->toBe(DEFAULT_MESSAGES_NL);
});

it('keeps default messages out of stencils and duplicated forms', function (): void {
    $form = defaultMessagesForm();

    [$copy, $data] = defaultMessagesInLanguage('nl', function() use ($form): array {
        $form = Form::find()->id($form->id)->status(null)->one();
        $stencil = new Stencil(['name' => 'Default Messages', 'handle' => 'defaultMessages' . uniqid(), 'scope' => Stencils::SCOPE_SITE]);
        $stencil->data->populateFormData($form);

        return [Craft::$app->getElements()->duplicateElement($form, $form->getDuplicateAttributes()), $stencil->data];
    });

    expect(defaultMessagesReload((int)$copy->id, 'en'))->toBe(DEFAULT_MESSAGES_EN);

    $settings = Json::decode(Json::encode($data->getSerializedData()['settings']));

    expect($settings['errorMessage'])->toBe([])
        ->and($settings['successMessage'])->toBe([]);

    // Applying the stencil while it's still in memory shouldn't store the Dutch text either.
    $applied = defaultMessagesInLanguage('nl', function() use ($data): Form {
        $form = new Form(['title' => 'From Stencil', 'handle' => 'fromStencil' . uniqid()]);
        $data->populateToForm($form, true);
        Craft::$app->getElements()->saveElement($form);

        return $form;
    });

    expect($applied->id)->not->toBeNull()
        ->and(defaultMessagesReload((int)$applied->id, 'en'))->toBe(DEFAULT_MESSAGES_EN);
});
