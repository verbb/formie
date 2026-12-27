# Relations Between Submissions and Entries

Submissions can be related to Craft elements — entries, categories, products, users — so form data stays connected to the content it belongs to. Relations are set in Twig before render, not chosen manually by editors in the form builder.

## Prerequisites

- [Relations reference](/submissions/relations)

## When to Use Relations

- A contact form on an entry page should link submissions to that entry.
- Product enquiry forms should relate to the product being viewed.
- You need to query "all submissions for this entry" later in templates or integrations.

Relations complement **Entries fields** inside the form (where the user picks an entry). Template-set relations attach context the user did not choose — the current page, a related product, a campaign entry.

## Attach Relations Before Render

```twig
{% set entrySlug = craft.app.request.getSegment(2) %}
{% set entry = entrySlug ? craft.entries().slug(entrySlug).one() : null %}

{% set productSlug = craft.app.request.getParam('product') %}
{% set product = productSlug ? craft.products().slug(productSlug).one() : null %}

{% set form = craft.formie.forms.handle('enquiryForm').one() %}

{% if not entry or not form %}
    {% exit 404 %}
{% endif %}

{% set relations = [entry] %}
{% if product %}
    {% set relations = relations|merge([product]) %}
{% endif %}

{% do form.setRelations(relations) %}

{{ craft.formie.renderForm(form) }}
```

Check that each slug has a value before querying. Craft ignores an empty `slug()` value, so the query would return an unrelated entry or product.

When the form submits, those elements are stored as relations on the submission.

## Read Relations from a Submission

```twig
{% set submission = craft.formie.submissions.id(3344).one() %}

{% if submission %}
    {% for element in submission.getRelations() %}
        <p>Related: {{ element.title ?? element.name }}</p>
    {% endfor %}
{% endif %}
```

## Find Submissions for an Element

```twig
{% set entry = craft.entries.id(2242).one() %}

{% for submission in craft.formie.getSubmissionRelations(entry) %}
    {{ submission.title }} — {{ submission.dateCreated|date }}
{% endfor %}
```

Use this on entry templates to show enquiry history, or in the CP via custom modules.

## Pattern: Entry Contact Form

A common setup:

1. Create a `contactForm` form used site-wide.
2. On each entry template, load the form and call `setRelations([entry])`.
3. In the CP or a custom report, filter submissions related to an entry.

You can reuse the same form on different pages because the template supplies the value for each page.

## Pattern: Product Enquiry with Hidden Context

Combine relations with visible product fields:

- The relation links to the Commerce product.
- A read-only or calculated field shows the product title for the submitter's confirmation email.

Relations aren’t available in integration mappings. To send the product to a CRM, add a [Hidden](/fields/hidden) field for its ID or SKU, set the value in the template with [`populateFormValues()`](/templates/populating-forms), and map that field.

## Relations and Editing

When editing a submission on the front end, relations set at original render are preserved unless your edit template calls `setRelations()` again. See [Editing submissions on the front end](/guides/submissions-workflows/editing-submissions-on-the-front-end).

## Relations vs Entries Fields

| | Template relations | Entries field |
| --- | --- | --- |
| Who sets it | Developer in Twig | Form user |
| Visible in form | No | Yes |
| Use case | Page context | User picks from a list |

Use both when needed — relation for the page the user was on, Entries field when they must pick from a broader list.

## Cached Pages

`setRelations()` runs when Twig renders the form. On statically cached pages, relations are fixed from the render that built the cache. Vary the cache by entry/product context, or avoid full-page caching on relation-heavy forms. See [Cached Forms](/frontend/cached-forms).
