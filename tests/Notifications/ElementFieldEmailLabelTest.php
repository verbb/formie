<?php

declare(strict_types=1);

use craft\elements\Category;
use craft\elements\Entry;
use craft\elements\Tag;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\References;
use verbb\formie\models\Notification;
use verbb\formie\references\ReferenceOutputContext;

function elementFieldEmailText(string $html): string
{
    // Compare the visible text, since element URLs can contain the slug too.
    return trim((string)preg_replace('/\s+/', ' ', strip_tags($html)));
}

it('uses each element field’s label source in email notification content', function (string $factoryMethod, string $elementClass, string $slug): void {
    $element = $elementClass::find()->slug($slug)->status(null)->one();
    expect($element)->not->toBeNull();

    // The test runtime's entry type has no title field, so its seed entry gets one directly.
    $originalTitle = (new craft\db\Query())->select('title')->from('{{%elements_sites}}')->where(['elementId' => $element->id])->scalar();

    if ($element instanceof Entry) {
        Craft::$app->getDb()->createCommand()->update('{{%elements_sites}}', ['title' => 'Seed Entry Title'], ['elementId' => $element->id])->execute();
        $element = Entry::find()->id($element->id)->status(null)->one();
    }

    try {
        elementFieldEmailLabelAssertions($factoryMethod, $element);
    } finally {
        Craft::$app->getDb()->createCommand()->update('{{%elements_sites}}', ['title' => $originalTitle], ['elementId' => $element->id])->execute();
    }
})->with([
    'entries' => ['entriesField', Entry::class, 'formie-seed-entry'],
    'categories' => ['categoriesField', Category::class, 'formie-seed-category'],
    'tags' => ['tagsField', Tag::class, 'formie-seed-tag'],
]);

function elementFieldEmailLabelAssertions(string $factoryMethod, craft\base\ElementInterface $element): void
{
    // The slug differs from the title, so the label source decides which shows.
    expect($element->slug)->not->toBe($element->title);

    $form = formie()
        ->form(['title' => 'Element Email Labels ' . uniqid()])
        ->{$factoryMethod}('bySlug', ['label' => 'By Slug', 'labelSource' => 'slug'])
        ->{$factoryMethod}('byTitle', ['label' => 'By Title'])
        ->create();

    $saved = formie()->submission($form)->with(['bySlug' => [$element->id], 'byTitle' => [$element->id]])->save();
    $submission = Submission::find()->id($saved->id)->status(null)->one();

    $bySlug = (string)$form->getFieldByHandle('bySlug')->getReferenceBlockHtml($submission, new Notification(), $submission->getFieldValue('bySlug'));
    $byTitle = (string)$form->getFieldByHandle('byTitle')->getReferenceBlockHtml($submission, new Notification(), $submission->getFieldValue('byTitle'));
    $allFields = References::parseContent('{allFields}', $submission, ['outputContext' => ReferenceOutputContext::Html]);

    expect(elementFieldEmailText($bySlug))->toBe($element->slug)
        ->and(elementFieldEmailText($byTitle))->toBe($element->title)
        ->and(elementFieldEmailText($allFields))->toContain('By Slug ' . $element->slug)
        ->and(elementFieldEmailText($allFields))->toContain('By Title ' . $element->title);
}
