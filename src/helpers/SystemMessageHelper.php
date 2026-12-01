<?php
namespace verbb\formie\helpers;

use craft\helpers\Html;
use craft\helpers\Template;

use Twig\Environment;
use Twig\Markup;

/**
 * Values for the body of a Craft system message, such as Formie's alert emails.
 *
 * Craft renders a system message's body twice from the same source, as plain text without escaping and then as HTML
 * with escaping. Before Twig 3.31.1 (Craft 5.12.4), Twig reused the plain-text compile for the HTML part, so a value
 * reached the HTML body unescaped. On those versions it's encoded here and passed as markup, which prints once. From
 * Twig 3.31.1 the HTML part is escaped, so the value goes as written and the plain-text part stays readable.
 */
class SystemMessageHelper
{
    // Static Methods
    // =========================================================================

    public static function text(string $value): string|Markup
    {
        if (Environment::VERSION_ID >= 33101) {
            return $value;
        }

        return Template::raw(Html::encode($value));
    }
}
