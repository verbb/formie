# Stripe
Connect Stripe to take payments through the provider configured for your form. You need access to configure the form in Craft and credentials for the destination account. The steps below establish the connection; finish by sending a test submission to verify the result.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Integrations** → **Payments**.
1. Click the **New Integration** button.
1. Select **Stripe** as the **Integration Provider**.

### Step 2. Connect to the Stripe API
1. Go to your <a href="https://dashboard.stripe.com/apikeys" target="_blank">Stripe Developers - API Keys</a> page in your Stripe dashboard.
1. On the top-right of your screen, ensure the **Test Mode** lightswitch is in the **off** position if you wish to use Live details, or **on** if you wish to use Test details.
1. Copy the **Publishable Key** from Stripe and paste in the **Publishable Key** field in Formie.
1. Copy the **Secret Key** from Stripe and paste in the **Secret Key** field in Formie.
1. We **strongly recommend** you use `.env` variables to store these keys.

### Step 3. Test Connection
1. Save this integration.
1. Click on the **Connect** button in the right-hand sidebar.

### Step 4. Configure Webhooks (for Subscriptions)
1. In order for subscriptions to work, you must populate some settings for webhooks.
1. In Stripe, on the left-hand sidebar menu, click **Developers**.
1. On the top sub-menu, click **Webhooks**.
1. Click the **Create an event destination** button.
1. Copy the **Webhook URL** from the Formie integration settings and paste it into the **Endpoint URL** in Stripe. This URL uses the integration’s stable UID, so changing its handle does not disconnect Stripe.
1. Click the **Select Events** button under the "Select events to listen to" heading.
1. We recommend emitting all possible events, but the required events are:
    - `customer.subscription.created`
    - `customer.subscription.deleted`
    - `customer.subscription.updated`
    - `invoice.created`
    - `invoice.payment_failed`
    - `invoice.payment_succeeded`
    - `payment_intent.succeeded`
    - `payment_intent.payment_failed`
    - `payment_intent.canceled`
    - `plan.deleted`
    - `plan.updated`
1. Once created look for the **Signing secret** item and click **Reveal Secret**.
1. Copy the **Signing secret** from Stripe and paste in the **Webhook Signing Secret** field in Formie.

### Step 5. Field Setting
1. Go to the form you want to enable this integration on.
1. Add a **Payment** field to your form.
1. Select Stripe for the **Payment Provider**.

:::warning
Your form **must** use the Ajax (Client-side) submission method when using the Stripe payment integration in your form.
:::

The Stripe payment integration supports both once-off payments and subscription-based payments.

Formie records subscription setup separately from money collected. Each paid or failed Stripe invoice is retained as its own payment, while trials, pauses, past-due periods and scheduled cancellation remain part of the subscription lifecycle. Cancelling from Formie defaults to the end of the current billing period; API callers can explicitly request immediate cancellation.

### Payment Methods
By default, the Payment field offers the payment methods turned on in your Stripe Dashboard. To offer only some of them on a form, such as cards only, edit the **Payment** field and select them under **Payment Methods** on its **Appearance** tab. Apple Pay and Google Pay are offered with cards. Formie asks Stripe for the same payment methods when it creates the payment or subscription, so the two always match.

- Turn on **Hide Link** to hide Link, Stripe’s option to save payment details for faster checkout. To remove Link entirely, select payment methods without **Link**.
- Turn on **Hide Apple Pay and Google Pay** to hide those buttons while still accepting cards.
- Turn on **Hide ZIP / Postal Code** to hide Stripe’s postal code field and use the one from your form instead. Map an Address field to **Billing Address** under **Billing Details** on the **Settings** tab, as Stripe rejects a payment without a postal code when its own field is hidden. Stripe’s field still shows when no billing address is mapped, or when the visitor leaves the postal code blank. Hiding it can lower how many cards are approved.

### Promotion Codes
Visitors can enter a [promotion code](https://docs.stripe.com/billing/subscriptions/coupons) you’ve created in your Stripe Dashboard. Add a **Single-Line Text**, **Dropdown** or **Hidden** field for the code, then edit the **Payment** field, turn on **Promotion Codes** on its **Settings** tab and select that field under **Promotion Code Field**. A blank code charges the full amount. A code Stripe doesn’t recognise, or one that’s inactive or expired, stops the submission with an error on the Payment field, so the visitor can correct it.

For a subscription, Formie passes the code to Stripe, which applies the coupon to the subscription’s invoices for as long as the coupon lasts and checks all of its restrictions.

For a once-off payment, Formie works out the discount itself and charges the lower amount. Stripe only records a code as used on a subscription or Checkout, not on a once-off payment, so a once-off payment refuses codes it can’t check.

- A code limited to first-time customers, a code or coupon with a redemption limit, or a coupon for particular products.
- A code for one customer, because Formie creates a new Stripe customer for each payment. This applies to subscriptions too.
- A code below its minimum amount, or with its minimum in another currency.
- A coupon for a fixed amount without that amount in the payment’s currency, or a discount that leaves nothing to pay.

The PaymentIntent’s metadata records the code under `promotionCode` and `promotionCodeId`, with the amount before the discount under `amountBeforeDiscount`. A subscription’s metadata records the code under `promotionCode`.

### Subscription Payment Limits
For subscription payments, you can optionally limit how many recurring payments Stripe collects before the subscription is cancelled automatically.

1. Edit your **Payment** field and set **Payment Type** to **Subscription**.
1. Under **Payment Limit**, choose **Fixed Value** or **Dynamic Value**.
1. For a fixed limit, enter the number of payments (for example `3` for three installments).
1. For a dynamic limit, select a field that provides the payment count (for example a **Number** field).

When a limit is set, Formie creates the subscription through a Stripe subscription schedule. Stripe cancels the subscription after the configured number of successful billing cycles. Leave **Payment Limit** set to **No limit** for ongoing subscriptions.

### Subscription Setup Fees
For subscription payments, you can optionally charge a one-time setup fee on the first invoice, in addition to the recurring subscription amount.

1. Edit your **Payment** field and set **Payment Type** to **Subscription**.
1. Under **Setup Fee**, choose **Fixed Value** or **Dynamic Value**.
1. For a fixed fee, enter the amount (for example `50`).
1. For a dynamic fee, select a field that provides the fee amount.
1. Optionally set **Setup Fee Description** for the Stripe invoice line item.

The setup fee is added to the first subscription invoice through Stripe `add_invoice_items`. It works with both standard subscriptions and subscriptions that use a payment limit schedule.

You can modify subscription payloads through the `modifySubscriptionPayload` and `modifySubscriptionSchedulePayload` events.

## Verify a Submission

Save the form, open it on your site and submit recognisable test values. Complete a test payment and inspect both the saved submission and the provider’s transaction record. Confirm the amount, currency and final payment state before enabling live payments.

If nothing arrives, check whether integration conditions matched, whether the submission was complete and non-spam, and whether Craft’s queue has processed the job. A successful connection check verifies credentials; it does not prove that field mapping and delivery work. See [Integrations Overview](/integrations/overview) for the shared connection, mapping and verification workflow.
