<?php

declare(strict_types=1);

use verbb\formie\base\Integration;
use verbb\formie\integrations\helpdesk\Freshdesk;
use verbb\formie\integrations\helpdesk\Front;
use verbb\formie\integrations\helpdesk\Gorgias;
use verbb\formie\integrations\helpdesk\HelpScout;
use verbb\formie\integrations\helpdesk\Intercom;
use verbb\formie\integrations\helpdesk\LiveChat;
use verbb\formie\integrations\helpdesk\Zendesk;

function helpDeskSchemaNames(string $class): array
{
    $integration = new $class(['name' => 'Help Desk', 'handle' => 'helpDesk']);

    return array_column($integration->getFormSettingsSchema(formie()->form()->create()), 'name');
}

it('offers the Opt-In Field for help desk integrations', function (string $class): void {
    expect(helpDeskSchemaNames($class))->toContain('optInField');
})->with([Freshdesk::class, Front::class, Gorgias::class, HelpScout::class, Intercom::class, LiveChat::class, Zendesk::class]);

it('offers the Message that a help desk integration requires', function (string $class): void {
    $integration = new $class(['name' => 'Help Desk', 'handle' => 'helpDesk', 'enabled' => true]);
    $integration->setScenario(Integration::SCENARIO_FORM);
    $integration->validate(['message']);

    expect($integration->hasErrors('message'))->toBeTrue()
        ->and(helpDeskSchemaNames($class))->toContain('message');
})->with([Front::class, HelpScout::class, Intercom::class, LiveChat::class]);
