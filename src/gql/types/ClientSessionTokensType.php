<?php
namespace verbb\formie\gql\types;

use craft\gql\base\ObjectType;
use craft\gql\GqlEntityRegistry;

use GraphQL\Type\Definition\Type;

class ClientSessionTokensType extends ObjectType
{
    // Static Methods
    // =========================================================================

    public static function getName(): string
    {
        return 'FormieClientSessionTokensType';
    }

    public static function getType()
    {
        return GqlEntityRegistry::getEntity(self::getName()) ?: GqlEntityRegistry::createEntity(self::getName(), new self([
            'name' => self::getName(),
            'fields' => [
                'csrf' => [
                    'name' => 'csrf',
                    'type' => CsrfTokenType::getType(),
                    'description' => 'The name and value of Craft’s CSRF token, when CSRF protection is on.',
                ],
                'request' => [
                    'name' => 'request',
                    'type' => Type::string(),
                    'description' => 'The token that guards against the same submission being sent twice.',
                ],
                'render' => [
                    'name' => 'render',
                    'type' => Type::string(),
                    'description' => 'The ID of this render of the form.',
                ],
                'uploadCreate' => [
                    'name' => 'uploadCreate',
                    'type' => Type::string(),
                    'description' => 'The token for staging file uploads, when the form has File Upload fields.',
                ],
                'captchas' => [
                    'name' => 'captchas',
                    'type' => ArrayType::getType(),
                    'description' => 'The data each enabled captcha needs, keyed by captcha handle.',
                ],
            ],
        ]));
    }
}
