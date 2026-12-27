<?php
namespace verbb\formie\gql\types;

use craft\gql\base\ObjectType;
use craft\gql\GqlEntityRegistry;

use GraphQL\Type\Definition\Type;

class ClientSessionType extends ObjectType
{
    // Static Methods
    // =========================================================================

    public static function getName(): string
    {
        return 'FormieClientSessionType';
    }

    public static function getType()
    {
        return GqlEntityRegistry::getEntity(self::getName()) ?: GqlEntityRegistry::createEntity(self::getName(), new self([
            'name' => self::getName(),
            'fields' => [
                'version' => ['name' => 'version', 'type' => Type::int()],
                'id' => [
                    'name' => 'id',
                    'type' => Type::nonNull(Type::string()),
                ],
                'currentPageId' => [
                    'name' => 'currentPageId',
                    'type' => Type::nonNull(Type::string()),
                ],
                'tokens' => [
                    'name' => 'tokens',
                    'type' => ArrayType::getType(),
                ],
                'typedTokens' => [
                    'name' => 'typedTokens',
                    'type' => ClientSessionTokensType::getType(),
                    'description' => 'The same values as `tokens`, as fields that can be selected one at a time.',
                    'resolve' => fn(mixed $source) => is_array($source) ? ($source['tokens'] ?? null) : ($source->tokens ?? null),
                ],
                'continuation' => [
                    'name' => 'continuation',
                    'type' => ArrayType::getType(),
                ],
            ],
        ]));
    }
}
