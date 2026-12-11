# Mautic
Connect Mautic to add contacts to a segment from your form’s submissions. You need access to configure the form in Craft and a Mautic user for the API. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **Email Marketing**.
1. Click the **New Integration** button.
1. Select Mautic as the **Integration Provider**.

### Step 2. Connect to the Mautic API
1. Login to your Mautic site as an administrator.
1. Click the cog icon at the top-right of the screen, and select **Configuration** → **API Settings**.
1. Set **API enabled?** and **Enable HTTP basic auth?** to **Yes**, and save. You may need to clear Mautic’s cache for the API to respond.
1. Create a user for Formie under **Users**, with a role that can view and edit contacts, view segments and view custom fields.
1. Enter the address of your Mautic site, such as `https://mautic.example.com`, in the **Site URL** field in Formie. It must start with `https://`.
1. Enter that user’s **Username** and **Password** in the matching fields in Formie. Use environment variables to keep them out of project config.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Refresh** button in the right-hand sidebar.

### Step 4. Form Setting

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Select the segment contacts are added to in the **List** setting.
1. Map its required **Email** field to your form’s email field.
1. Map any other published contact fields using the variable picker, including your custom fields. Fields Mautic marks as required are required here too.
1. If you collect a newsletter opt-in, configure integration conditions so only visitors who choose it are sent.
1. Enable the integration.
1. Click **Save** to save the form.

Mautic updates the contact with the same email address, or creates one. Fields left blank in a submission don’t clear values the contact already has.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Find the test contact under **Contacts** in Mautic, check its mapped values and check it’s listed under the segment.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
