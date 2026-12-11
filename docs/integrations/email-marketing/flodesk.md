# Flodesk
Connect Flodesk to send newsletter sign-ups to your chosen segment. You need access to configure the form in Craft and an API key for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **Email Marketing**.
1. Click the **New Integration** button.
1. Select Flodesk as the **Integration Provider**.

### Step 2. Connect to the Flodesk API
1. Go to <a href="https://app.flodesk.com/account/integration/api" target="_blank">Flodesk</a> and login to your account.
1. Under **Integrations** → **API keys**, click **Create API key**.
1. Copy the new key into the **API Key** field in Formie.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Refresh** button in the right-hand sidebar.

### Step 4. Form Setting

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Select the segment subscribers are added to in the **List** setting.
1. Map its required **Email** field to your form’s email field.
1. Map **First Name**, **Last Name** and any of your Flodesk custom fields using the variable picker.
1. Turn on **Use Double Opt in** to have Flodesk email new subscribers to confirm before they become active. Flodesk only applies this to subscribers it creates, not existing ones.
1. If you collect a newsletter opt-in, configure integration conditions so only visitors who choose it are sent.
1. Enable the integration.
1. Click **Save** to save the form.

Submissions with an email that’s already in Flodesk update that subscriber and add them to the segment.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Look up the test email under **Audience** → **Subscribers** in Flodesk and check its mapped values, segment and status. With double opt-in on, the subscriber stays unconfirmed until the confirmation email is used.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
