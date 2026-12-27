# Trello
Connect Trello to send submitted information to your connected account. You need access to configure the form in Craft and credentials for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Integrations** → **Miscellaneous**.
1. Click the **New Integration** button.
1. Select Trello as the **Integration Provider**.

### Step 2. Connect to the Trello API
1. Go to <a href="https://trello.com/apps/admin" target="_blank">Trello's app admin</a> and login to your account. Trello may ask you to accept its developer agreement the first time.
1. Click the **New** button.
1. Select the option for an app that doesn't use Power-Up capabilities, as Trello limits Power-Ups to a single workspace.
1. Fill in the rest of your app details and click the **Create** button.
1. Click the **OAuth 2.0** tab and set the security type to confidential.
1. Under **Callback URLs**, enter the value from the **Redirect URI** field in Formie and click **Add**.
1. Under **Scopes**, select `read:member:trello`, `read:board:trello` and `write:board:trello`. Formie uses these to list your boards and create cards.
1. Click the **Save** button.
1. Copy the **Client ID** from Trello and paste in the **Client ID** field in Formie.
1. Copy the **Client Secret** from Trello and paste in the **Client Secret** field in Formie.

Use the client ID and secret from the **OAuth 2.0** tab. The API key and secret in Trello's **Trello Auth** tab are for a different way of connecting and won't work here.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Connect** button in the right-hand sidebar.
1. You‘ll be redirected to Trello, where you must approve Formie to access your Trello account.

Trello ends a connection that hasn't been used for 90 days. If a form can go that long without a submission, check the connection from time to time and click **Connect** again if it has ended.

### Step 4. Form Setting

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Choose the destination supported by this integration.
1. Use the variable picker to map its required fields to the appropriate form answers.
1. Enable the integration.
1. Click **Save** to save the form.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Find the resulting item in the destination you selected and compare its values with the test submission.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
