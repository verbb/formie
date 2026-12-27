<?php

declare(strict_types=1);

use craft\models\GqlSchema;
use Tests\Support\WebRequestTestHelper;

// `session.tokens` is a JSON scalar, so its keys can't be selected or typed. `typedTokens` gives the same values as
// GraphQL fields.
it('returns the session tokens as typed fields alongside the tokens JSON', function(): void {
    $form = formie()->form()
        ->settings(['disableCaptchas' => true])
        ->singleLineTextField('visitorName', ['label' => 'Visitor name'])
        ->create();

    try {
        WebRequestTestHelper::withWebRequestContext(function() use ($form): void {
            $gql = Craft::$app->getGql();
            // The type registry is static but each app's service keeps its own field definitions, so types left by an
            // earlier test can clash with new ones.
            $gql->flushCaches();

            $schema = new GqlSchema(['name' => 'Typed session tokens', 'scope' => [
                'formieForms.' . $form->uid . ':read',
                'formieSubmissions.' . $form->uid . ':create',
            ]]);

            $loaded = $gql->executeQuery($schema, 'query($handle: String!) {
                formieClientForm(handle: $handle) {
                    session {
                        id version currentPageId tokens continuation
                        typedTokens { csrf { name value } request render uploadCreate captchas }
                    }
                }
            }', ['handle' => $form->handle]);

            expect($loaded)->not->toHaveKey('errors');

            $session = $loaded['data']['formieClientForm']['session'];
            $tokens = json_decode(json_encode($session['tokens']), true);
            $typed = $session['typedTokens'];

            expect($typed['csrf']['name'])->toBe(Craft::$app->getConfig()->getGeneral()->csrfTokenName)
                ->and($typed['csrf']['value'])->toBeString()->not->toBe('')
                ->and($typed['csrf'])->toBe($tokens['csrf'])
                ->and($typed['request'])->toBeString()->toBe($tokens['request'])
                ->and($typed['render'])->toBeString()->toBe($tokens['render'])
                ->and($typed['uploadCreate'])->toBe($tokens['uploadCreate'] ?? null);

            $csrfOnly = $gql->executeQuery($schema, 'query($handle: String!) {
                formieClientForm(handle: $handle) { session { typedTokens { csrf { value } } } }
            }', ['handle' => $form->handle]);

            expect($csrfOnly)->not->toHaveKey('errors')
                ->and($csrfOnly['data']['formieClientForm']['session']['typedTokens'])->toBe(['csrf' => ['value' => $typed['csrf']['value']]]);

            // A session sent back with typedTokens still in it, as a client passing the whole session would, still works.
            $refreshed = $gql->executeQuery($schema, 'mutation($input: FormieClientSessionRefreshInput!) {
                refreshFormieClientSession(input: $input) { typedTokens { request render } }
            }', ['input' => ['handle' => $form->handle, 'session' => $session]]);

            expect($refreshed)->not->toHaveKey('errors')
                ->and($refreshed['data']['refreshFormieClientSession']['typedTokens']['request'])->toBeString()->not->toBe('');
        }, ['method' => 'POST']);
    } finally {
        Craft::$app->getGql()->flushCaches();
        Craft::$app->getElements()->deleteElement($form, true);
    }
});
