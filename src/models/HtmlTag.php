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
        $this->attributes = ArrayHelper::filterEmptyValues($attributes);
    }

    public function setFromConfig(array $config, array $context = [])
    {
        $resetClass = $config['resetClass'] ?? false;
        $tagName = $config['tag'] ?? null;

        if ($tagName) {
            $this->tag = $tagName;
        }

        $attributes = $config['attributes'] ?? [];

        // Provide support for Twig-in-config syntax for really complex stuff. Just for classes, and only
        // those from the config itself. The tag's own classes can include form and field settings.
        if (isset($attributes['class'])) {
            $attributes['class'] = $this->_renderConfigClasses($attributes['class'], $context);
        }

        // Check if we're wanting to reset classes.
        if ($resetClass) {
            $this->attributes['class'] = [];
        }

        $this->attributes = Html::mergeAttributes($this->attributes, $attributes);

        // Filter nested arrays like classes
        $this->attributes = ArrayHelper::filterEmptyValues($this->attributes);

        // Any custom attributes (set in field settings, typically) should be retained and not reset
        if ($this->extraAttributes) {
            $this->attributes = Html::mergeAttributes($this->attributes, $this->extraAttributes);
        }

        // Any custom classes set at the field settings should be retained and not reset
        if ($this->extraClasses) {
            $this->attributes['class'][] = $this->extraClasses;
        }
    }


    // Private Methods
    // =========================================================================

    private function _renderConfigClasses(mixed $classes, array $context): mixed
    {
        if (is_string($classes)) {
            return str_contains($classes, '{{') ? Craft::$app->getView()->renderString($classes, $context) : $classes;
        }

        if (is_array($classes)) {
            foreach ($classes as $key => $class) {
                $classes[$key] = $this->_renderConfigClasses($class, $context);
            }
        }

        return $classes;
    }

}
