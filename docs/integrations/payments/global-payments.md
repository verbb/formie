# Global Payments
Connect [Global Payments](https://www.globalpayments.com/) to take card payments on your forms through its GP API. You need access to configure the form in Craft and a Global Payments developer account.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **Payments**.
1. Click the **New Integration** button.
1. Select **Global Payments** as the **Integration Provider**.

### Step 2. Connect to the GP API
1. Go to the <a href="https://developer.globalpayments.com/" target="_blank">Global Payments Developer Portal</a> and login.
1. Create an app, or open an existing one. Sandbox and production apps have different credentials.
1. Copy the **App ID** from Global Payments and paste in the **App ID** field in Formie.
1. Copy the **App Key** from Global Payments and paste in the **App Key** field in Formie.
1. Enter the two-letter **Country** code your Global Payments account is in, such as `US` or `AU`.
1. Optionally, enter an **Account Name** if your app has more than one transaction processing account. Formie uses the first one otherwise.
1. Turn on **Use Sandbox** while you’re testing with a sandbox app.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Connect** button in the right-hand sidebar.

### Step 4. Field Setting
1. Go to the form you want to enable this integration on.
1. Add a **Payment** field to your form.
1. Select Global Payments for the **Payment Provider**.

The Global Payments payment integration supports only once-off payments.

## Paying on the Form
Visitors enter their card details in fields Global Payments hosts, so the details never reach your server. Global Payments only sends them when its own button is clicked, so paying takes two steps:

1. The visitor enters their card details and clicks **Confirm Card**. The form tells them the card is confirmed.
1. The visitor submits the form, which charges the card.

Submitting without confirming the card shows a message asking them to. If a payment is declined, they confirm a card again before resubmitting.

## Limitations
- 3D Secure isn’t supported. Cards that need it, such as many issued in Europe and the UK, can be declined.
- A page can have several Global Payments fields, but they need to use the same Global Payments app.
- Accounts hosted in Global Payments’ European data region aren’t supported.

## Verify a Submission
Save the form, open it on your site and submit recognisable test values with one of Global Payments’ sandbox test cards. Check the saved submission and the transaction in Global Payments. Confirm the amount, currency and final payment state before turning off **Use Sandbox**.

If a response from Global Payments is lost, Formie keeps the payment as unresolved instead of charging the card again. See [Recover Payments](/developers/console-commands#recover-payments).
