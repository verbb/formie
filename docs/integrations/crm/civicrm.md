# CiviCRM
Connect CiviCRM to send enquiries to the records your team manages. You need access to configure the form in Craft and credentials for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Integrations** → **CRM**.
1. Click the **New Integration** button.
1. Select CiviCRM as the **Integration Provider**.

### Step 2. Connect to the CiviCRM API
1. Go to your CiviCRM system and login to your account. This may be self-hosted or with a provider.
1. Ensure that you have the **API Key Management** extension installed.
1. In the top menu, navigate to **Administer** > **Users and Permissions** > **User Accounts**.
1. For an administrator, click the **Linked Contact** column value.
1. Click the **API Key** tab.
1. Click the **Add API Key** button, and **Generate**.
1. Copy the **API Key** from CiviCRM and paste in the **API Key** in Formie.
1. Copy the **Site Key** from CiviCRM and paste in the **Site Key** in Formie.
1. Enter the full domain (including `https://`) for your CiviCRM install in the **Domain** field in Formie.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Connect** button in the right-hand sidebar.

### Step 4. Form Setting

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Choose the data objects (record types) you want to use, and enable their mapping options where available.
1. Map the required destination fields using the variable picker. Follow the requirements shown for each selected record type.
1. Enable the integration.
1. Click **Save** to save the form.

For a contact enquiry, map the visitor’s email and name where those fields are available.

### Addresses
A contact’s **Primary Address** and **Billing Address** are mapped one part at a time, such as **Primary Address: City**. Map each to the matching part of an Address field. The state and country can be a code, such as `VIC` and `AU`, or the name CiviCRM uses, such as `Victoria` and `Australia`. Map the country too when you map a state, as some states in different countries share a code. CiviCRM leaves out a state or country it doesn’t recognise.

### Groups and Mailing Lists
With **Map to Contact** enabled, refreshing the contact fields also loads your active CiviCRM groups. Select one or more under **Groups** to add each new contact to them with the **Added** status, as if they’d subscribed. CiviMail sends only to groups with the **Mailing List** type, which the list shows next to each group’s name.

Formie adds the contact to the groups straight away. It doesn’t send CiviCRM’s confirmation email for a double opt-in or handle unsubscribing, so set those up in CiviCRM or your site if you need them.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Find the test record in the selected CRM destination. Check the mapped values and whether the integration created a record or updated an existing one as intended.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
