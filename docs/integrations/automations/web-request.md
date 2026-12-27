# Web Request
A general-purpose web request that can be used to send any URL you provide with the payload of content. This can be used to POST-forward content to a URL you choose.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Integrations** → **Automations**.
1. Click the **New Integration** button.
1. Select **Web Request** as the **Integration Provider**.
1. Save the integration.

### Step 2. Form Setting & Test Payload

1. Go to the form you want to enable this integration on.
1. Click the **Integrations** tab.
1. In the left-hand sidebar, select the name you gave the integration.
1. Enter the **URL** to send submissions to, and choose the **HTTP Method** and **Request Type** it expects. Use a test destination while checking the connection.
1. If the receiving service needs them, add **Headers** or **HTTP Authentication** details.
1. Enable the integration.
1. Click **Save** to save the form.
1. Click on the **Send Test Data** button to send dummy content to the URL.

Formie sends the whole submission to that URL, so choose the values you need there. To change what leaves your site, a developer can use the [`modifyAutomationPayload`](/developers/events/integration-events#the-modifyautomationpayload-event) event.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Inspect the receiving workflow’s run history or request log. Check both the received values and the outcome of any following steps.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
