<?php
namespace verbb\formie\models;

use verbb\formie\helpers\ArrayHelper;
use verbb\formie\helpers\Html;

use Craft;
use craft\base\Model;

class HtmlTag extends Model
{
    // Properties
    // =========================================================================

    public string $tag = 'div';
    public array $attributes = [];
    public array $extraAttributes = [];
    public string|array|null $extraClasses = null;


    // Public Methods
    // =========================================================================

    public function __construct($tag, $attributes = [], $extraAttributes = [], $extraClasses = null)
    {
        parent::__construct();

        $this->tag = $tag;
        $this->extraAttributes = $extraAttributes;
        $this->extraClasses = $extraClasses;

        // Filter nested arrays like classes
        $this->attributes = ArrayHelper::filterEmptyFalse($attributes);
    }

    public function setFromConfig(array $config, array $context = []): void
    {
        $resetClass = $config['resetClass'] ?? false;
        $tagName = $config['tag'] ?? null;

        if ($tagName) {
            $this->tag = $tagName;
        }

        $attributes = $config['attributes'] ?? [];

        // Provide support for Twig-in-config syntax for really complex stuff. Just for classes and style.
        // Only theme config is rendered, as developers write it. Classes built from form and field settings are left as-is.
        foreach (['class', 'style'] as $attribute) {
            $items = $attributes[$attribute] ?? null;

            if (is_string($items) && str_contains($items, '{{')) {
                $attributes[$attribute] = Craft::$app->getView()->renderString($items, $context);
            } elseif (is_array($items)) {
                foreach ($items as $key => $item) {
                    if (is_string($item) && str_contains($item, '{{')) {
                        $attributes[$attribute][$key] = Craft::$app->getView()->renderString($item, $context);
                    }
                }
            }
        }

        // Check if we're wanting to reset classes.
        if ($resetClass) {
            $this->attributes['class'] = [];
        }

        $this->attributes = Html::mergeAttributes($this->attributes, $attributes);

        // Filter nested arrays like classes
        $this->attributes = ArrayHelper::filterEmptyFalse($this->attributes);

        // Any custom attributes (set in field settings, typically) should be retained and not reset
        if ($this->extraAttributes) {
            $this->attributes = Html::mergeAttributes($this->attributes, $this->extraAttributes);
        }

        // Any custom classes set at the field settings should be retained and not reset
        if ($this->extraClasses) {
            $this->attributes['class'][] = $this->extraClasses;
        }
    }

}
