<?php
namespace verbb\formie\base;

use verbb\formie\Formie;
use verbb\formie\compatibility\fields\FieldCompatibility;
use verbb\formie\events\ModifyFieldConfigEvent;
use verbb\formie\events\ModifyFieldSchemaEvent;
use verbb\formie\helpers\FileHelper;
use verbb\formie\helpers\SchemaHelper;

use Craft;
use craft\web\View;

trait FieldFormBuilderTrait
{
    // Public Methods
    // =========================================================================

    public function getFieldTypeConfig(bool $includeSchemaIndex = true): array
    {
        $compiledSchema = null;

        if ($includeSchemaIndex) {
            $compiledSchema = SchemaHelper::compileSchema($this->getFormBuilderSchema());
        }

        $preview = $this->getFormBuilderPreviewSchema();
        $newField = $this->getFormBuilderConfig();
        $configData = $this->getFieldTypeConfigData();

        $referenceValues = array_map(static fn($value): array => $value->toArray(), $this->referenceValues());
        $baseTypeDefinition = static::getFieldTypeDefinition();
        $config = array_merge($baseTypeDefinition, [
            'preview' => $preview,
            'hasLabel' => $this->hasLabel(),
            'hasConditions' => $this->hasConditions(),
            'conditionOperators' => $this->getConditionOperators(),
            'conditionValueType' => $this->getConditionValueType(),
            'isSynced' => $this->getIsSynced(),
            'labelPositions' => Formie::$plugin->getFields()->getLabelPositionsOptions($this),
            'instructionsPositions' => Formie::$plugin->getFields()->getInstructionsPositionsOptions($this),
            'errorMessagePositions' => Formie::$plugin->getFields()->getErrorMessagePositionsOptions($this),
            'referenceValues' => $referenceValues,

            // Load in the regular field data, but for a new field
            'newField' => $newField,

            // Add in any extra data the field settings require
            'data' => $configData,
        ]);

        if ($includeSchemaIndex) {
            $config['schemaIndex'] = $compiledSchema;
        } elseif (isset($config['data']['nestedLayoutBuilder']['editorSchemaByType'])) {
            unset($config['data']['nestedLayoutBuilder']['editorSchemaByType']);
        }

        return $config;
    }

    public function getFieldTypeListConfig(): array
    {
        return static::getFieldTypeDefinition();
    }

    public function getFieldTypePreviewConfig(): array
    {
        $preview = $this->getFormBuilderPreviewSchema();

        return [
            ...static::getFieldTypeDefinition(),
            'preview' => $preview,
            'hasLabel' => $this->hasLabel(),
        ];
    }

    public function getFieldTypeHydrationConfig(): array
    {
        $schemaIndex = SchemaHelper::compileSchema($this->getFormBuilderSchema());
        $configData = $this->getFieldTypeConfigData();

        return [
            'type' => get_class($this),
            'schemaIndex' => $schemaIndex,
            'data' => $configData,
        ];
    }

    public function getFormBuilderPreviewSchema(): array
    {
        $previewSchema = SchemaHelper::normalizePreviewSchema($this->defineFormBuilderPreviewSchema());

        if ($previewSchema !== []) {
            return $previewSchema;
        }

        $legacyPreview = trim($this->getFormBuilderPreviewHtml());

        if ($legacyPreview === '') {
            return [
                SchemaHelper::previewMessage(Craft::t('formie', 'Preview unavailable.')),
            ];
        }

        $isLegacyVueTemplate = $this->_isLegacyVuePreviewTemplate($legacyPreview);
        $deprecationMessage = $isLegacyVueTemplate
            ? 'Legacy Vue-based field preview templates are no longer supported in the form builder. Replace `getFormBuilderPreviewHtml()` with `defineFormBuilderPreviewSchema()`.'
            : 'Legacy field preview templates are no longer supported in the form builder. Replace `getFormBuilderPreviewHtml()` with `defineFormBuilderPreviewSchema()`.';

        Craft::$app->getDeprecator()->log(static::class . '::previewTemplate', $deprecationMessage);

        return [
            SchemaHelper::previewLegacyTemplateNotice([
                'message' => $isLegacyVueTemplate
                    ? Craft::t('formie', 'This field still uses a legacy Vue preview template. Replace it with `defineFormBuilderPreviewSchema()`.')
                    : Craft::t('formie', 'This field still uses a legacy template-string preview. Replace it with `defineFormBuilderPreviewSchema()`.'),
            ]),
        ];
    }

    public function getDefaultableSettingsSchema(): array
    {
        $names = $this->supportedDefaults();

        if ($names === []) {
            return [];
        }

        $tabSchemas = array_values(array_filter([
            FieldCompatibility::resolveSchema($this, 'defineFormBuilderGeneralSchema'),
            FieldCompatibility::resolveSchema($this, 'defineFormBuilderSettingsSchema'),
            FieldCompatibility::resolveSchema($this, 'defineFormBuilderValidationSchema'),
            FieldCompatibility::resolveSchema($this, 'defineFormBuilderAppearanceSchema'),
            FieldCompatibility::resolveSchema($this, 'defineFormBuilderAdvancedSchema'),
        ]));

        return SchemaHelper::extractSettingsSchema($tabSchemas, $names);
    }

    public function getSupportedDefaults(): array
    {
        return $this->supportedDefaults();
    }

    public function defineFormBuilderPreviewSchema(): array
    {
        return [];
    }

    public function getFormBuilderPreviewHtml(): string
    {
        return '';
    }

    public function getFieldTypeConfigData(): array
    {
        return [];
    }

    public function getPreviewTemplateHtml(string $templatePath): string
    {
        if (isset(self::$_previewTemplateCache[$templatePath])) {
            return self::$_previewTemplateCache[$templatePath];
        }

        $templateContents = FileHelper::readTemplateContents($templatePath, View::TEMPLATE_MODE_CP, __METHOD__);
        self::$_previewTemplateCache[$templatePath] = $templateContents ?? '';

        return self::$_previewTemplateCache[$templatePath];
    }

    public function getFormBuilderConfig(): array
    {
        $config = $this->getFormBuilderSettings();

        // Allow fields to modify the settings
        $config = $this->modifyFieldSettings($config);

        // Fire a 'modifyFieldConfig' event
        $event = new ModifyFieldConfigEvent([
            'config' => $config,
        ]);
        $this->trigger(self::EVENT_MODIFY_FIELD_CONFIG, $event);

        return $event->config;
    }

    public function getFormBuilderSettings(): array
    {
        $settings = $this->getSettings();
        $settings['id'] = $this->id;
        $settings['definitionId'] = $this->definitionId;
        $settings['definitionUid'] = $this->definitionUid;
        $settings['layoutId'] = $this->layoutId;
        $settings['pageId'] = $this->pageId;
        $settings['rowId'] = $this->rowId;
        $settings['isSynced'] = $this->getIsSynced();
        $settings['usageCount'] = max((int)($this->usageCount ?? 1), 1);
        $settings['label'] = $this->label;
        $settings['handle'] = $this->handle;
        $settings['reference'] = $this->reference;
        $settings['uid'] = $this->uid;
        $settings['type'] = get_class($this);

        // The picker only offers references, and a reference on a synced definition would only resolve in this form.
        if (!$this->getIsSynced() && ($matchField = $this->getMatchFieldBuilderValue())) {
            $settings['matchField'] = $matchField;
        }

        return $settings;
    }

    public function modifyFieldSettings(array $settings): array
    {
        return $settings;
    }

    public function getFormBuilderSchema(): array
    {
        $tabs = [
            [
                'handle' => 'general',
                'label' => Craft::t('formie', 'General'),
                'content' => FieldCompatibility::resolveSchema($this, 'defineFormBuilderGeneralSchema'),
            ],
            [
                'handle' => 'settings',
                'label' => Craft::t('formie', 'Settings'),
                'content' => FieldCompatibility::resolveSchema($this, 'defineFormBuilderSettingsSchema'),
            ],
            [
                'handle' => 'validation',
                'label' => Craft::t('formie', 'Validation'),
                'content' => FieldCompatibility::resolveSchema($this, 'defineFormBuilderValidationSchema'),
            ],
            [
                'handle' => 'appearance',
                'label' => Craft::t('formie', 'Appearance'),
                'content' => FieldCompatibility::resolveSchema($this, 'defineFormBuilderAppearanceSchema'),
            ],
            [
                'handle' => 'advanced',
                'label' => Craft::t('formie', 'Advanced'),
                'content' => $this->_injectCompatibleFieldTypeSchema(FieldCompatibility::resolveSchema($this, 'defineFormBuilderAdvancedSchema')),
            ],
            [
                'handle' => 'conditions',
                'label' => Craft::t('formie', 'Conditions'),
                'content' => FieldCompatibility::resolveSchema($this, 'defineFormBuilderConditionsSchema'),
            ],
        ];

        if (!$this->getIsBuilderField()) {
            foreach ($tabs as &$tab) {
                if (($tab['handle'] ?? null) === 'advanced') {
                    $tab['content'] = array_merge(
                        $tab['content'] ?? [],
                        SchemaHelper::builderGuidanceSettingsFields(),
                    );
                }
            }

            unset($tab);
        }

        // Filter out tabs with empty content
        $tabs = array_values(array_filter($tabs, function($tab) {
            return $tab['content'];
        }));

        $tabs = $this->modifyFormBuilderTabs($tabs);

        $tabs = array_map(function($tab) {
            if (isset($tab['content'])) {
                $tab['content'] = SchemaHelper::schemaNode($tab['content']);
            }

            return $tab;
        }, $tabs);

        // Fire a 'modifyFieldSchema' event
        $event = new ModifyFieldSchemaEvent([
            'tabs' => $tabs,
        ]);
        $this->trigger(self::EVENT_MODIFY_FIELD_SCHEMA, $event);

        $schema = SchemaHelper::normalizeSchema(SchemaHelper::modalTabs($event->tabs));

        return SchemaHelper::applyTranslatableToSchema($schema, static::translatableProperties());
    }

    public function defineFormBuilderGeneralSchema(): array
    {
        return FieldCompatibility::resolveLegacySchema($this, 'defineGeneralSchema', 'defineFormBuilderGeneralSchema');
    }

    public function defineFormBuilderSettingsSchema(): array
    {
        return FieldCompatibility::resolveLegacySchema($this, 'defineSettingsSchema', 'defineFormBuilderSettingsSchema');
    }

    public function defineFormBuilderValidationSchema(): array
    {
        return FieldCompatibility::resolveLegacySchema($this, 'defineValidationSchema', 'defineFormBuilderValidationSchema');
    }

    public function defineFormBuilderAppearanceSchema(): array
    {
        return FieldCompatibility::resolveLegacySchema($this, 'defineAppearanceSchema', 'defineFormBuilderAppearanceSchema');
    }

    public function defineFormBuilderAdvancedSchema(): array
    {
        return FieldCompatibility::resolveLegacySchema($this, 'defineAdvancedSchema', 'defineFormBuilderAdvancedSchema');
    }

    public function defineFormBuilderConditionsSchema(): array
    {
        return FieldCompatibility::resolveLegacySchema($this, 'defineConditionsSchema', 'defineFormBuilderConditionsSchema');
    }


    // Protected Methods
    // =========================================================================

    protected function supportedDefaults(): array
    {
        return [];
    }

    /**
     * Hook for field-specific tab meta (e.g. tab-level `if` when every field in a
     * tab is gated by the same condition). Prefer this over runtime “empty tab”
     * scanning — SchemaItem already evaluates `if` cheaply on store updates.
     */
    protected function modifyFormBuilderTabs(array $tabs): array
    {
        return $tabs;
    }


    // Private Methods
    // =========================================================================

    private function _injectCompatibleFieldTypeSchema(array $schema): array
    {
        $fieldTypeSchema = $this->_getCompatibleFieldTypeSchema();

        if (!$fieldTypeSchema) {
            return $schema;
        }

        foreach ($schema as $index => $node) {
            if (($node['name'] ?? null) === 'handle') {
                array_splice($schema, $index + 1, 0, [$fieldTypeSchema]);

                return $schema;
            }
        }

        return array_merge($schema, [$fieldTypeSchema]);
    }

    private function _getCompatibleFieldTypeSchema(): ?array
    {
        // Child/sub-fields keep a fixed type (Name First, Address Line 1, …).
        // Changing type under a parent would break layout identity and submission data.
        if ($this instanceof ChildFieldInterface) {
            return null;
        }

        // Changing type is another way to choose one, so leave out types turned off in the field palette.
        $compatibleFieldTypes = array_filter(static::compatibleFieldTypes(), static function(string $fieldType): bool {
            return Formie::$plugin->getFieldPalette()->isFieldClassEnabled($fieldType);
        });

        $fieldTypes = array_values(array_unique(array_filter(array_merge([
            static::class,
        ], $compatibleFieldTypes))));

        if (count($fieldTypes) <= 1) {
            return null;
        }

        return SchemaHelper::selectField([
            'label' => Craft::t('formie', 'Field Type'),
            'instructions' => Craft::t('formie', 'Only compatible simple text fields are shown. Existing submissions are not rewritten when this changes.'),
            'warning' => Craft::t('formie', 'Changing this may cause previous submission values to display, validate, or export differently.'),
            'name' => 'type',
            'if' => 'id && !isSynced',
            'options' => array_values(array_filter(array_map(static function(string $fieldType): ?array {
                if (!is_subclass_of($fieldType, Field::class)) {
                    return null;
                }

                return [
                    'label' => $fieldType::displayName(),
                    'value' => $fieldType,
                ];
            }, $fieldTypes))),
        ]);
    }

    private function _isLegacyVuePreviewTemplate(string $template): bool
    {
        return str_contains($template, '${ ')
            || str_contains($template, ':value')
            || str_contains($template, 'v-if')
            || str_contains($template, 'v-show')
            || str_contains($template, 'v-text')
            || str_contains($template, 'v-html')
            || str_contains($template, 'v-model')
            || str_contains($template, 'v-for')
            || str_contains($template, 'v-bind:')
            || str_contains($template, 'field.settings.');
    }
}
