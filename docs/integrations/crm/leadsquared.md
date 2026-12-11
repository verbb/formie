# LeadSquared
Connect LeadSquared to create or update leads from your form’s submissions. You need access to configure the form in Craft and API keys for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **CRM**.
1. Click the **New Integration** button.
1. Select LeadSquared as the **Integration Provider**.

### Step 2. Connect to the LeadSquared API
1. Go to <a href="https://run.leadsquared.com/Settings/UserAccessKey" target="_blank">LeadSquared</a> and login to your account. This is **My Account** → **Settings** → **API and Webhooks**.
1. Copy the **Access Key** and **Secret Key** into the matching fields in Formie. Use the keys of a user who can create and update leads, such as an administrator.
1. Copy the **API Host** shown on the same page, such as `https://api-us11.leadsquared.com`, into the **API Host** field in Formie. The host depends on the region your account was created in.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Refresh** button in the right-hand sidebar.

### Step 4. Form Setting

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Enable **Map to Lead** and click **Refresh** to load your lead fields, including custom `mx_` fields.
1. Map **Email** and any other lead fields using the variable picker. Fields LeadSquared marks as mandatory are required.
1. Enable the integration.
1. Click **Save** to save the form.

A submission updates the lead with the same email address, or the same phone number when no email is mapped. Otherwise it creates a new lead.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Find the test lead under **Leads** → **Manage Leads** in LeadSquared and check its mapped values. Submit again with the same email and check the lead was updated rather than duplicated.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
