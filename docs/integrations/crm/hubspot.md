# HubSpot
Connect HubSpot to send enquiries to the records your team manages. You need access to configure the form in Craft and credentials for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Integrations** → **CRM**.
1. Click the **New Integration** button.
1. Select HubSpot as the **Integration Provider**.

### Step 2. Connect to the HubSpot API
1. Go to <a href="https://www.hubspot.com/" target="_blank">HubSpot</a> and login to your account.
1. Click on the settings icon on the top-right of the screen.
1. In the left-hand sidebar menu, click on **Integrations** → **Private Apps**.
1. Click the **Create a private app** button.
1. Fill out the details, and click the **Scopes** tab. Select the following scopes:
    - `crm.lists.read`
    - `crm.objects.companies.read`
    - `crm.objects.companies.write`
    - `crm.objects.contacts.read`
    - `crm.objects.contacts.write`
    - `crm.objects.deals.read`
    - `crm.objects.deals.write`
    - `crm.schemas.custom.read`
    - `tickets`
    - `forms`
    - `files` (only needed if you map File Upload fields to a HubSpot form and their volume doesn’t have public URLs, as Formie then uploads the files to HubSpot)
1. Click the **Create App** button in the top right.
1. In the dialog box, review the info about your app's access token, then click **Continue creating**.
1. Copy the **Access Token** from HubSpot and paste in the **Access Token** field in Formie.

### Step 3. Disable Automatic Form Collection
1. In HubSpot, click on the **Settings** cog icon in the top right-hand of the screen.
1. In the left-hand sidebar menu, click on **Marketing** → **Forms**.
1. Click the **Non-Hubspot Forms** button.
1. For **Collect data from website forms** ensure that this is switched to **Off**.

### Step 4. Test Connection
1. Save this integration.
1. Click on the **Connect** button in the right-hand sidebar.

### Step 5. Form Setting

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Choose the data objects (record types) you want to use, and enable their mapping options where available.
1. Map the required destination fields using the variable picker. Follow the requirements shown for each selected record type.
1. Enable the integration.
1. Click **Save** to save the form.

For a contact enquiry, map the visitor’s email and name where those fields are available.

### Communication Preferences
Turn on **Subscribe to Communication Preferences** under **Map to Contact** to subscribe each contact to HubSpot subscription types, such as a newsletter, as well as creating or updating the contact.

1. Add the `subscriptions-definition-read` and `subscriptions-status-write` scopes to your private app. Existing access tokens keep working, and only forms that use this need the new scopes.
1. Turn on **Subscribe to Communication Preferences**, then click **Refresh** on the contact field mapping to load your subscription types.
1. Select the **Subscription Types** to subscribe the contact to.
1. If your HubSpot account has its data privacy settings on, choose a **Legal Basis** and describe in **Legal Basis Explanation** how the contact consented, such as your opt-in wording. HubSpot requires both when those settings are on.
1. Use integration conditions with an opt-in field so only visitors who agree are subscribed.

HubSpot won’t subscribe a contact who has unsubscribed from all email. The delivery then fails with HubSpot’s message.

### Custom Objects (Enterprise)

When using **Map to Form** with HubSpot custom object properties, Formie fetches your portal’s custom object schemas when you refresh HubSpot forms. Form fields are mapped using the correct `objectTypeId` (for example `2-21479350`) automatically.

Ensure your private app includes the `crm.schemas.custom.read` scope, and refresh HubSpot forms after creating or changing custom objects in HubSpot.

## Supported Field Mappings

Choose a HubSpot property that can store the value collected by your Formie field. A property is a field on a HubSpot record, such as a contact’s email address or a company’s name. Formie supports writable HubSpot properties with text, enumeration (a fixed set of choices), date, date/time, phone number, boolean and number types. Read-only and calculated properties are excluded from property mapping.

These are common mappings you can configure using the variable picker:

| Formie Field | HubSpot Destination | Mapping Behaviour |
| --- | --- | --- |
| Single-Line Text or Multi-Line Text | Text property | Sends the entered text. |
| Email Address or Phone Number | Corresponding email or phone property | Sends the field’s text value. |
| Number | Number property | Sends a whole-number value; decimal values are converted to integers. |
| Date | Date picker property | Sends the date in HubSpot’s timestamp format. |
| Agree | Single checkbox property | Sends `true` or `false`. |
| Dropdown or Radio Buttons | Dropdown or radio select property | Sends the selected option’s value. |
| Checkboxes or a multi-select Dropdown | Multiple checkboxes property | Sends the selected values separated by semicolons. |
| Table | Text or rich text property | Sends every row with its column headings, or one column’s values, as explained below. |

For choice fields, match the Formie option values to the internal values of the options in HubSpot. Matching the visible labels alone is not enough. A multiple-choice property accepts its configured options, so it is not a destination for arbitrary Table rows.

### Table Fields

To send a whole Table to a HubSpot text property, expand the Table in the variable picker and choose **Formatted Summary**. Every row is included. A Table inside a Repeater doesn’t have this option.

A rich text property receives an HTML table with your column headings. Other text properties receive each row as labelled lines. For example, a Table called Products with Product and Quantity columns sends the following:

```text
PRODUCTS

Row #1
Product: Product A
Quantity: 2

Row #2
Product: Product B
Quantity: 5
```

HubSpot cleans the HTML in rich text properties, so submit a test entry and check how the table displays on the record. HubSpot also limits text properties to 65,536 characters, which a very long table can exceed.

To send one column instead, choose the column and set **Rows** to **All rows**. Its values are sent as one list separated by commas. Mapping a Table does not create separate HubSpot records or line items for its rows. A developer will need to implement custom integration logic for that.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Find the test record in the selected CRM destination. Check the mapped values and whether the integration created a record or updated an existing one as intended.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
