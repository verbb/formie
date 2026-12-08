# Stencils

::: tip
For team rollout and project-stencil patterns, see [Stencils for repeatable form types](/guides/control-panel-admin/stencils-for-repeatable-form-types).
:::

Stencils are reusable starter forms.

They are useful when you want a faster, more consistent starting point than building every new form from scratch. A stencil can carry the same kinds of structure and setup you would normally define on a form, including fields and layout, pages, notifications, and form settings.

That means a stencil is more than a visual starting point. It can carry real behaviour with it as well.

## When to Use Stencils

Stencils are especially helpful when:

- a team creates the same kinds of forms repeatedly
- clients need a safe starting point
- you want to keep common patterns consistent across projects

Formie includes a default `Contact Form` stencil as a general starting point, and you can create your own when you need something more specific.

## Creating and Using Stencils

Create and manage stencils under **Formie → Stencils** (requires the **Access stencils** permission). Building a stencil works much like building a normal form, so you can define the layout, notifications, and form settings you want to reuse.

Choose **New Stencil**, or open the arrow beside it and choose **New project stencil**, using the [storage and deployment guidance below](#project-stencils-developers). Both use the same builder. Once saved, the stencil becomes an option when creating a new form.

To turn an existing form into a stencil, open the arrow beside **Save** in the form builder and choose **Save as a new stencil**. The stencil takes the form’s name and handle, with a number added to the handle if a stencil already uses it. Choose **Save as a new project stencil** instead to store it in project config, as described [below](#project-stencils-developers).

### Synced Fields

Stencils can include **synced fields**, so forms created from a stencil can share field settings with other forms.

When you add an existing field as a synced field while building a stencil, Formie saves that relationship. New forms created from the stencil use the same synced field, so changing its settings updates every form that uses it.

Formie matches synced fields by their unique identifier (UID), not their label or handle. If a matching field cannot be found on the current environment, Formie creates an independent copy using the stencil’s saved field settings. To keep the relationship, [import a form using that synced field](/forms/import-export#importing-synced-fields) before creating forms from the stencil.

## Shared Starting Points

Stencils are best treated as starting templates, not shared live forms. Changes made to a stencil affect future forms created from it, not forms that already exist.

## Project Stencils (Developers)

The choice between an instance-level stencil and a project stencil controls storage, deployment and editing permissions. An **instance** is a Craft installation, such as development, staging or production, rather than an individual site in a multisite installation.

**New Stencil** creates an instance-level stencil stored in that installation’s database. It is not included in project config, and users with **Access stencils** can create, edit and delete it even when Craft’s `allowAdminChanges` is `false`. Choose this option for starter forms a client maintains on the live site, such as an enquiry template they adjust as their requirements change.

**New project stencil** stores the stencil under `formie.stencils` in project config, ready to commit and deploy with your Craft project. This option is available when admin changes are enabled; creating, editing and deleting project stencils also requires **Access stencils**. When admin changes are disabled, they are view-only. Choose this option for an application template your development team maintains in version control and deploys across environments.

Project stencils display **Project** in the list’s **Scope** column; instance-level stencils leave it blank. Handles must be unique across both types.

You can also start a project stencil from something you've already built. In the form builder, open the arrow beside **Save** and choose **Save as a new project stencil**. On an instance-level stencil, the same menu has **Save as a new project stencil**, which copies it to project config with a new handle and leaves the original in place. Delete the original if you no longer need it. Both options only show when admin changes are enabled.

Project config sync leaves instance-level stencils unchanged, including those in the trash. Updates and removal in project config apply only to project stencils.

When a project stencil is view-only, users with **Access stencils** can still open it and use **Save a copy** to create an editable, database-only stencil. The original stays managed by project config, and later changes to it do not update the copy.

Both kinds can create forms when admin changes are disabled, subject to form-creation permissions. The resulting forms are database content; deploying a project stencil does not deploy forms previously created from it.
