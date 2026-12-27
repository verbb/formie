# SuiteCRM
Connect SuiteCRM to send enquiries to the records your team manages. You need access to configure the form in Craft and credentials for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Integrations** → **CRM**.
1. Click the **New Integration** button.
1. Select SuiteCRM as the **Integration Provider**.

### Step 2. Connect to the SuiteCRM API
1. Login to your SuiteCRM instance.
1. Navigate to **Admin** → **OAuth2 Clients and Tokens**.
1. Click **Create OAuth2 Client**.
1. In the **Redirect URI** field, enter the value from the **Redirect URI** field in Formie.
1. Copy the **Client ID** from SuiteCRM and paste in the **Client ID** field in Formie.
1. Copy the **Client Secret** from SuiteCRM and paste in the **Client Secret** field in Formie.
1. Enter the full domain (including `https://`) for your SuiteCRM instance in the **Domain** field in Formie, such as `https://example.suitecrm.com`.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Connect** button in the right-hand sidebar.
1. You‘ll be redirected to SuiteCRM, where you must approve Formie to access your SuiteCRM account.

### Step 4. Form Setting

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Choose the data objects (record types) you want to use, and enable their mapping options where available.
1. Map the required destination fields using the variable picker. Follow the requirements shown for each selected record type.
1. Enable the integration.
1. Click **Save** to save the form.

For a contact enquiry, map the visitor’s email and name where those fields are available.

## Record Types
Each submission can create a Contact, a Lead and a record in a custom module. Turn on **Map to Contact**, **Map to Lead** or **Map to Custom Module** for each one you want. When more than one is on, Formie creates them in that order, as separate records.

To use a custom module, such as one made with SuiteCRM’s Module Builder, enter its API name in **Module Name**, such as `abc_Requests`. Then click **Refresh** on the **Custom Module Field Mapping** to fetch the module’s fields. Forms that share the integration can each use a different custom module.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Find the test record in the selected CRM destination. Check the mapped values and whether the integration created a record or updated an existing one as intended.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
