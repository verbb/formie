# Zendesk
Connect Zendesk to send support enquiries to your help-desk account. You need access to configure the form in Craft and credentials for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Integrations** → **Help Desk**.
1. Click the **New Integration** button.
1. Select **Zendesk** as the **Integration Provider**.

### Step 2. Connect to the Zendesk API
Formie connects with an OAuth client that belongs to your own Zendesk account. Requests act as the Zendesk admin who creates the client, so use an account that will keep its admin access.

1. Go to <a href="https://www.zendesk.com" target="_blank">Zendesk</a> and log in as an admin.
1. Open **Admin Center** and select **Apps and integrations** → **APIs** → **OAuth clients**.
1. Add an OAuth client and give it a name and an identifier.
1. Set the **Client kind** to **Confidential**. If you limit the client’s scopes, allow both `read` and `write`.
1. Save the client and copy its secret straight away, as Zendesk only shows it once.
1. In Formie, enter the full domain for your Zendesk account in the **Domain** field, such as `https://example.zendesk.com`.
1. Set **Authentication** to **OAuth**.
1. Enter the client’s identifier in the **Client ID** field, and its secret in the **Client Secret** field.

#### API Token
If you already have an active Zendesk API token, you can set **Authentication** to **API token** and enter your Zendesk login email in the **Username** field and the token in the **API Key** field. Zendesk doesn’t issue new API tokens, deactivates any that go unused for 30 days, and turns off the rest on April 30, 2027.

To move an existing integration to OAuth, follow the steps above and click **Connect** to check the connection. Your form mappings stay as they are.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Connect** button in the right-hand sidebar to verify the connection.

### Step 4. Form Settings

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Choose the destination options offered by this integration.
1. Map required fields with the variable picker. For a support enquiry, map the visitor’s email and message where those fields are available.
1. Enable the integration.
1. Click **Save** to save the form.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Find the resulting enquiry in the selected account and check the sender details and submitted message.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
