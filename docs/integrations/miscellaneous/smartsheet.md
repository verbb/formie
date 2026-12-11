# Smartsheet
Connect Smartsheet to add a row to a sheet for each submission. You need access to configure the form in Craft and an API access token for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **Miscellaneous**.
1. Click the **New Integration** button.
1. Select Smartsheet as the **Integration Provider**.

### Step 2. Connect to the Smartsheet API
1. Go to <a href="https://app.smartsheet.com/" target="_blank">Smartsheet</a> and login to your account.
1. Click on your account icon at the bottom-left of the screen, and select **Personal Settings**.
1. Click on **API Access**, then **Generate new access token**, and give it a name.
1. Copy the token from Smartsheet and paste in the **Access Token** field in Formie. Smartsheet only shows the token once.
1. Select the **Region** your account belongs to. Accounts at `app.smartsheet.eu` use **EU** and accounts at `app.smartsheet.au` use **AU**.

The token acts as the user who created it, so that user needs Editor access or higher on every sheet you want to send rows to.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Refresh** button in the right-hand sidebar.

Refreshing loads the columns of each sheet the token can see, up to the first 250 sheets.

### Step 4. Form Setting

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Select the **Sheet** to add rows to.
1. Use the variable picker to map each column to the appropriate form answers. The primary column is required.
1. Enable the integration.
1. Click **Save** to save the form.

Each submission adds a row to the bottom of the sheet. Columns Smartsheet fills in itself, such as auto-number, created and modified columns, and formula columns can’t be mapped. Checkbox, date, dropdown and contact columns accept the matching form values, and values Smartsheet can’t match to a column’s type are stored as text.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Open the sheet in Smartsheet and check the new row at the bottom matches the test submission.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
