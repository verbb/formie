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

Each row takes either a form field or a **Custom Value**. Choosing a form field sends its value in the shape the entry field expects, so a Link field keeps its label and a Table field keeps its rows. A Custom Value is text, made from anything you type plus variables from the variable picker, which suits combining values, such as a title made from a business name and a town. If a Custom Value holds a single field and nothing else, choose **Switch to Field Value** instead. As text, a Link field's label is replaced by its URL, and a Table field is left out, since it only takes a whole Table.

### Address Fields
Craft’s Addresses field and the [Google Maps](https://plugins.craftcms.com/google-maps) plugin’s Address field each list a mapping row for every part of the address, such as **Location: Address Line 1** and **Location: Locality**. Map a Formie Address field’s subfields to these rows to save the whole address. Click **Refresh** on the mapping to show these rows for an existing integration.

- For a Craft Addresses field, a new entry gets one address. When an existing entry is updated, its first address is updated and any others are kept. A new address is labelled with the field’s name unless you map **Label**.
- For a Google Maps Address field, parts you don’t map keep their current values when an existing entry is updated.
- Map the Address field’s **Country** to the **Country** or **Country Code** row. Country names are converted to two-letter codes.

The same rows are available when mapping to users, products and events.

### Updating Existing Entries
Turn on **Update Entries** to update an entry that already exists instead of creating a new one for every submission. Use **Update Element Mapping** to choose how Formie finds it. For example, a business directory form might map the entry's Title to its Business Name field, so a business that submits the form again updates its own listing.

Formie looks for an entry in the selected section and entry type where every mapped attribute matches the submitted value. It checks entries of any status, including disabled ones, on the submission's site or the site mapped to **Site ID**. When it finds one, that entry is updated. When nothing matches, or a mapped field was left blank in the submission, a new entry is created. Drafts are never matched, which matters if you also turn on **Create a New Draft**.

When an existing entry is updated, a mapped field that was left blank in the submission doesn't change the entry's content. Turn on **Overwrite Content** to save blank values too, so a field emptied in the form is also emptied on the entry.

### Saving Entries as Drafts
Turn on **Create a New Draft** to save submissions as drafts for someone to review and publish in the control panel. When no existing entry is found, Formie saves a new draft that hasn't been published. When **Update Entries** finds an existing entry, Formie saves the submitted content as a draft of that entry, and the entry stays as it was until the draft is applied.

Because drafts are never matched, a draft made from one submission won't be found by the next. If the same business submits the form twice before anyone publishes the first draft, you'll have two separate drafts.

To review new listings without a draft for each submission, leave **Create a New Draft** off and switch the **Enabled** row in **Entry Attribute Mapping** to **Custom Value** with a value of `0`. Each submission then creates or updates a disabled entry, which you enable once it's approved. The mapping applies on every submission, so a business that submits again disables its approved listing until you enable it again. Use drafts instead if listings should stay live while changes are reviewed.

### When the Entry Is Saved
By default, integrations run in a queue job after the submission is saved, so the entry appears shortly afterward. To save the entry before the visitor sees the submission result, for example to link to it from the success page, move the integration into the synchronous group under **Integrations → Settings** on the form. [Integration Dispatch and Policies](/guides/integrations/integration-dispatch-and-policies) explains the order integrations run in.

To update the entry again when a submission is edited, configure **When integrations re-run** in the same place.
