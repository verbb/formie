<?php

declare(strict_types=1);

use craft\elements\User;
use craft\mcp\capabilities\Search;
use craft\mcp\elements\ElementAdapterRegistry;
use Tests\Support\McpTestHelper as Mcp;
use verbb\formie\elements\Form;
use verbb\formie\elements\SentNotification;
use verbb\formie\elements\Submission;
use verbb\formie\services\Permissions;

uses()->group('mcp', 'security');

beforeEach(function(): void {
    if (!class_exists(ElementAdapterRegistry::class)) {
        $this->markTestSkipped('Craft’s MCP server needs Craft 5.12 or later.');
    }

    Mcp::resetFormCaches();
});

/**
 * Two forms whose submissions, sent notifications and titles all contain one search marker. The returned
 * user can view the first form and its submissions and sent notifications, but nothing on the second.
 */
function mcpSearchFixture(): array
{
    $marker = 'mcpprobe' . bin2hex(random_bytes(4));
    $forms = [];

    foreach (['allowed', 'denied'] as $key) {
        $form = Mcp::form(fn($form) => $form
            ->settings(['submissionTitleFormat' => '{field.answer}'])
            ->singleLineTextField('answer'), ['title' => "{$marker} {$key}"]);

        // Three of each, so a one-item page would report more results.
        for ($i = 0; $i < 3; $i++) {
            formie()->submission($form)->with(['answer' => "{$marker} {$key} {$i}"])->save();

            $notification = new SentNotification([
                'title' => "{$marker} {$key} {$i}",
                'formId' => (string)$form->id,
                'subject' => "{$marker} {$key} {$i}",
                'to' => "{$key}@example.test",
                'body' => 'Body',
                'htmlBody' => '<p>Body</p>',
                'success' => true,
            ]);
            expect(Craft::$app->getElements()->saveElement($notification))->toBeTrue();
        }

        $forms[$key] = $form;
    }

    $user = Mcp::user([
        Permissions::PERM_ACCESS_FORMS,
        Permissions::PERM_ACCESS_SUBMISSIONS,
        'formie-accessSentNotifications',
        Mcp::grant($forms['allowed'], Permissions::PERM_VIEW_FORMS),
        Mcp::grant($forms['allowed'], Permissions::PERM_VIEW_SUBMISSIONS),
        Mcp::grant($forms['allowed'], Permissions::PERM_VIEW_SENT_NOTIFICATIONS),
    ]);

    return [$marker, $forms, $user];
}

function mcpSearchPage(string $marker, string $type, array $criteria = []): array
{
    $result = Mcp::get(Search::class)->query(Mcp::context('search_query'), $marker, [$type], ['limit' => 1, ...$criteria]);

    return [
        'count' => $result->structuredContent['count'],
        'nextOffset' => array_values($result->structuredContent['pagination'])[0]['nextOffset'],
    ];
}

it('keeps Craft’s MCP search from counting Formie elements the user can’t view', function(string $type, bool $stdio): void {
    [$marker, $forms, $user] = mcpSearchFixture();
    $admin = User::find()->admin()->one();

    // Sanity check that the marker is indexed for every type.
    $all = Mcp::as($admin, fn() => mcpSearchPage($marker, $type, ['limit' => 10]), $stdio);
    expect($all['count'])->toBe($type === Form::class ? 2 : 6);

    // The user can see one form's elements. Paging past them must not reveal the other form's.
    $page = Mcp::as($user, fn() => mcpSearchPage($marker, $type, ['offset' => $type === Form::class ? 1 : 3]), $stdio);

    expect($page)->toBe(['count' => 0, 'nextOffset' => null]);

    // Within the allowed form, paging still works.
    $first = Mcp::as($user, fn() => mcpSearchPage($marker, $type), $stdio);

    expect($first['count'])->toBe(1)
        ->and($first['nextOffset'])->toBe($type === Form::class ? null : 1);
})->with([
    'submissions' => Submission::class,
    'sent notifications' => SentNotification::class,
    'forms' => Form::class,
])->with([
    'http' => false,
    'stdio' => true,
]);

it('leaves Formie queries outside MCP requests unscoped', function(): void {
    [$marker, $forms, $user] = mcpSearchFixture();

    Craft::$app->getUser()->setIdentity($user);

    try {
        expect((int)Submission::find()->formId($forms['denied']->id)->count())->toBe(3)
            ->and((int)SentNotification::find()->formId($forms['denied']->id)->count())->toBe(3)
            ->and(Form::find()->id($forms['denied']->id)->exists())->toBeTrue();
    } finally {
        Craft::$app->getUser()->setIdentity(null);
    }
});
