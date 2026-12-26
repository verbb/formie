# Help Desk
Help Desk integrations in Formie let you automatically create support tickets from form submissions in platforms like Zendesk and Gorgias. This is ideal for contact, support, or issue-reporting forms that should route directly to your customer service team.

Formie uses Craft‘s Queue system to send data to third-party providers. When a submission is successful a job is added to the queue so that it can be processed asynchronously.

You can create Help Desk integrations by going to **Formie** → **Settings** → **Help Desk**. You can pick from a list of providers Formie supports, and provide details for connecting to their respective APIs. You can also create multiple Help Desk integrations, in case you need to connect to multiple, different providers.

## Supported Providers
Formie integrates with the following providers:
- Freshdesk
- Gorgias
- Zendesk

:::tip
Is your provider not in the list above? [Contact us](https://verbb.io/contact) to submit your interest, or look at the [Custom Integration](docs:developers/custom-integration) docs to write your own provider support.
:::

## Freshdesk
Follow the below steps to connect to the Freshdesk API.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **Help Desk**.
1. Click the **New Integration** button.
1. Select Freshdesk as the **Integration Provider**.

### Step 2. Connect to the Freshdesk API
1. Go to <a href="https://www.freshdesk.com/" target="_blank">Freshdesk</a> and login to your account.
1. Click on your profile dropdown on the top-right of the screen, and select **Profile Settings**.
1. Copy the **API Key** from Freshdesk and paste in the **API Key** field in Formie.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Refresh** button in the right-hand sidebar.

### Step 4. Form Setting
1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Enable the integration and fill out all required fields.
1. Click **Save** to save the form.


## Gorgias
Follow the below steps to connect to the Gorgias API.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **Help Desk**.
1. Click the **New Integration** button.
1. Select Gorgias as the **Integration Provider**.

### Step 2. Connect to the Gorgias API
1. Go to <a href="https://gorgias.com" target="_blank">Gorgias</a> and login to your account.
1. Click on your profile dropdown on the top-right of the screen, and select **Settings**.
1. In the left-hand sidebar, click the **Settings** icon.
1. In the left-hand sidebar, click **REST API**.
1. Click the **Create API Key** button.
1. Copy the **Base API URL** from Gorgias and paste in the **API URL** field in Formie.
1. Copy the **Username** from Gorgias and paste in the **Username** field in Formie.
1. Copy the **Password** from Gorgias and paste in the **API Key** field in Formie.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Refresh** button in the right-hand sidebar.

### Step 4. Form Setting
1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Enable the integration and fill out all required fields.
1. Click **Save** to save the form.


## Zendesk
Follow the below steps to connect to the Zendesk API.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **Help Desk**.
1. Click the **New Integration** button.
1. Select Zendesk as the **Integration Provider**.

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

To move an existing integration to OAuth, follow the steps above and click **Refresh** to check the connection. Your form mappings stay as they are.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Refresh** button in the right-hand sidebar to verify the connection.

### Step 4. Form Settings
1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Enable the integration and fill out all required fields.
1. Click **Save** to save the form.
