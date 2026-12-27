<?php

declare(strict_types=1);

use craft\db\Query;
use craft\elements\Entry;
use craft\elements\User;
use craft\mcp\CapabilityDiscovery;
use craft\mcp\capabilities\Elements;
use craft\mcp\elements\ElementAdapterRegistry;
use craft\services\Mcp as McpService;
use Mcp\Exception\ToolCallException;
use Tests\Support\McpTestHelper as Mcp;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Password;
use verbb\formie\fields\SingleLineText;
use verbb\formie\integrations\mcp\FormMcpAdapter;
use verbb\formie\integrations\mcp\SubmissionMcpAdapter;
use verbb\formie\services\Permissions;

uses()->group('mcp');

beforeEach(function(): void {
    if (!class_exists(ElementAdapterRegistry::class)) {
        $this->markTestSkipped('Craft’s MCP server needs Craft 5.12 or later.');
    }

    Mcp::resetFormCaches();

    $this->admin = User::find()->admin()->one();
});

/** A user with the given per-form permissions, such as `[$form, Permissions::PERM_VIEW_SUBMISSIONS]`. */
function mcpFormUser(array ...$grants): User
{
    return Mcp::user([
        Permissions::PERM_ACCESS_FORMS,
        Permissions::PERM_ACCESS_SUBMISSIONS,
        ...array_map(fn(array $grant) => Mcp::grant($grant[0], $grant[1]), $grants),
    ]);
}

function mcpElements(): Elements
{
    return Mcp::get(Elements::class);
}

function mcpSubmissionForm(): Form
{
    return Mcp::form(fn($form) => $form
        ->singleLineTextField('name')
        ->emailField('email')
        ->passwordField('secret')
        ->signatureField('signature')
        ->entriesField('related')
        ->groupField('details', ['rows' => [['fields' => [
            ['type' => SingleLineText::class, 'handle' => 'company', 'label' => 'Company'],
            ['type' => Password::class, 'handle' => 'pin', 'label' => 'PIN'],
        ]]]]));
}

it('registers the adapters under their own handles and Formie’s reference handles', function(): void {
    $registry = Craft::$app->get('mcp')->getElementAdapterRegistry();

    expect($registry->handles())->toContain('formie-forms', 'formie-submissions')
        ->and($registry->find('form'))->toBeInstanceOf(FormMcpAdapter::class)
        ->and($registry->find('submission'))->toBeInstanceOf(SubmissionMcpAdapter::class);
});

it('returns submission field values, masking passwords and summarizing signatures', function(): void {
    $form = mcpSubmissionForm();
    $entry = Entry::find()->status(null)->slug('formie-seed-entry')->one();
    $submission = formie()->submission($form)->with([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.test',
        'secret' => 'hunter2',
        'signature' => 'data:image/png;base64,iVBORw0KGgo=',
        'related' => [$entry->id],
        'details' => ['company' => 'Analytical Engines', 'pin' => '1234'],
    ])->save();

    $element = Mcp::as($this->admin, fn() => mcpElements()->get('formie-submissions', id: $submission->id)['element']);

    expect($element)->toMatchArray([
        'id' => $submission->id,
        'formId' => $form->id,
        'formHandle' => $form->handle,
        'isSpam' => false,
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.test',
        'secret' => '•••••••••••••••••••••',
        'signature' => true,
    ])
        // Newer Craft versions also add the entry's title and type.
        ->and($element['related'])->toHaveCount(1)
        ->and($element['related'][0])->toMatchArray(['type' => Entry::class, 'id' => $entry->id, 'status' => $entry->getStatus()])
        ->and($element['details'])->toBe(['company' => 'Analytical Engines', 'pin' => '•••••••••••••••••••••'])
        ->and(json_encode($element))->not->toContain('hunter2')
        ->and(json_encode($element))->not->toContain('$2y$');
});

it('leaves related elements out of field values when the user can’t view them', function(): void {
    $form = mcpSubmissionForm();
    $entry = Entry::find()->status(null)->slug('formie-seed-entry')->one();
    $submission = formie()->submission($form)->with(['name' => 'Grace', 'related' => [$entry->id]])->save();
    $user = mcpFormUser([$form, Permissions::PERM_VIEW_SUBMISSIONS]);

    expect(Craft::$app->getElements()->canView($entry, $user))->toBeFalse();

    $element = Mcp::as($user, fn() => mcpElements()->get('formie-submissions', id: $submission->id)['element']);

    expect($element['name'])->toBe('Grace')
        ->and($element['related'])->toBe([]);
});

it('lists only submissions on forms the user can view, with values only when asked for', function(bool $stdio): void {
    $allowed = mcpSubmissionForm();
    $denied = mcpSubmissionForm();
    $mine = [];

    for ($i = 0; $i < 2; $i++) {
        $mine[] = formie()->submission($allowed)->with(['name' => "Allowed {$i}"])->save()->id;
        formie()->submission($denied)->with(['name' => "Denied {$i}"])->save();
    }

    $user = mcpFormUser([$allowed, Permissions::PERM_VIEW_SUBMISSIONS]);
    $list = fn(array $criteria, ?array $fields = []) => Mcp::as($user, fn() => mcpElements()->list(Mcp::context('elements_list', ['fields' => $fields]), 'formie-submissions', $criteria, $fields)->structuredContent, $stdio);

    $page = $list(['formId' => [$allowed->id, $denied->id], 'limit' => 1, 'offset' => 1]);

    expect(array_column($page['elements'], 'id'))->toBe([$mine[1]])
        ->and($page['nextOffset'])->toBeNull()
        ->and($page['elements'][0])->not->toHaveKey('name');

    // Craft's list filters by permission after paging, so the denied form's submissions must not be paged at all.
    expect($list(['formId' => $denied->id])['elements'])->toBe([])
        ->and($list(['formId' => $denied->id, 'limit' => 1])['nextOffset'])->toBeNull();

    $withValues = $list(['formId' => $allowed->id], null);

    expect(array_column($withValues['elements'], 'name'))->toBe(['Allowed 0', 'Allowed 1']);

    $onlyEmail = $list(['formId' => $allowed->id], ['email']);

    expect($onlyEmail['elements'][0])->toHaveKey('email')
        ->not->toHaveKey('name');
})->with(['http' => false, 'stdio' => true]);

it('lists spam only when asked for, like the submissions index', function(): void {
    $form = mcpSubmissionForm();
    $genuine = formie()->submission($form)->with(['name' => 'Genuine'])->save();
    $spam = formie()->submission($form)->with(['name' => 'Spam'])->save();
    $spam->isSpam = true;
    expect(Craft::$app->getElements()->saveElement($spam))->toBeTrue();

    $ids = fn(array $criteria) => Mcp::as($this->admin, fn() => array_column(mcpElements()->list(Mcp::context('elements_list'), 'formie-submissions', ['formId' => $form->id, ...$criteria])->structuredContent['elements'], 'id'));

    expect($ids([]))->toBe([$genuine->id])
        ->and($ids(['isSpam' => true]))->toBe([$spam->id])
        ->and($ids(['isSpam' => null]))->toBe([$genuine->id, $spam->id]);
});

it('hides submissions from users who can’t view them', function(): void {
    $form = mcpSubmissionForm();
    $submission = formie()->submission($form)->with(['name' => 'Private'])->save();
    $user = mcpFormUser([$form, Permissions::PERM_VIEW_FORMS]);

    Mcp::as($user, fn() => mcpElements()->get('formie-submissions', id: $submission->id));
})->throws(ToolCallException::class, 'not found');

it('marks submissions as spam and not spam without dispatching anything', function(): void {
    $form = mcpSubmissionForm();
    $submission = formie()->submission($form)->with(['name' => 'Maybe spam'])->save();
    $user = mcpFormUser([$form, Permissions::PERM_VIEW_SUBMISSIONS], [$form, Permissions::PERM_SAVE_SUBMISSIONS]);
    $queued = Craft::$app->getQueue()->getTotalJobs();
    $dispatches = fn() => (new Query())->from('{{%formie_submission_dispatches}}')->where(['submissionId' => $submission->id])->count();
    $before = $dispatches();

    $spam = Mcp::as($user, fn() => mcpElements()->update('formie-submissions', id: $submission->id, attributes: ['isSpam' => true]));

    expect($spam['element']['isSpam'])->toBeTrue()
        ->and(Submission::find()->id($submission->id)->isSpam(true)->exists())->toBeTrue();

    $ham = Mcp::as($user, fn() => mcpElements()->update('formie-submissions', id: $submission->id, attributes: ['isSpam' => false]));

    expect($ham['element']['isSpam'])->toBeFalse()
        ->and($ham['element']['name'])->toBe('Maybe spam')
        ->and(Submission::find()->id($submission->id)->isSpam(false)->exists())->toBeTrue()
        ->and($dispatches())->toBe($before)
        ->and(Craft::$app->getQueue()->getTotalJobs())->toBe($queued);
});

it('refuses spam changes without save permission, and any change to field values', function(): void {
    $form = mcpSubmissionForm();
    $submission = formie()->submission($form)->with(['name' => 'Original'])->save();
    $viewer = mcpFormUser([$form, Permissions::PERM_VIEW_SUBMISSIONS]);
    $editor = mcpFormUser([$form, Permissions::PERM_VIEW_SUBMISSIONS], [$form, Permissions::PERM_SAVE_SUBMISSIONS]);

    expect(fn() => Mcp::as($viewer, fn() => mcpElements()->update('formie-submissions', id: $submission->id, attributes: ['isSpam' => true])))
        ->toThrow(ToolCallException::class, 'not authorized');

    expect(fn() => Mcp::as($editor, fn() => mcpElements()->update('formie-submissions', id: $submission->id, fields: ['name' => 'Changed'])))
        ->toThrow(ToolCallException::class, 'can’t be changed');

    expect(fn() => Mcp::as($editor, fn() => mcpElements()->update('formie-submissions', id: $submission->id, attributes: ['title' => 'Changed'])))
        ->toThrow(ToolCallException::class, 'Invalid attributes');

    expect(fn() => Mcp::as($editor, fn() => mcpElements()->create('formie-submissions', ['formId' => $form->id])))
        ->toThrow(ToolCallException::class, 'not supported');

    $reloaded = Submission::find()->id($submission->id)->one();

    expect($reloaded->isSpam)->toBeFalse()
        ->and($reloaded->getFieldValue('name'))->toBe('Original');
});

it('deletes and restores submissions, including spam, following delete and save permissions', function(): void {
    $form = mcpSubmissionForm();
    $submission = formie()->submission($form)->with(['name' => 'Spammy'])->save();
    $submission->isSpam = true;
    expect(Craft::$app->getElements()->saveElement($submission))->toBeTrue();

    $viewer = mcpFormUser([$form, Permissions::PERM_VIEW_SUBMISSIONS]);
    $deleter = mcpFormUser([$form, Permissions::PERM_VIEW_SUBMISSIONS], [$form, Permissions::PERM_DELETE_SUBMISSIONS]);
    $editor = mcpFormUser([$form, Permissions::PERM_VIEW_SUBMISSIONS], [$form, Permissions::PERM_SAVE_SUBMISSIONS]);

    expect(fn() => Mcp::as($viewer, fn() => mcpElements()->delete('formie-submissions', id: $submission->id)))
        ->toThrow(ToolCallException::class, 'not found');

    expect(Mcp::as($deleter, fn() => mcpElements()->delete('formie-submissions', id: $submission->id)))->toBe(['deleted' => true])
        ->and(Submission::find()->id($submission->id)->status(null)->exists())->toBeFalse();

    expect(fn() => Mcp::as($deleter, fn() => mcpElements()->restore('formie-submissions', id: $submission->id)))
        ->toThrow(ToolCallException::class, 'not found');

    expect(Mcp::as($editor, fn() => mcpElements()->restore('formie-submissions', id: $submission->id)))->toBe(['restored' => true])
        ->and(Submission::find()->id($submission->id)->status(null)->one()?->isSpam)->toBeTrue();
});

it('reads forms without allowing changes to them', function(): void {
    $form = mcpSubmissionForm();
    $other = mcpSubmissionForm();
    $manager = mcpFormUser([$form, Permissions::PERM_MANAGE_FORMS], [$other, Permissions::PERM_MANAGE_FORMS]);
    $viewer = mcpFormUser([$form, Permissions::PERM_VIEW_FORMS]);

    $element = Mcp::as($viewer, fn() => mcpElements()->get('formie-forms', id: $form->id)['element']);

    expect($element)->toMatchArray(['id' => $form->id, 'handle' => $form->handle])
        ->and(array_column($element['formFields'], 'handle'))->toBe(['name', 'email', 'secret', 'signature', 'related', 'details'])
        ->and(array_column($element['formFields'][5]['fields'], 'handle'))->toBe(['company', 'pin']);

    $listed = Mcp::as($viewer, fn() => mcpElements()->list(Mcp::context('elements_list'), 'formie-forms', ['id' => [$form->id, $other->id], 'limit' => 1])->structuredContent);

    expect(array_column($listed['elements'], 'id'))->toBe([$form->id])
        ->and($listed['nextOffset'])->toBeNull();

    expect(fn() => Mcp::as($viewer, fn() => mcpElements()->get('formie-forms', id: $other->id)))->toThrow(ToolCallException::class, 'not found');

    foreach ([
        fn() => mcpElements()->update('formie-forms', id: $form->id),
        fn() => mcpElements()->validate('formie-forms', id: $form->id, attributes: [], fields: ['anything' => 'value']),
        fn() => mcpElements()->fieldSchema('formie-forms', id: $form->id),
        fn() => mcpElements()->create('formie-forms', ['title' => 'New']),
        fn() => mcpElements()->delete('formie-forms', id: $form->id),
        fn() => mcpElements()->duplicate('formie-forms', id: $form->id),
    ] as $call) {
        expect(fn() => Mcp::as($manager, $call))->toThrow(ToolCallException::class);
    }

    expect(Form::find()->id($form->id)->status(null)->exists())->toBeTrue();

    // A trashed form stays trashed. Other users can't see it over MCP, and admins are refused.
    expect(Craft::$app->getElements()->deleteElement($other))->toBeTrue();
    expect(fn() => Mcp::as($manager, fn() => mcpElements()->restore('formie-forms', id: $other->id)))->toThrow(ToolCallException::class, 'not found');
    expect(fn() => Mcp::as($this->admin, fn() => mcpElements()->restore('formie-forms', id: $other->id)))->toThrow(ToolCallException::class, 'read-only');
    expect(Form::find()->id($other->id)->status(null)->trashed(true)->exists())->toBeTrue();
});

it('offers only reads to read-only connections and nothing to the public server', function(): void {
    $mcp = Craft::$app->get('mcp');
    $original = $mcp->tokenScopes;
    $discovery = new CapabilityDiscovery(Craft::$app->getConfig()->getGeneral(), $mcp->getCapabilityRegistry());
    $formieTools = ['formie_forms_list', 'formie_submissions_summary', 'formie_spam_triage'];
    // Craft's own tools come from scanning its capabilities folder, as its server does.
    $craftTools = dirname((new ReflectionClass(Elements::class))->getFileName());
    $tools = fn() => $discovery->discover($craftTools, ['.'])->getTools();

    Craft::$app->getUser()->setIdentity($this->admin);

    try {
        $mcp->tokenScopes = [McpService::SCOPE_READ];

        expect($tools())->toHaveKeys([...$formieTools, 'elements_get', 'elements_list'])
            ->not->toHaveKeys(['elements_update', 'elements_delete', 'elements_restore']);

        $mcp->tokenScopes = [McpService::SCOPE_WRITE];

        expect($tools())->toHaveKeys(['elements_update', 'elements_delete', 'elements_restore']);

        $public = $discovery->discoverPublic(CRAFT_BASE_PATH, [])->getTools();

        foreach ($formieTools as $name) {
            expect($public)->not->toHaveKey($name);
        }
    } finally {
        $mcp->tokenScopes = $original;
        Craft::$app->getUser()->setIdentity(null);
    }
});
