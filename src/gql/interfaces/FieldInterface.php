<?php
namespace verbb\formie\gql\interfaces;

use verbb\formie\Formie;
use verbb\formie\fields\Table;
use verbb\formie\gql\types\generators\FieldAttributeGenerator;
use verbb\formie\gql\types\generators\FieldGenerator;
use verbb\formie\gql\types\Json as JsonType;
use verbb\formie\helpers\Gql as FormieGql;

use Craft;
use craft\gql\base\InterfaceType as BaseInterfaceType;
use craft\gql\GqlEntityRegistry;

use GraphQL\Type\Definition\InterfaceType;
use GraphQL\Type\Definition\Type;

class FieldInterface extends BaseInterfaceType
{
    // Static Methods
    // =========================================================================

    public static function getTypeGenerator(): string
    {
        return FieldGenerator::class;
    }

    public static function getType($fields = null): Type
    {
        if ($type = GqlEntityRegistry::getEntity(self::getName())) {
            return $type;
        }

        $type = GqlEntityRegistry::createEntity(self::getName(), new InterfaceType([
            'name' => static::getName(),
            'fields' => self::class . '::getFieldDefinitions',
            'description' => 'This is the interface implemented by all fields.',
            'resolveType' => function($value) {
                return $value->getGqlTypeName();
            },
        ]));

        FieldGenerator::generateTypes();

        return $type;
    }

    public static function getName(): string
    {
        return 'FieldInterface';
    }

    public static function getFieldDefinitions(): array
    {
        return Craft::$app->getGql()->prepareFieldDefinitions(array_merge(parent::getFieldDefinitions(), [
            'label' => [
                'name' => 'label',
                'type' => Type::string(),
                'description' => 'The field’s label.',
            ],
            'handle' => [
                'name' => 'handle',
                'type' => Type::string(),
                'description' => 'The field’s handle.',
            ],
            'reference' => [
                'name' => 'reference',
                'type' => Type::string(),
                'description' => 'The field’s reference, which conditions, calculations and other settings use to name it in `{field:…}` tokens.',
            ],
            'instructions' => [
                'name' => 'instructions',
                'type' => Type::string(),
                'description' => 'The field’s instructions, as plain text.',
                'resolve' => function($field) {
                    return $field->instructions->isEmpty()
                        ? null
                        : $field->instructions->toPlainText();
                },
            ],
            'instructionsHtml' => [
                'name' => 'instructionsHtml',
                'type' => Type::string(),
                'description' => 'The field’s instructions, as HTML.',
                'resolve' => function($field) {
                    return $field->instructions->isEmpty()
                        ? null
                        : $field->instructions->toHtml(null, true);
                },
            ],
            'instructionsJson' => [
                'name' => 'instructionsJson',
                'type' => JsonType::getType(),
                'description' => 'The field’s instructions as stored rich-text JSON (`type: doc`).',
                'resolve' => static fn($field) => FormieGql::resolveRichTextJson($field->instructions),
            ],
            'required' => [
                'name' => 'required',
                'type' => Type::boolean(),
                'description' => 'Whether the field is required.',
            ],
            'enabled' => [
                'name' => 'enabled',
                'type' => Type::boolean(),
                'description' => 'Whether the field is enabled.',
            ],
            'type' => [
                'name' => 'type',
                'type' => Type::string(),
                'description' => 'The field’s type.',
                'resolve' => function($field) {
                    return get_class($field);
                },
            ],
            'displayName' => [
                'name' => 'displayName',
                'type' => Type::string(),
                'description' => 'The field’s display name (last portion of the class).',
                'resolve' => function($field) {
                    $classNameParts = explode('\\', get_class($field));

                    return array_pop($classNameParts);
                },
            ],
            'typeName' => [
                'name' => 'typeName',
                'type' => Type::string(),
                'description' => 'The field’s full GQL type.',
                'resolve' => function($field) {
                    return $field->getGqlTypeName();
                },
            ],
            'inputTypeName' => [
                'name' => 'inputTypeName',
                'type' => Type::string(),
                'description' => 'The field’s full GQL input type. Useful for mutations.',
                'resolve' => function($field) {
                    $inputType = Formie::$plugin->getFields()->getFieldContentGqlMutationArgumentType($field);

                    // A list type has no name of its own.
                    if ($field instanceof Table) {
                        return (string)$inputType;
                    }

                    if (is_string($inputType)) {
                        return $inputType;
                    }

                    if (is_array($inputType)) {
                        return $inputType['type'];
                    }

                    return $inputType;
                },
            ],
            'matchField' => [
                'name' => 'matchField',
                'type' => Type::string(),
                'description' => 'The field handle for another field that this value should match exactly.',
            ],
            'placeholder' => [
                'name' => 'placeholder',
                'type' => Type::string(),
                'description' => 'The field’s placeholder.',
            ],
            'defaultValue' => [
                'name' => 'defaultValue',
                'type' => Type::string(),
                'description' => 'The field’s default value as a string. Some fields have different fields for their default value.',
            ],
            'emailFieldSummaryValue' => [
                'name' => 'emailFieldSummaryValue',
                'type' => Type::string(),
                'description' => 'The field value to use for email field summaries.',
            ],
            'emailValue' => [
                'name' => 'emailValue',
                'type' => Type::string(),
                'description' => 'Deprecated alias for the field value used in email field summaries.',
                'deprecationReason' => 'Use `emailFieldSummaryValue` instead.',
                'resolve' => static fn($field): ?string => $field->emailFieldSummaryValue,
            ],
            'prefillQueryParam' => ['name' => 'prefillQueryParam', 'type' => Type::string()],
            'prePopulate' => [
                'deprecationReason' => 'Use prefillQueryParam.',
                'name' => 'prePopulate',
                'type' => Type::string(),
                'description' => 'The query-string parameter name used to prefill the field’s initial value.',
            ],
            'errorMessage' => [
                'name' => 'errorMessage',
                'type' => Type::string(),
                'description' => 'The field’s error message.',
            ],
            'labelPosition' => [
                'name' => 'labelPosition',
                'type' => Type::string(),
                'description' => 'The field’s label position. This will be a `verbb\formie\positions` class name.',
            ],
            'instructionsPosition' => [
                'name' => 'instructionsPosition',
                'type' => Type::string(),
                'description' => 'The field’s instructions position. This will be a `verbb\formie\positions` class name.',
            ],
            'errorMessagePosition' => [
                'name' => 'errorMessagePosition',
                'type' => Type::string(),
                'description' => 'The field’s validation error position. This will be a `verbb\formie\positions` class name.',
            ],
            'cssClasses' => [
                'name' => 'cssClasses',
                'type' => Type::string(),
                'description' => 'The field’s CSS classes.',
            ],
            'containerAttributes' => [
                'name' => 'containerAttributes',
                'type' => Type::listOf(FieldAttributeGenerator::generateType()),
                'description' => 'The field’s container attributes.',
            ],
            'inputAttributes' => [
                'name' => 'inputAttributes',
                'type' => Type::listOf(FieldAttributeGenerator::generateType()),
                'description' => 'The field’s input attributes.',
            ],
            'includeInEmailFieldSummaries' => [
                'name' => 'includeInEmailFieldSummaries',
                'type' => Type::boolean(),
                'description' => 'Whether the field should be included in email field summaries.',
            ],
            'includeInEmail' => [
                'name' => 'includeInEmail',
                'type' => Type::boolean(),
                'description' => 'Deprecated alias for whether the field should be included in email field summaries.',
                'deprecationReason' => 'Use `includeInEmailFieldSummaries` instead.',
                'resolve' => static fn($field): bool => (bool)$field->includeInEmailFieldSummaries,
            ],
            'enableConditions' => [
                'name' => 'enableConditions',
                'type' => Type::boolean(),
                'description' => 'Whether the field has conditions enabled.',
            ],
            'conditions' => [
                'name' => 'conditions',
                'type' => JsonType::getType(),
                'description' => 'The field’s conditions as a JSON string.',
            ],
            'enableContentEncryption' => [
                'name' => 'enableContentEncryption',
                'type' => Type::boolean(),
                'description' => 'Whether the field has content encryption enabled.',
            ],
            'visibility' => [
                'name' => 'visibility',
                'type' => Type::string(),
                'description' => 'The field’s visibility.',
            ],
        ]), self::getName());
    }
}
