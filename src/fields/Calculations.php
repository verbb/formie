<?php
namespace verbb\formie\fields;

use verbb\formie\base\Field;
use verbb\formie\base\FieldInterface;
use verbb\formie\base\NestedField;
use verbb\formie\base\SingleNestedFieldInterface;
use verbb\formie\base\SubFieldInterface;
use verbb\formie\elements\Submission;
use verbb\formie\fields\data\MultiOptionsFieldData;
use verbb\formie\fields\data\OptionData;
use verbb\formie\gql\types\generators\FieldAttributeGenerator;
use verbb\formie\helpers\Html;
use verbb\formie\helpers\RichTextHelper;
use verbb\formie\helpers\SchemaHelper;
use verbb\formie\models\HtmlTag;

use Craft;
use craft\base\ElementInterface;
use craft\base\PreviewableFieldInterface;
use craft\helpers\Json;

use GraphQL\Type\Definition\Type;

use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use Symfony\Component\ExpressionLanguage\Node\BinaryNode;
use Symfony\Component\ExpressionLanguage\Node\ConstantNode;
use Symfony\Component\ExpressionLanguage\Node\NameNode;
use Symfony\Component\ExpressionLanguage\Node\Node;
use Symfony\Component\ExpressionLanguage\Node\UnaryNode;

use InvalidArgumentException;
use Stringable;
use Throwable;

class Calculations extends Field implements PreviewableFieldInterface
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('formie', 'Calculations');
    }

    public static function getSvgIconPath(): string
    {
        return 'formie/_formfields/calculations/icon.svg';
    }


    // Properties
    // =========================================================================

    public ?array $formula = [];
    public string $formatting = '';
    public string $prefix = '';
    public string $suffix = '';
    public int $decimals = 0;

    private ?array $_renderedFormula = null;


    // Public Methods
    // =========================================================================

    public function getPreviewInputHtml(): string
    {
        return Craft::$app->getView()->renderTemplate('formie/_formfields/calculations/preview', [
            'field' => $this,
        ]);
    }

    public function getFrontEndJsModules(): ?array
    {
        return [
            'src' => Craft::$app->getAssetManager()->getPublishedUrl('@verbb/formie/web/assets/frontend/dist/', true, 'js/fields/calculations.js'),
            'module' => 'FormieCalculations',
            'settings' => [
                'formula' => $this->getFormula(),
                'formatting' => $this->formatting,
                'prefix' => $this->prefix,
                'suffix' => $this->suffix,
                'decimals' => $this->decimals,
            ],
        ];
    }

    public function getFormula(): array
    {
        if ($this->_renderedFormula) {
            return $this->_renderedFormula;
        }

        // Take the tiptap-stored formula and turn it into something JS will understand.
        $formula = RichTextHelper::getHtmlContent($this->formula);

        // Grab all the variables used in the formula
        $variables = [];

        // Extract the field handles from a formula
        preg_match_all('/{field:(.*?[^}])}/m', $formula, $matches);

        // `$keys` will be `{field:handle}`, `$values` will be `handle`.
        $keys = $matches[0] ?? [];
        $values = $matches[1] ?? [];
        $handles = array_combine($keys, $values);

        // Go through each field and make sure to namespace it for DOM lookup
        foreach ($handles as $handle) {
            $newHandle = 'field_' . str_replace('.', '_', $handle);

            $variables[$newHandle] = $this->_getFieldVariable($handle);
        }

        // Replace `{field.handle.sub}` with `field_handle_sub` to save any potential collisions with keywords
        // and because some characters won't work well with the expressionLanguage parser. It's important not to
        // replace `.` characters outside of this string of course
        $formula = preg_replace_callback('/({.*?})/', function($matches) {
            $string = $matches[1] ?? '';

            return str_replace(['.', ':', '{', '}'], ['_', '_', '', ''], $string);
        }, $formula);

        return $this->_renderedFormula = [
            'formula' => $formula,
            'variables' => $variables,
        ];
    }

    /**
     * Works out this field's value from the submission, the same way the front-end script does. The browser posts its
     * own answer, so payment amounts use this instead. Returns null when the formula can't be evaluated.
     */
    public function getServerValue(Submission $submission, int $depth = 0): mixed
    {
        // Calculations can read other Calculations fields, so guard against loops
        if ($depth > 10) {
            return null;
        }

        $formula = $this->getFormula();

        if (!$formula['formula']) {
            return null;
        }

        $variables = [];

        foreach ($this->_getFieldPaths() as $fieldPath) {
            $variableKey = 'field_' . str_replace('.', '_', $fieldPath);
            $fieldType = $formula['variables'][$variableKey]['type'] ?? null;
            $value = $submission->getFieldValue($fieldPath);

            // The script sets a missing field's variable to an empty string
            $variables[$variableKey] = $fieldType ? $this->_getServerVariableValue($submission, $fieldPath, $fieldType, $value, $depth) : '';
        }

        // Match the script's `formatVariables()`: numeric strings become numbers
        if ($this->formatting === 'number') {
            foreach ($variables as $key => $value) {
                if (is_array($value)) {
                    $variables[$key] = array_map(fn($item) => $this->_toNumberIfNumeric($item), $value);
                } else {
                    $variables[$key] = $this->_toNumberIfNumeric($value);
                }
            }
        }

        try {
            // The script registers no functions, so don't offer PHP's `constant()` or `enum()` either
            $expressionLanguage = new class () extends ExpressionLanguage {
                protected function registerFunctions(): void
                {
                }
            };

            // Symfony parses the formula the same way as the script's port of it. Evaluate it with the script's rules,
            // where empty values count as 0 in arithmetic and `+` joins text, as PHP's operators would refuse or differ.
            $nodes = $expressionLanguage->parse($formula['formula'], array_keys($variables))->getNodes();
            $result = $this->_evaluateScriptNode($nodes, $variables);
        } catch (Throwable $e) {
            return null;
        }

        // Match the script's `formatValue()`
        if ($this->formatting === 'number') {
            if (is_array($result)) {
                $result = array_sum($result);
            }

            $result = $this->_toScriptNumber($result);

            if (!is_finite($result)) {
                return null;
            }

            return $this->prefix . $this->_toScriptFixed($result, $this->decimals ?: 0) . $this->suffix;
        }

        if (is_float($result) && !is_finite($result)) {
            return null;
        }

        return $result;
    }

    /**
     * Whether the server can work out the same answer as the script for this formula. That's plain arithmetic on fields
     * whose values read the same on both sides, none of them hidden by conditions. Other formulas (element, date or
     * multi-select fields, comparisons, functions, hidden fields) keep using the browser's answer, so forms that relied
     * on them keep working.
     */
    public function canVerifyServerValue(Submission $submission, int $depth = 0): bool
    {
        if ($depth > 10) {
            return false;
        }

        $formula = $this->getFormula();
        $fieldPaths = $this->_getFieldPaths();

        if (!$formula['formula'] || !$fieldPaths) {
            return false;
        }

        // Numbers, variables, brackets and `+ - * /` only. `%` differs between PHP and the script for decimals, and the
        // script can't evaluate `**`.
        $operators = preg_replace('/\bfield_[A-Za-z0-9_]+\b/', '', $formula['formula']);

        if (!preg_match('/^[0-9.\s+\-*\/()]*$/', (string)$operators) || str_contains((string)$operators, '**')) {
            return false;
        }

        // The script adds numbers but joins text with `+`, while PHP always adds. Text values only match with number formatting,
        // which turns numeric text into numbers first, or in formulas without `+`.
        $textValuesMatch = $this->formatting === 'number' || !str_contains($formula['formula'], '+');

        foreach ($fieldPaths as $fieldPath) {
            // The browser keeps reading a hidden field's input, so its answer can differ from the server's
            if ($this->_isFieldPathConditionallyHidden($submission, $fieldPath)) {
                return false;
            }

            $field = $this->getFieldForPath($submission, $fieldPath);

            if ($field instanceof Number || $field instanceof Agree) {
                continue;
            }

            if (($field instanceof Radio || $field instanceof SingleLineText || $field instanceof Hidden || ($field instanceof Dropdown && !$field->multi)) && $textValuesMatch) {
                continue;
            }

            if ($field instanceof self && $textValuesMatch && $field->prefix === '' && $field->suffix === '' && $field->canVerifyServerValue($submission, $depth + 1)) {
                continue;
            }

            return false;
        }

        return true;
    }

    public function getFieldForPath(Submission $submission, string $fieldPath): ?FieldInterface
    {
        $handles = explode('.', $fieldPath);
        $field = $submission->getForm()?->getFieldByHandle(array_shift($handles));

        foreach ($handles as $handle) {
            $field = $field instanceof NestedField ? $field->getFieldByHandle($handle) : null;
        }

        return $field;
    }

    public function getSettingGqlTypes(): array
    {
        return array_merge(parent::getSettingGqlTypes(), [
            'formula' => [
                'name' => 'formula',
                'type' => Type::string(),
                'resolve' => function($field) {
                    return Json::encode($field->getFormula());
                },
            ],
            'formatting' => [
                'name' => 'formatting',
                'type' => Type::string(),
            ],
            'prefix' => [
                'name' => 'prefix',
                'type' => Type::string(),
            ],
            'suffix' => [
                'name' => 'suffix',
                'type' => Type::string(),
            ],
            'decimals' => [
                'name' => 'decimals',
                'type' => Type::int(),
            ],
        ]);
    }

    public function defineGeneralSchema(): array
    {
        return [
            SchemaHelper::labelField(),
            SchemaHelper::richTextField(array_merge([
                'label' => Craft::t('formie', 'Calculations Formula'),
                'help' => Craft::t('formie', 'Provide the formula used to calculate the result for this field. Use arithmetic operators (`+`, `-`, `*`, `/`, etc) and reference other fields.'),
                'name' => 'formula',
                'variables' => 'calculationsVariables',
                'disable-paste-rules' => true,
                'disable-input-rules' => true,
            ], RichTextHelper::getRichTextConfig('fields.calculations'))),
        ];
    }

    public function defineSettingsSchema(): array
    {
        return [
            SchemaHelper::lightswitchField([
                'label' => Craft::t('formie', 'Required Field'),
                'help' => Craft::t('formie', 'Whether this field should be required when filling out the form.'),
                'name' => 'required',
            ]),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Error Message'),
                'help' => Craft::t('formie', 'When validating the form, show this message if an error occurs. Leave empty to retain the default message.'),
                'name' => 'errorMessage',
                'if' => '$get(required).value',
            ]),
            SchemaHelper::includeInEmailField(),
            SchemaHelper::matchField([
                'fieldTypes' => [self::class],
            ]),
            SchemaHelper::selectField([
                'label' => Craft::t('formie', 'Formatting'),
                'help' => Craft::t('formie', 'Select how to format the value calculated for this field.'),
                'name' => 'formatting',
                'options' => [
                    ['label' => Craft::t('formie', 'None'), 'value' => ''],
                    ['label' => Craft::t('formie', 'Number'), 'value' => 'number'],
                ],
            ]),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Prefix'),
                'help' => Craft::t('formie', 'Add a prefix to the number.'),
                'name' => 'prefix',
                'if' => '$get(formatting).value == number',
            ]),
            SchemaHelper::textField([
                'label' => Craft::t('formie', 'Suffix'),
                'help' => Craft::t('formie', 'Add a suffix to the number.'),
                'name' => 'suffix',
                'if' => '$get(formatting).value == number',
            ]),
            SchemaHelper::numberField([
                'label' => Craft::t('formie', 'Decimal Rounding'),
                'help' => Craft::t('formie', 'How many decimals to round the number to.'),
                'name' => 'decimals',
                'if' => '$get(formatting).value == number',
            ]),
        ];
    }

    public function defineAppearanceSchema(): array
    {
        return [
            SchemaHelper::visibility(),
            SchemaHelper::labelPosition($this),
            SchemaHelper::instructions(),
            SchemaHelper::instructionsPosition($this),
        ];
    }

    public function defineAdvancedSchema(): array
    {
        return [
            SchemaHelper::handleField(),
            SchemaHelper::cssClasses(),
            SchemaHelper::containerAttributesField(),
            SchemaHelper::inputAttributesField(),
            SchemaHelper::enableContentEncryptionField(),
        ];
    }

    public function defineConditionsSchema(): array
    {
        return [
            SchemaHelper::enableConditionsField(),
            SchemaHelper::conditionsField(),
        ];
    }

    public function defineHtmlTag(string $key, array $context = []): ?HtmlTag
    {
        $form = $context['form'] ?? null;

        $id = $this->getHtmlId($form);
        $dataId = $this->getHtmlDataId($form);

        if ($key === 'fieldInput') {
            return new HtmlTag('input', [
                'type' => 'text',
                'id' => $id,
                'class' => 'fui-input',
                'name' => $this->getHtmlName(),
                'placeholder' => Craft::t('formie', $this->placeholder) ?: null,
                'required' => $this->required ? true : null,
                'readonly' => true,
                'data' => [
                    'fui-id' => $dataId,
                    'required-message' => Craft::t('formie', $this->errorMessage) ?: null,
                ],
                'aria-describedby' => $this->instructions ? "{$id}-instructions" : null,
            ], $this->getInputAttributes());
        }

        return parent::defineHtmlTag($key, $context);
    }


    // Protected Methods
    // =========================================================================

    protected function cpInputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        return Craft::$app->getView()->renderTemplate('formie/_formfields/calculations/input', [
            'name' => $this->handle,
            'value' => $value,
            'field' => $this,
        ]);
    }


    // Private Methods
    // =========================================================================

    private function _getFieldVariable(string $fieldKey, mixed $element = null): ?array
    {
        // Check for nested field handles
        if (str_contains($fieldKey, '.')) {
            $fieldKey = explode('.', $fieldKey);
            $fieldHandle = array_shift($fieldKey);
            $fieldKey = implode('.', $fieldKey);
        } else {
            $fieldHandle = $fieldKey;
            $fieldKey = '';
        }

        if (!$element) {
            $element = $this->getForm();
        }

        if ($field = $element->getFieldByHandle($fieldHandle)) {
            $namespace = Html::getInputNameAttribute($field->getFullNamespace());

            if ($field instanceof SingleNestedFieldInterface) {
                return $this->_getFieldVariable($fieldKey, $field);
            }

            if ($field instanceof Checkboxes) {
                return [
                    'handle' => $fieldHandle,
                    'name' => Html::namespaceInputName($fieldHandle, $namespace) . '[]',
                    'type' => get_class($field),
                ];
            }

            return [
                'handle' => $fieldHandle,
                'name' => Html::namespaceInputName($fieldHandle, $namespace),
                'type' => get_class($field),
            ];
        }

        return null;
    }

    private function _getFieldPaths(): array
    {
        preg_match_all('/{field:(.*?[^}])}/m', RichTextHelper::getHtmlContent($this->formula), $matches);

        return array_values(array_unique($matches[1] ?? []));
    }

    private function _isFieldPathConditionallyHidden(Submission $submission, string $fieldPath): bool
    {
        // Check each field along a path such as `group.quantity`, as a hidden Group hides the fields inside it
        $handles = explode('.', $fieldPath);
        $field = $submission->getForm()?->getFieldByHandle(array_shift($handles));

        while ($field) {
            if ($field->isConditionallyHidden($submission)) {
                return true;
            }

            $handle = array_shift($handles);
            $field = $handle !== null && $field instanceof NestedField ? $field->getFieldByHandle($handle) : null;
        }

        return false;
    }

    private function _getServerVariableValue(Submission $submission, string $fieldPath, string $fieldType, mixed $value, int $depth): mixed
    {
        // Read values the way the script reads the inputs
        if ($fieldType === Number::class) {
            return is_numeric($value) ? $value + 0 : 0;
        }

        if ($fieldType === Checkboxes::class) {
            $values = [];

            if ($value instanceof MultiOptionsFieldData || is_array($value)) {
                foreach ($value as $option) {
                    $values[] = $option instanceof OptionData ? (string)$option->value : (string)$option;
                }
            }

            return $values ?: '';
        }

        if ($fieldType === Agree::class) {
            return (bool)$value;
        }

        // Another Calculations input holds its formatted result, which the script reads as text
        if ($fieldType === self::class) {
            $form = $submission->getForm();
            $field = $form && !str_contains($fieldPath, '.') ? $form->getFieldByHandle($fieldPath) : null;

            if ($field instanceof self) {
                $value = $field->getServerValue($submission, $depth + 1);
            }
        }

        if ($value instanceof OptionData) {
            return (string)$value->value;
        }

        if (is_scalar($value) || $value instanceof Stringable) {
            return is_bool($value) ? ($value ? 'true' : 'false') : (string)$value;
        }

        return '';
    }

    /**
     * Evaluates the arithmetic allowed by `canVerifyServerValue()` with JavaScript's operator rules.
     */
    private function _evaluateScriptNode(Node $node, array $variables): mixed
    {
        if ($node instanceof ConstantNode) {
            return $node->attributes['value'];
        }

        if ($node instanceof NameNode) {
            return $variables[$node->attributes['name']] ?? null;
        }

        if ($node instanceof UnaryNode) {
            $value = $this->_toScriptNumber($this->_evaluateScriptNode($node->nodes['node'], $variables));

            return match ($node->attributes['operator']) {
                '-' => -$value,
                '+' => $value,
                default => throw new InvalidArgumentException('Unsupported operator.'),
            };
        }

        if ($node instanceof BinaryNode) {
            $left = $this->_evaluateScriptNode($node->nodes['left'], $variables);
            $right = $this->_evaluateScriptNode($node->nodes['right'], $variables);
            $operator = $node->attributes['operator'];

            // `+` joins the two as text when either is text, otherwise it adds
            if ($operator === '+' && (is_string($left) || is_string($right))) {
                return $this->_toScriptString($left) . $this->_toScriptString($right);
            }

            $left = $this->_toScriptNumber($left);
            $right = $this->_toScriptNumber($right);

            return match ($operator) {
                '+' => $left + $right,
                '-' => $left - $right,
                '*' => $left * $right,
                '/' => fdiv($left, $right),
                default => throw new InvalidArgumentException('Unsupported operator.'),
            };
        }

        throw new InvalidArgumentException('Unsupported expression.');
    }

    private function _toScriptNumber(mixed $value): float
    {
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }

        if ($value === null) {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }

        if (is_string($value)) {
            $value = trim($value);

            if ($value === '') {
                return 0.0;
            }

            return is_numeric($value) ? (float)$value : NAN;
        }

        return NAN;
    }

    /**
     * Matches JavaScript's `toFixed()`, which rounds the exact binary value, so 1.005 gives 1.00 where PHP's rounding gives 1.01.
     */
    private function _toScriptFixed(float $value, int $decimals): string
    {
        $decimals = max(0, min($decimals, 20));

        // The exact decimal expansion of the stored value, with plenty of digits past the rounding point
        $digits = sprintf('%.' . ($decimals + 25) . 'F', abs($value));
        [$whole, $fraction] = explode('.', $digits);
        $number = ltrim($whole . substr($fraction, 0, $decimals), '0') ?: '0';

        // Round half up on the digit after the last kept one, carrying through the digit string
        if ((int)$fraction[$decimals] >= 5) {
            $number = $this->_incrementDigits($number);
        }

        $number = str_pad($number, $decimals + 1, '0', STR_PAD_LEFT);
        $result = $decimals ? substr($number, 0, -$decimals) . '.' . substr($number, -$decimals) : $number;

        return ($value < 0 && trim($result, '0.') !== '' ? '-' : '') . $result;
    }

    private function _incrementDigits(string $digits): string
    {
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            if ($digits[$i] !== '9') {
                $digits[$i] = (string)((int)$digits[$i] + 1);

                return $digits;
            }

            $digits[$i] = '0';
        }

        return '1' . $digits;
    }

    private function _toScriptString(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return 'null';
        }

        if (is_int($value)) {
            return (string)$value;
        }

        $value = (float)$value;

        if (is_nan($value)) {
            return 'NaN';
        }

        if (is_infinite($value)) {
            return $value > 0 ? 'Infinity' : '-Infinity';
        }

        // Whole numbers have no decimal point in JavaScript, and others use the shortest form that reads back the same
        if (floor($value) === $value && abs($value) < 1e15) {
            return (string)(int)$value;
        }

        return var_export($value, true);
    }

    private function _toNumberIfNumeric(mixed $value): mixed
    {
        return is_string($value) && trim($value) !== '' && is_numeric(trim($value)) ? trim($value) + 0 : $value;
    }
}
