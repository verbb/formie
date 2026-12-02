<?php

declare(strict_types=1);

use craft\db\Query;
use craft\errors\GqlException;
use craft\helpers\Json;
use craft\helpers\StringHelper;
use craft\models\GqlSchema;
use craft\web\View;
use Tests\Support\WebRequestTestHelper;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\fields\Date;
use verbb\formie\fields\Table;
use verbb\formie\Formie;
use verbb\formie\models\FormSubmitRequest;

function tableWallClockColumns(): array
{
    return [
        'col1' => ['heading' => 'Day', 'handle' => 'day', 'type' => 'date'],
        'col2' => ['heading' => 'Starts', 'handle' => 'starts', 'type' => 'time'],
    ];
}

function tableWallClockInZone(string $timeZone, callable $callback): mixed
{
    $original = Craft::$app->getTimeZone();
    Craft::$app->setTimeZone($timeZone);

    try {
        return $callback();
    } finally {
        Craft::$app->setTimeZone($original);
    }
}

function tableWallClockStored(int $submissionId): array
{
    $content = Json::decodeIfJson((new Query())->select('content')->from('{{%formie_submissions}}')->where(['id' => $submissionId])->scalar());

    return array_values(array_filter(is_array($content) ? $content : [], 'is_array'))[0][0] ?? [];
}

it('stores Table date and time cells as entered outside UTC', function(string $timeZone, string $path): void {
    tableWallClockInZone($timeZone, function() use ($timeZone, $path): void {
        $form = formie()->form(['title' => 'Table Wall Clock'])->tableField('times', ['columns' => tableWallClockColumns()])->create();
        $field = $form->getFieldByHandle('times');
        $row = match ($path) {
            'server-rendered post' => ['col1' => ['date' => '2026-11-26'], 'col2' => ['time' => '09:30']],
            'client-rendered post' => ['col1' => '2026-11-26', 'col2' => '09:30'],
            'client-rendered edit' => ['col1' => '2026-11-26', 'col2' => '09:30:00'],
            'PHP DateTime in the site zone' => ['col1' => new DateTime('2026-11-26 00:00', new DateTimeZone($timeZone)), 'col2' => new DateTime('2026-11-26 09:30', new DateTimeZone($timeZone))],
            'ISO strings with offsets' => ['col1' => '2026-11-26T00:00:00+11:00', 'col2' => '2026-11-26T09:30:00-05:00'],
            'time with AM or PM' => ['col1' => '2026-11-26', 'col2' => '9:30 AM'],
        };

        $stored = Json::decodeIfJson($field->serializeValueForDb($field->normalizeValueFromRequest([$row], null)));
        $reloaded = $field->normalizeValue($stored, null);

        expect($stored[0]['col1'])->toBe('2026-11-26 00:00:00')
            ->and($stored[0]['col2'])->toEndWith(' 09:30:00')
            ->and($field->getValueAsJson($reloaded, null))->toBe([['day' => '2026-11-26', 'starts' => '09:30:00']]);
    });
})->with(['Australia/Melbourne', 'America/New_York'])->with([
    'server-rendered post',
    'client-rendered post',
    'client-rendered edit',
    'PHP DateTime in the site zone',
    'ISO strings with offsets',
    'time with AM or PM',
]);

it('stores a client-rendered Table time as entered outside UTC', function(): void {
    $form = formie()->form(['title' => 'Table Wall Clock Client'])->tableField('times', ['columns' => tableWallClockColumns()])->create();

    $result = withSubmissionGuardsPostContext(fn() => tableWallClockInZone('Australia/Melbourne', function() use ($form) {
        $initial = Formie::$plugin->getFormSessions()->issueInitialSession($form)->toArrayRecursive();

        return runClientSubmission(new FormSubmitRequest([
            'handle' => $form->handle,
            'action' => 'submit',
            'session' => $initial,
            'values' => ['times' => [['col1' => '2026-11-26', 'col2' => '09:30']]],
        ]));
    }));

    expect($result->httpStatus)->toBe(200);

    $submission = Submission::find()->formId($form->id)->status(null)->isIncomplete(null)->isSpam(null)->one();
    $stored = tableWallClockStored((int)$submission->id);

    expect($stored['col1'] ?? null)->toBe('2026-11-26 00:00:00')
        ->and($stored['col2'] ?? null)->toEndWith(' 09:30:00');
});

function tableWallClockMutation(Form $form, string $query, array $variables = []): array
{
    $gql = Craft::$app->getGql();
    $previous = null;

    try {
        $previous = $gql->getActiveSchema();
    } catch (GqlException) {
    }

    $schema = new GqlSchema([
        'name' => 'Table wall clock mutation',
        'uid' => StringHelper::UUID(),
        'scope' => ["formieForms.{$form->uid}:read", "formieSubmissions.{$form->uid}:read", "formieSubmissions.{$form->uid}:create", "formieSubmissions.{$form->uid}:save"],
    ]);

    $gql->flushCaches();
    $gql->setActiveSchema($schema);

    try {
        return $gql->executeQuery($schema, $query, $variables);
    } finally {
        $gql->flushCaches();
        $gql->setActiveSchema($previous);
    }
}

it('stores Table date and time cells as sent through GraphQL mutations', function(string $timeZone, string $mutation, string $starts): void {
    $form = Form::find()->id(formie()->form(['title' => 'Table Wall Clock Gql'])->tableField('times', ['columns' => tableWallClockColumns()])->create()->id)->one();
    $name = match ($mutation) {
        'generic' => 'saveSubmission',
        default => 'save_' . $form->handle . '_Submission',
    };
    $query = match ($mutation) {
        'literal' => 'mutation { ' . $name . '(times: [{ day: "2026-11-26", starts: ' . json_encode($starts) . ' }]) { id } }',
        'variable' => 'mutation ($times: [' . $form->handle . '_times_TableRowInput]) { ' . $name . '(times: $times) { id } }',
        'generic' => 'mutation { saveSubmission(formHandle: "' . $form->handle . '", fields: { times: [{ day: "2026-11-26", starts: ' . json_encode($starts) . ' }] }) { id } }',
    };

    $result = tableWallClockInZone($timeZone, fn() => tableWallClockMutation($form, $query, $mutation === 'variable' ? ['times' => [['day' => '2026-11-26', 'starts' => $starts]]] : []));

    expect($result['errors'] ?? [])->toBe([]);

    $stored = tableWallClockStored((int)$result['data'][$name]['id']);

    expect($stored['col1'] ?? null)->toBe('2026-11-26 00:00:00')
        ->and($stored['col2'] ?? null)->toEndWith(' 09:30:00');
})->with(['Australia/Melbourne', 'America/New_York'])->with(['literal', 'variable', 'generic'])->with([
    'time only' => '09:30',
    'with the site offset' => '2026-11-26T09:30:00+11:00',
    'with another offset' => '2026-11-26T09:30:00-05:00',
    'as returned by GraphQL' => '2026-11-26T09:30:00+00:00',
]);

it('stores Table cells in groups and repeater rows as sent through GraphQL mutations', function(string $timeZone): void {
    $table = ['type' => Table::class, 'handle' => 'times', 'label' => 'Times', 'columns' => tableWallClockColumns()];
    $form = Form::find()->id(formie()->form(['title' => 'Table Wall Clock Nested'])
        ->groupField('details', ['rows' => [['fields' => [$table]]]])
        ->repeaterField('visits', ['rows' => [['fields' => [$table, ['type' => Date::class, 'handle' => 'visitDate', 'label' => 'Visit date', 'displayType' => 'calendar']]]]])
        ->create()->id)->one();
    $name = 'save_' . $form->handle . '_Submission';
    // GraphQL accepts a single repeater row in place of a list.
    $query = 'mutation { ' . $name . '(details: { times: [{ day: "2026-11-26", starts: "2026-11-26T09:30:00-05:00" }] }, visits: { rows: { visitDate: "2026-11-18 20:00:00", times: { day: "2026-11-27", starts: "2026-11-27T10:15:00+00:00" } } }) { id } }';

    $result = tableWallClockInZone($timeZone, fn() => tableWallClockMutation($form, $query));

    expect($result['errors'] ?? [])->toBe([]);

    $submission = Submission::find()->id((int)$result['data'][$name]['id'])->status(null)->one();
    $groupRow = $submission->getFieldValue('details')['times'][0];
    $visit = $submission->getFieldValue('visits')[0];
    $visitRow = $visit['times'][0];

    expect($groupRow['col1']->format('Y-m-d'))->toBe('2026-11-26')
        ->and($groupRow['col2']->format('H:i'))->toBe('09:30')
        ->and($visitRow['col1']->format('Y-m-d'))->toBe('2026-11-27')
        ->and($visitRow['col2']->format('H:i'))->toBe('10:15')
        ->and($visit['visitDate']->toArray())->toBe(['year' => '2026', 'month' => '11', 'day' => '18', 'hour' => '20', 'minute' => '0', 'second' => '0']);
})->with(['Australia/Melbourne', 'America/New_York']);

it('keeps Table date and time cells unchanged when the CP submission editor saves them', function(string $timeZone, string $date = '2026-11-26'): void {
    $original = Craft::$app->getTimeZone();
    $form = formie()->form(['title' => 'Table Wall Clock CP'])->tableField('times', ['columns' => tableWallClockColumns()])->create();
    $html = '';
    $stored = null;

    try {
        WebRequestTestHelper::withWebRequestContext(function() use ($form, $timeZone, $date, &$html, &$stored): void {
            Craft::$app->setTimeZone($timeZone);
            $field = $form->getFieldByHandle('times');
            $value = $field->normalizeValue([['col1' => $date . ' 00:00:00', 'col2' => $date . ' 09:30:00']], null);
            $view = Craft::$app->getView();
            $mode = $view->getTemplateMode();
            $view->setTemplateMode(View::TEMPLATE_MODE_CP);

            try {
                $html = (string)$field->getSubmissionHtml($value, null);
            } finally {
                $view->setTemplateMode($mode);
            }

            // Post back exactly what the editor shows, as saving the submission unchanged would.
            $posted = [];

            foreach (['col1' => 'date', 'col2' => 'time'] as $colId => $part) {
                foreach ([$part, 'timezone', 'locale'] as $key) {
                    $pattern = '/name="times\[0\]\[' . $colId . '\]\[' . $key . '\]"[^>]*value="([^"]*)"|value="([^"]*)"[^>]*name="times\[0\]\[' . $colId . '\]\[' . $key . '\]"/';

                    if (preg_match($pattern, $html, $match)) {
                        $posted[$colId][$key] = html_entity_decode($match[1] !== '' ? $match[1] : ($match[2] ?? ''));
                    }
                }
            }

            expect($posted['col1']['timezone'] ?? null)->toBe($timeZone)
                ->and($posted['col1']['date'] ?? null)->toBe(DateTime::createFromFormat('Y-m-d', $date)->format('n/j/Y'))
                // ICU puts a narrow no-break space before AM.
                ->and(str_replace(["\u{202F}", "\u{00A0}"], ' ', $posted['col2']['time'] ?? ''))->toBe('9:30 AM');

            $stored = Json::decodeIfJson($field->serializeValueForDb($field->normalizeValueFromRequest([$posted], null)));
        });
    } finally {
        Craft::$app->setTimeZone($original);
    }

    expect($stored[0]['col1'])->toBe($date . ' 00:00:00')
        ->and($stored[0]['col2'])->toEndWith(' 09:30:00');
})->with(['Australia/Melbourne', 'America/New_York', 'UTC']);

it('shows a Table time in a daylight-saving gap as entered in the CP submission editor', function(): void {
    $original = Craft::$app->getTimeZone();
    $form = formie()->form(['title' => 'Table Wall Clock CP Gap'])->tableField('times', ['columns' => tableWallClockColumns()])->create();
    $html = '';

    try {
        WebRequestTestHelper::withWebRequestContext(function() use ($form, &$html): void {
            // New York's clocks jump from 2:00 to 3:00 on 8 March 2026.
            Craft::$app->setTimeZone('America/New_York');
            $field = $form->getFieldByHandle('times');
            $value = $field->normalizeValue([['col1' => '2026-03-08 00:00:00', 'col2' => '2026-03-08 02:30:00']], null);
            $view = Craft::$app->getView();
            $mode = $view->getTemplateMode();
            $view->setTemplateMode(View::TEMPLATE_MODE_CP);

            try {
                $html = (string)$field->getSubmissionHtml($value, null);
            } finally {
                $view->setTemplateMode($mode);
            }
        });
    } finally {
        Craft::$app->setTimeZone($original);
    }

    preg_match('/name="times\[0\]\[col2\]\[time\]"[^>]*value="([^"]*)"|value="([^"]*)"[^>]*name="times\[0\]\[col2\]\[time\]"/', $html, $match);

    expect(str_replace(["\u{202F}", "\u{00A0}"], ' ', html_entity_decode(($match[1] ?? '') !== '' ? $match[1] : ($match[2] ?? ''))))->toBe('2:30 AM');
});
