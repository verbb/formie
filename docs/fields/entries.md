# Entries

Use Entries when the user should choose from Craft entry elements.

Use Entries when the selected content should stay related to Craft entries. If you only need a static list controlled inside the form builder, Dropdown, Radio, or Checkboxes will usually be simpler.

## Key Settings

- **Entry sources** - Choose which sections or entry sources the user can select from.
- **Source Site** - On a multi-site install, choose the site that supplies the entries. The default is **Current Site**. For example, choose your global site and the Dealerships section to show its dealerships in a subsite form. Submissions and notifications use the entry from the selected site.
- **Limit Options** - Limit how many entries are offered as choices. To let a visitor select more than one from a dropdown, turn on **Allow Multiple**.
- **Display type** - Choose how the entry choices appear on the front end.
- **Use searchable dropdown** - When **Display type** is **Dropdown**, allow users to filter options by typing. See [Dropdown → Searchable dropdown](/fields/dropdown#searchable-dropdown).
- **Placeholder** - Set the initial empty option text where the selected display type supports it.
- **Label Source** - Choose what each choice is labelled with, such as the entry’s title, slug, post date or one of its custom fields. The default is **Title**.

## Submitted Value

Entries stores references to Craft entry elements. Templates, exports and integrations can use the related entry data instead of relying on a copied title.

When querying or saving submissions through GraphQL, relation fields can expose element-aware content. Query the form’s `formFields` and include `inputTypeName` when building mutations.

## Theme Config

The Entries field can be targeted with the `entries` theme config key.

```twig
{{ craft.formie.renderForm('contactForm', {
    themeConfig: {
        entries: {
            fieldInput: {
                attributes: {
                    class: 'my-entries-input',
                },
            },
        },
    },
}) }}
```

Use theme config for class and attribute changes. Use a template override only when the entry field markup needs to change.

For full Tailwind, Bootstrap and other framework examples, see [Formie theme configs](https://github.com/verbb/formie-theme-configs).

## Front-End Reference

- [Entries](https://docs.verbb.io/formie/browser/ui-reference/fields/entries)

## Related Fields

- Use [Categories](/fields/categories), [Tags](/fields/tags) or [Users](/fields/users) for other Craft element relations.
- Use [Dropdown](/fields/dropdown), [Radio](/fields/radio) or [Checkboxes](/fields/checkboxes) for static option lists managed inside the form.
