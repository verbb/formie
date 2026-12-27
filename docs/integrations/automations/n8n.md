# N8n
Connect n8n to pass submitted answers to an automated workflow. You need access to configure the form in Craft and credentials for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Integrations** → **Automations**.
1. Click the **New Integration** button.
1. Select **n8n** as the **Integration Provider**.
1. Save the integration.

### Step 2. Connect to the N8n API
1. Go to the <a href="https://n8n.cloud/" target="_blank">n8n Dashboard</a> or your self-hosted instance.
1. Create a new workflow from scratch.
1. Add a **Webhook** trigger node to your canvas.
1. Set the HTTP Method to **POST**.
1. Click **Save**, then copy the **Test URL** or **Production URL** from the Webhook node.

### Step 3. Form Setting & Test Payload

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Paste the URL you copied from n8n into the **Webhook URL** field.
1. Enable the integration.
1. Click **Save** to save the form.
1. Click on the **Send Test Data** button to send dummy content to the URL.

Formie sends the whole submission to n8n, so choose the values you need there. To change what leaves your site, a developer can use the [`modifyAutomationPayload`](/developers/events/integration-events#the-modifyautomationpayload-event) event.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Inspect the receiving workflow’s run history or request log. Check both the received values and the outcome of any following steps.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
