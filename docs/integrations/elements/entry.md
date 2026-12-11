# Entry
For a form, you can configure entries to be created for submissions.

You'll need to configure:

- Entry Type
- Use Submission User as Author
- Default Entry Author
- Entry Attribute Mapping
- Entry Field Mapping
- Overwrite Content
- Create a New Draft
- Update Entries
- Update Element Mapping
- Update Search Index

### Mapping
For both the entries attributes (Title, Post Date, etc.) and any custom fields, you can assign a field's content to be mapped to that attribute or field.

For instance, you might have a Date, Users and Single-Line Text field for your form. With this integration, you could map these fields to the entry Post Date, Author and Title respectively.

Turn on **Use Submission User as Author** to assign the user recorded on the submission (requires **Collect User** on the form) as the entry author. If no user is recorded, the **Default Entry Author** is used instead. You can still map the Author attribute explicitly to override this behaviour.

The attribute mapping supports entry attributes like:

- Title
- Site ID
- Slug
- Author
- Post Date
- Expiry Date
- Enabled
- Date Created
- Date Updated

### Address Fields
Craft’s Addresses field and the [Google Maps](https://plugins.craftcms.com/google-maps) plugin’s Address field each list a mapping row for every part of the address, such as **Location: Address Line 1** and **Location: Locality**. Map a Formie Address field’s subfields to these rows to save the whole address. Click **Refresh** on the mapping to show these rows for an existing integration.

- For a Craft Addresses field, a new entry gets one address. When an existing entry is updated, its first address is updated and any others are kept. A new address is labelled with the field’s name unless you map **Label**.
- For a Google Maps Address field, parts you don’t map keep their current values when an existing entry is updated.
- Map the Address field’s **Country** to the **Country** or **Country Code** row. Country names are converted to two-letter codes.

The same rows are available when mapping to users, products and events.

If you turn on **Update Entries**, you can also choose which attributes or unique fields should be used to find an existing entry before updating it.

To re-run this integration when a submission is edited, configure **When integrations re-run** under **Integrations → Settings** on the form.

When a form submission is created successfully, a queue job will run to create the entry element after the users' submission.
