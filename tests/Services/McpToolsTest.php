<?php

declare(strict_types=1);

use craft\db\Table;
use craft\elements\User;
use craft\helpers\Db;
use craft\mcp\elements\ElementAdapterRegistry;
use Mcp\Exception\ToolCallException;
use Tests\Support\McpTestHelper as Mcp;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\helpers\Table as FormieTable;
use verbb\formie\integrations\mcp\FormieMcpTools;
use verbb\formie\services\Permissions;

uses()->group('mcp');

beforeEach(function(): void {
    if (!class_exists(ElementAdapterRegistry::class)) {
        $this->markTestSkipped('Craft’s MCP server needs Craft 5.12 or later.');
    }

    Mcp::resetFormCaches();

    $this->admin = User::find()->admin()->one();
});

function mcpToolsForm(): Form
{
    return Mcp::form(fn($form) => $form->singleLineTextField('name'));
}

function mcpTools(): FormieMcpTools
{
    return Mcp::get(FormieMcpTools::class);
}

/** Saves a submission in the given state and backdates it, since the summary and triage filter by date. */
function mcpToolsSubmission(Form $form, string $date, bool $spam = false, bool $incomplete = false, string $name = 'Someone'): Submission
{
    $submission = formie()->submission($form)->with(['name' => $name])->save();
    Db::update(FormieTable::FORMIE_SUBMISSIONS, ['isSpam' => $spam, 'isIncomplete' => $incomplete, 'spamReason' => $spam ? 'Too many links' : null, 'dateCreated' => Db::prepareDateForDb(new DateTime($date))], ['id' => $submission->id]);
    Db::update(Table::ELEMENTS, ['dateCreated' => Db::prepareDateForDb(new DateTime($date))], ['id' => $submission->id]);

    return $submission;
}

function mcpToolsUser(array ...$grants): User
{
    return Mcp::user([
        Permissions::PERM_ACCESS_FORMS,
        Permissions::PERM_ACCESS_SUBMISSIONS,
        ...array_map(fn(array $grant) => Mcp::grant($grant[0], $grant[1]), $grants),
    ]);
}

it('lists the forms a user can view or whose submissions they can view, with their permissions', function(): void {
    $viewed = mcpToolsForm();
    $submissionsOnly = mcpToolsForm();
    $hidden = mcpToolsForm();
    $user = mcpToolsUser(
        [$viewed, Permissions::PERM_VIEW_FORMS],
        [$submissionsOnly, Permissions::PERM_VIEW_SUBMISSIONS],
        [$submissionsOnly, Permissions::PERM_DELETE_SUBMISSIONS],
    );

    $forms = array_column(Mcp::as($user, fn() => mcpTools()->listForms(withFields: true))['forms'], null, 'id');

    expect(array_keys($forms))->toEqualCanonicalizing([$viewed->id, $submissionsOnly->id])
        ->and($forms[$viewed->id])->toMatchArray(['handle' => $viewed->handle, 'canViewForm' => true, 'canViewSubmissions' => false])
        ->and($forms[$submissionsOnly->id])->toMatchArray(['canViewForm' => false, 'canViewSubmissions' => true, 'canSaveSubmissions' => false, 'canDeleteSubmissions' => true])
        ->and(array_column($forms[$submissionsOnly->id]['fields'], 'handle'))->toBe(['name']);

    expect(Mcp::as($user, fn() => mcpTools()->listForms())['forms'][0])->not->toHaveKey('fields');
});

it('summarizes submissions by form and date range, counting spam separately', function(): void {
    $contact = mcpToolsForm();
    $quote = mcpToolsForm();
    $hidden = mcpToolsForm();

    mcpToolsSubmission($contact, '2026-11-02 10:00:00');
    mcpToolsSubmission($contact, '2026-11-03 10:00:00');
    mcpToolsSubmission($contact, '2026-11-04 10:00:00', spam: true);
    mcpToolsSubmission($contact, '2026-11-05 10:00:00', incomplete: true);
    mcpToolsSubmission($contact, '2026-10-01 10:00:00');
    mcpToolsSubmission($quote, '2026-11-06 10:00:00', spam: true);
    mcpToolsSubmission($hidden, '2026-11-06 10:00:00');
    Craft::$app->getElements()->deleteElement(mcpToolsSubmission($contact, '2026-11-07 10:00:00'));

    $user = mcpToolsUser([$contact, Permissions::PERM_VIEW_SUBMISSIONS], [$quote, Permissions::PERM_VIEW_SUBMISSIONS]);
    $summary = Mcp::as($user, fn() => mcpTools()->submissionsSummary(after: '2026-11-01', before: '2026-12-01'));
    $forms = array_column($summary['forms'], null, 'id');

    expect(array_keys($forms))->toEqualCanonicalizing([$contact->id, $quote->id])
        ->and($forms[$contact->id])->toMatchArray(['total' => 4, 'complete' => 2, 'incomplete' => 1, 'spam' => 1])
        ->and($forms[$quote->id])->toMatchArray(['total' => 1, 'complete' => 0, 'incomplete' => 0, 'spam' => 1])
        ->and($summary['totals'])->toBe(['total' => 5, 'complete' => 2, 'incomplete' => 1, 'spam' => 2]);

    $one = Mcp::as($user, fn() => mcpTools()->submissionsSummary(form: $contact->handle));

    expect(array_column($one['forms'], 'id'))->toBe([$contact->id])
        ->and($one['totals']['total'])->toBe(5);

    expect(Mcp::as($user, fn() => mcpTools()->submissionsSummary(form: (string)$quote->id))['totals']['spam'])->toBe(1);
});

it('refuses summaries for forms the user can’t view submissions for, and invalid dates', function(): void {
    $form = mcpToolsForm();
    $user = mcpToolsUser([$form, Permissions::PERM_VIEW_FORMS]);

    expect(fn() => Mcp::as($user, fn() => mcpTools()->submissionsSummary(form: $form->handle)))->toThrow(ToolCallException::class, 'whose submissions you can view')
        ->and(fn() => Mcp::as($this->admin, fn() => mcpTools()->submissionsSummary(after: 'next blue moon')))->toThrow(ToolCallException::class, 'valid after date')
        ->and(Mcp::as($user, fn() => mcpTools()->submissionsSummary()))->toMatchArray(['forms' => [], 'totals' => ['total' => 0, 'complete' => 0, 'incomplete' => 0, 'spam' => 0]]);
});

it('lists spam for triage, newest first, only on forms the user can view submissions for', function(): void {
    $form = mcpToolsForm();
    $hidden = mcpToolsForm();
    $older = mcpToolsSubmission($form, '2026-11-02 10:00:00', spam: true, name: 'Older spam');
    $newer = mcpToolsSubmission($form, '2026-11-04 10:00:00', spam: true, name: 'Newer spam');
    mcpToolsSubmission($form, '2026-11-03 10:00:00', name: 'Not spam');
    mcpToolsSubmission($hidden, '2026-11-05 10:00:00', spam: true, name: 'Hidden spam');
    $user = mcpToolsUser([$form, Permissions::PERM_VIEW_SUBMISSIONS]);

    $first = Mcp::as($user, fn() => mcpTools()->spamTriage(limit: 1));

    expect($first)->toMatchArray(['total' => 2, 'limit' => 1, 'offset' => 0, 'nextOffset' => 1])
        ->and($first['submissions'][0])->toMatchArray(['id' => $newer->id, 'isSpam' => true, 'spamReason' => 'Too many links', 'name' => 'Newer spam']);

    $second = Mcp::as($user, fn() => mcpTools()->spamTriage(limit: 1, offset: 1));

    expect(array_column($second['submissions'], 'id'))->toBe([$older->id])
        ->and($second['nextOffset'])->toBeNull();

    $ranged = Mcp::as($user, fn() => mcpTools()->spamTriage(form: $form->handle, after: '2026-11-03'));

    expect(array_column($ranged['submissions'], 'id'))->toBe([$newer->id]);

    expect(fn() => Mcp::as($user, fn() => mcpTools()->spamTriage(form: $hidden->handle)))->toThrow(ToolCallException::class);
});

it('leaves out submissions on sites the user can’t edit', function(): void {
    $secondary = collect(Craft::$app->getSites()->getAllSites(true))->first(fn($site) => !$site->primary);

    if (!$secondary) {
        $this->markTestSkipped('Needs a second site.');
    }

    $form = mcpToolsForm();
    mcpToolsSubmission($form, '2026-11-02 10:00:00', spam: true, name: 'Primary');
    $elsewhere = mcpToolsSubmission($form, '2026-11-03 10:00:00', spam: true, name: 'Secondary');
    Db::update(Table::ELEMENTS_SITES, ['siteId' => $secondary->id], ['elementId' => $elsewhere->id]);
    $user = mcpToolsUser([$form, Permissions::PERM_VIEW_SUBMISSIONS]);

    expect(Mcp::as($user, fn() => mcpTools()->submissionsSummary(form: $form->handle))['totals']['spam'])->toBe(1)
        ->and(Mcp::as($user, fn() => array_column(mcpTools()->spamTriage()['submissions'], 'name')))->toBe(['Primary'])
        ->and(Mcp::as($this->admin, fn() => mcpTools()->submissionsSummary(form: $form->handle))['totals']['spam'])->toBe(2);

    $listed = Mcp::as($user, fn() => Mcp::get(craft\mcp\capabilities\Elements::class)->list(Mcp::context('elements_list'), 'formie-submissions', ['formId' => $form->id, 'isSpam' => true, 'siteId' => $secondary->id, 'limit' => 1])->structuredContent);

    expect($listed['elements'])->toBe([])
        ->and($listed['nextOffset'])->toBeNull();
});
