# How to Modify Element Field Queries to Change What Elements Can Be Chosen

Element fields — Entries, Categories, Users, Tags, Products, and Variants — all work the same way underneath: Formie builds an element query from the field settings, then renders that list as a dropdown, radio buttons, checkboxes, or multi-select. That is much more efficient than copying hundreds of options into a static Dropdown field.

Sometimes the field settings alone are not enough. You might have hundreds of categories but only want a filtered subset, or you need to query on a custom field inside the element. In those cases, modify the element query in a template override — the same way you would in a regular Craft template.

## Prerequisites

- [Entries field](/fields/entries), [Categories field](/fields/categories), or [Users field](/fields/users) on a form
- A [Form Template](/theming/template-overrides) with a folder for field overrides (for example `templates/_forms`)

## Set Up a Template Override

After you have a Form Template configured, create an override for the element field type you want to change. The example below uses Categories; the same pattern applies to Entries, Users, and the other element field types.

Create `templates/_forms/fields/categories.html`:

```twig
{% set originalField = field %}

{# Populate the value so query logic can depend on current submission state if needed #}
{% do originalField.populateValue(value, submission) %}

{# Override the `field` with the correct display type #}
{% set field = originalField.getDisplayTypeField() %}

{# Get the value for the field, depending on the display type #}
{% set value = originalField.getDisplayTypeValue(value) %}

{% if originalField.displayType == 'dropdown' %}
    {{ formieInclude('fields/dropdown') }}
{% endif %}

{% if originalField.displayType == 'checkboxes' %}
    {{ formieInclude('fields/checkboxes') }}
{% endif %}

{% if originalField.displayType == 'radio' %}
    {{ formieInclude('fields/radio') }}
{% endif %}
```

This mirrors Formie's default Categories template. The important part is that `elementsQuery` is available in this template — it is the live query object Formie built from your field settings.

## Modify the Query

Add your query changes after the `populateValue()` line and before the display-type logic. Call `setElementsQuery()` on the **original** element field so the modified query is used when options are resolved:

```twig
{% set originalField = field %}

{# Populate the value so query logic can depend on current submission state if needed #}
{% do originalField.populateValue(value, submission) %}

{% do originalField.setElementsQuery(
    elementsQuery
        .limit(2)
        .orderBy('title')
) %}

{# Override the `field` with the correct display type #}
{% set field = originalField.getDisplayTypeField() %}
```

The rest of the template stays the same. The examples below go in the same place.

When the form renders, only the first two matching categories (ordered by title) appear as choices.

### Filter on Custom Fields

Element queries support the same parameters you use elsewhere in Craft:

```twig
{% do originalField.setElementsQuery(
    elementsQuery
        .location('australia')
        .orderBy('city')
) %}
```

You can chain any valid query method — related elements, custom field values, date ranges, and so on.

### Filter Based on Page Context

Because this runs in Twig at render time, you can use the current entry, logged-in user, or request parameters:

```twig
{% set currentEntry = craft.app.request.getSegment(2) 
    ? craft.entries.slug(craft.app.request.getSegment(2)).one() 
    : null %}

{% if currentEntry %}
    {% do originalField.setElementsQuery(
        elementsQuery.relatedTo(currentEntry)
    ) %}
{% endif %}
```

## Apply the Override to Your Form

In the form builder, open the **Appearance** tab, choose your template under **Form Templates** and save the form. See [Form Templates](/theming/template-overrides) for how to create one.

## GraphQL and Headless Forms

Template overrides only run when Formie renders through Twig. For GraphQL or client-rendered forms, element field options come from the server-side query configured on the field. If you need dynamic filtering in headless flows, use a [Custom Provider](/developers/custom-field/option-sources) or listen for the `modifyElementQuery` event in PHP:

```php
use verbb\formie\events\ModifyElementFieldQueryEvent;
use verbb\formie\base\ElementField;
use yii\base\Event;

Event::on(ElementField::class, ElementField::EVENT_MODIFY_ELEMENT_QUERY, function(ModifyElementFieldQueryEvent $event) {
    if ($event->field->handle !== 'myCategories') {
        return;
    }

    $event->query->limit(10);
});
```
