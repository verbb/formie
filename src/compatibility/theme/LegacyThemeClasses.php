<?php
namespace verbb\formie\compatibility\theme;

use verbb\formie\Formie;
use verbb\formie\base\FieldInterface;
use verbb\formie\base\PositionInterface;
use verbb\formie\elements\Form;
use verbb\formie\models\SlotTag;
use verbb\formie\positions\AboveInput;
use verbb\formie\theme\context\RenderContext;
use verbb\formie\variables\Formie as FormieVariable;

use Craft;
use craft\helpers\StringHelper;

use Throwable;

/**
 * Adds Formie 3's `fui-` classes alongside the Formie 4 theme classes, so stylesheets written for
 * Formie 3 keep matching while a site moves to the new classes. Only used when the `legacyThemeClasses`
 * setting and compatibility mode are both enabled.
 *
 * Each Formie 3 class goes on the Formie 4 element with the same role. Most come from the element's
 * own Formie 4 classes, so every slot that uses them is covered from this one map, and the rest are
 * the per-field and per-form classes Formie 3 derived from settings.
 */
class LegacyThemeClasses
{
    // Constants
    // =========================================================================

    /**
     * Formie 4 theme classes and the Formie 3 classes the same element had.
     */
    private const CLASS_MAP = [
        // Form, pages and navigation
        'formie-form' => ['fui-i', 'fui-form'],
        'formie-form-body' => ['fui-form-container'],
        'formie-form-title' => ['fui-title'],
        'formie-progress-wrapper' => ['fui-progress-container'],
        'formie-progress' => ['fui-progress'],
        'formie-progress-bar' => ['fui-progress-bar'],
        'formie-progress-value' => ['fui-progress-value'],
        'formie-page-tabs' => ['fui-tabs'],
        'formie-tab' => ['fui-tab'],
        'formie-tab-current' => ['fui-tab-active'],
        'formie-tab-complete' => ['fui-tab-complete'],
        'formie-tab-error' => ['fui-tab-error'],
        'formie-page' => ['fui-page'],
        'formie-page-hidden' => ['fui-page-hidden'],
        'formie-page-container' => ['fui-page-container'],
        'formie-page-title' => ['fui-page-title'],
        'formie-row' => ['fui-row', 'fui-page-row'],
        'formie-row-hidden' => ['fui-row-empty'],
        'formie-captcha-container' => ['fui-captcha'],

        // Buttons
        'formie-page-buttons' => ['fui-btn-wrapper'],
        'formie-button-container' => ['fui-btn-container'],
        'formie-button' => ['fui-btn'],
        'formie-button-submit' => ['fui-submit'],
        'formie-button-back' => ['fui-prev'],
        'formie-button-save' => ['fui-save'],
        'formie-loading' => ['fui-loading'],

        // Fields
        'formie-field' => ['fui-field'],
        'formie-field-has-error' => ['fui-error', 'fui-field-error'],
        'formie-field-layout' => ['fui-field-container'],
        'formie-subfield-fieldset' => ['fui-fieldset', 'fui-subfield-fieldset'],
        'formie-field-required' => ['fui-required'],
        'formie-field-optional' => ['fui-optional'],
        'formie-instructions' => ['fui-instructions'],
        'formie-field-control' => ['fui-input-wrapper'],
        'formie-field-errors' => ['fui-errors'],
        'formie-field-error' => ['fui-error-message'],
        'formie-input' => ['fui-input'],
        'formie-textarea' => ['fui-input'],
        'formie-select' => ['fui-select'],
        'formie-input-error' => ['fui-error'],
        'formie-sr-only' => ['fui-sr-only'],
        'formie-heading' => ['fui-heading'],
        'formie-section' => ['fui-hr'],
        'formie-limit-text' => ['fui-limit-text'],
        'formie-rich-text' => ['fui-rich-text'],
        'formie-file-summary' => ['fui-file-summary'],

        // Checkboxes, radio buttons and agree
        'formie-field-options' => ['fui-layout-wrap'],
        'formie-checkbox-option' => ['fui-checkbox'],
        'formie-agree-option' => ['fui-checkbox'],
        'formie-radio-option' => ['fui-radio'],
        'formie-checkbox-input' => ['fui-checkbox-input'],
        'formie-agree-input' => ['fui-checkbox-input'],
        'formie-radio-input' => ['fui-radio-input'],
        'formie-checkbox-option-label' => ['fui-checkbox-label'],
        'formie-agree-option-label' => ['fui-checkbox-label'],
        'formie-radio-option-label' => ['fui-radio-label'],

        // Group, repeater, table and sub-fields
        'formie-group-container' => ['fui-group'],
        'formie-nested-field-rows' => ['fui-field-rows'],
        'formie-nested-field-row' => ['fui-row'],
        'formie-subfield-rows' => ['fui-field-rows'],
        'formie-subfield-row' => ['fui-row'],
        'formie-repeater-container' => ['fui-repeater-rows'],
        'formie-repeater-item' => ['fui-repeater-row'],
        'formie-repeater-add-button' => ['fui-repeater-add-btn'],
        'formie-repeater-remove-button' => ['fui-repeater-remove-btn'],
        'formie-table' => ['fui-table'],
        'formie-table-body' => ['fui-table-rows'],
        'formie-table-row' => ['fui-table-row'],
        'formie-table-add-button' => ['fui-table-add-btn'],
        'formie-table-remove-button' => ['fui-table-remove-btn'],
        'formie-signature-remove-button' => ['fui-signature-clear-btn'],
        'formie-summary-blocks' => ['fui-summary-blocks'],
        'formie-summary-block' => ['fui-summary-block'],

        // Errors and messages
        'formie-message' => ['fui-alert'],
        'formie-message-error' => ['fui-alert-error'],
        'formie-message-success' => ['fui-alert-success'],
        'formie-errors' => ['fui-errors'],
        'formie-error' => ['fui-error-message'],
        'formie-success' => ['fui-success'],
    ];

    /**
     * Formie 3 classes for the states the browser adds and removes, keyed by browser theme state.
     * Server-rendered elements get the same classes from CLASS_MAP, so the browser can take them
     * off again when the state changes.
     */
    private const BROWSER_STATE_MAP = [
        'errors' => ['fui-errors'],
        'message' => ['fui-alert'],
        'messageError' => ['fui-alert-error'],
        'messageSuccess' => ['fui-alert-success'],
        'tabError' => ['fui-tab-error'],
        'tabCurrent' => ['fui-tab-active'],
        'tabComplete' => ['fui-tab-complete'],
        'pageHidden' => ['fui-page-hidden'],
        'rowHidden' => ['fui-row-empty'],
        'loading' => ['fui-loading'],
        'success' => ['fui-success'],
        'error' => ['fui-error-message'],
        'fieldLayoutError' => ['fui-error', 'fui-field-error'],
        'fieldControlError' => ['fui-error'],
        'fieldErrors' => ['fui-errors'],
        'fieldError' => ['fui-error-message'],
    ];


    // Static Methods
    // =========================================================================

    public static function isEnabled(): bool
    {
        $settings = Formie::$plugin?->getSettings();

        if (!$settings || !$settings->legacyThemeClasses || !$settings->compatibilityMode) {
            return false;
        }

        // Control panel stylesheets use some of these names, such as `.fui-instructions` on the
        // submissions screen, so only front-end renders get them.
        return !Craft::$app->getRequest()->getIsCpRequest();
    }

    public static function apply(?SlotTag $tag, string $key, RenderContext $context): void
    {
        if (!$tag || !self::isEnabled()) {
            return;
        }

        // Theme resets only clear classes, so leave out the data attributes too when there's no theme.
        if (Formie::$plugin->getRendering()->getActiveRenderFrame()?->getResolvedTheme()->isNone()) {
            return;
        }

        $classes = self::_classList($tag->themeAttributes['class'] ?? []);
        $legacyClasses = [];

        foreach ($classes as $class) {
            array_push($legacyClasses, ...self::_classesFor($class, $tag->tag));
        }

        // Slots without a Formie 4 theme class had no Formie 3 counterpart either.
        if (!$legacyClasses) {
            return;
        }

        array_push($legacyClasses, ...self::_contextClasses($key, $tag, $context, $classes));

        $attributes = self::_contextAttributes($key, $tag, $context);
        $attributes['class'] = array_values(array_unique($legacyClasses));

        // Merged into the theme layer, so `resetClass` removes them along with Formie's own classes,
        // as theme config did for Formie 3's classes.
        $tag->mergeThemeAttributes($attributes);
    }

    public static function browserStateClasses(string $stateKey): array
    {
        return self::BROWSER_STATE_MAP[$stateKey] ?? [];
    }


    // Private Methods
    // =========================================================================

    private static function _classesFor(string $class, string $tagName): array
    {
        if (isset(self::CLASS_MAP[$class])) {
            $legacyClasses = self::CLASS_MAP[$class];

            // Formie 3 used `fui-fieldset` on fieldset field and page containers.
            if ($tagName === 'fieldset' && in_array($class, ['formie-field-layout', 'formie-page-container'], true)) {
                $legacyClasses[] = 'fui-fieldset';
            }

            return $legacyClasses;
        }

        if ($class === 'formie-label') {
            return [$tagName === 'legend' ? 'fui-legend' : 'fui-label'];
        }

        if (preg_match('/^formie-heading-(h[1-6])$/', $class, $matches)) {
            return ['fui-heading-' . $matches[1]];
        }

        if (preg_match('/^formie-layout-(vertical|horizontal)$/', $class, $matches)) {
            return ['fui-layout-' . $matches[1]];
        }

        return [];
    }

    private static function _contextClasses(string $key, SlotTag $tag, RenderContext $context, array $classes): array
    {
        $form = $context->form;
        $page = $context->targetPage ?? $form?->getCurrentPage();

        return match ($key) {
            'form' => $form ? self::_formClasses($form) : [],
            'field' => $context->field && $form ? self::_fieldClasses($context->field, $form) : [],
            'pageButtons' => array_filter([self::_prefixed('fui-btn-', self::_coreValue($tag, 'formie-buttons-position'))]),
            // Formie 3 marked the submit button on every page but the last as a next button.
            'submitButton' => $form && $page && $form->getNextPage($page) ? ['fui-next'] : [],
            'saveButton' => [in_array('formie-button-ghost', $classes, true) ? 'fui-btn-link' : 'fui-submit'],
            'messageError' => array_filter([self::_prefixed('fui-alert-', $form?->settings->errorMessagePosition)]),
            'messageSuccess' => array_filter([self::_prefixed('fui-alert-', $form?->settings->successMessagePosition)]),
            default => [],
        };
    }

    private static function _contextAttributes(string $key, SlotTag $tag, RenderContext $context): array
    {
        if ($key === 'field' && $context->field) {
            return [
                'data-field-handle' => $context->field->valueKey(),
                'data-field-type' => $context->field->kebabClassName(),
            ];
        }

        if ($key === 'row' && $fieldCount = self::_coreValue($tag, 'formie-field-count')) {
            return [
                'data-fui-field-count' => $fieldCount,
            ];
        }

        return [];
    }

    private static function _formClasses(Form $form): array
    {
        $settings = $form->settings;
        $classes = [
            'fui-labels-' . self::_positionName($settings->defaultLabelPosition ?: Formie::$plugin->getSettings()->defaultLabelPosition),
        ];

        if ($settings->displayPageProgress) {
            $classes[] = self::_prefixed('fui-progress-', $settings->progressPosition);
            $classes[] = self::_prefixed('fui-progress-value-', $settings->progressValuePosition);
        }

        if ($settings->validationOnFocus) {
            $classes[] = 'fui-validate-on-focus';
        }

        return array_filter($classes);
    }

    private static function _fieldClasses(FieldInterface $field, Form $form): array
    {
        // The same position lookups the field template uses, so the classes match the rendered layout.
        $variable = new FormieVariable();
        $parentField = method_exists($field, 'getParentField') ? $field->getParentField() : null;

        return array_filter([
            'fui-type-' . $field->kebabClassName(),
            'fui-label-' . $variable->getLabelPosition($field, $form),
            'fui-subfield-label-' . $variable->getLabelPosition($field, $form, true),
            'fui-instructions-' . $variable->getInstructionsPosition($field, $form),
            $field->required ? 'fui-field-required' : null,
            $field->getIsHidden() ? 'fui-hidden' : null,
            $parentField ? 'fui-' . $parentField->kebabClassName() . '-' . StringHelper::toKebabCase((string)$field->handle) : 'fui-page-field',
        ]);
    }

    private static function _positionName(mixed $position): string
    {
        try {
            if (is_string($position) && is_a($position, PositionInterface::class, true)) {
                return (string)new $position();
            }
        } catch (Throwable) {
        }

        return (string)new AboveInput();
    }

    private static function _prefixed(string $prefix, mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $prefix . $value : null;
    }

    private static function _coreValue(SlotTag $tag, string $name): mixed
    {
        // Core `data-*` attributes are stored nested under `data` once merged.
        return $tag->coreAttributes['data'][$name] ?? $tag->coreAttributes['data-' . $name] ?? null;
    }

    private static function _classList(mixed $classes): array
    {
        $list = [];

        foreach ((array)$classes as $class) {
            if (is_array($class)) {
                array_push($list, ...self::_classList($class));
            } elseif (is_string($class) && $class !== '') {
                array_push($list, ...preg_split('/\s+/', trim($class), -1, PREG_SPLIT_NO_EMPTY));
            }
        }

        return $list;
    }
}
