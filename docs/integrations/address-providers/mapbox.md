# Mapbox
Use [Mapbox](https://www.mapbox.com/search-service) to suggest addresses for Address fields as visitors type.

### Step 1. Create the Integration
1. Navigate to **Formie** → **Settings** → **Address Providers**.
1. Click the **New Integration** button.
1. Select Mapbox as the **Integration Provider**.

### Step 2. Connect to the Mapbox API
1. Go to the <a href="https://account.mapbox.com/" target="_blank">Mapbox account page</a> and login, or sign up for an account.
1. Under **Tokens**, click **Create a token**. Leave its scopes at the public defaults.
1. Under **URL restrictions**, add your site’s address so the token only works on your site.
1. Copy the token, which starts with `pk.`, and enter it in the **Access Token** field in Formie. Formie only accepts public tokens, because visitors’ browsers use it.
1. Optionally, enter **Countries** to only suggest addresses in those countries, such as `au,nz`, and a **Language** for suggestions, such as `en`.

### Step 3. Field Setting
1. Go to the form you want to enable this integration on.
1. Add an **Address** field to your form.
1. Enable the **Auto-Complete** sub-field option.
1. Select Mapbox for the **Auto-Complete Integration**.

Once a visitor has typed three characters, Formie lists matching addresses under the Auto-Complete field. Picking one, with the mouse or the arrow keys and Enter, fills in the address, city, state, postcode and country. Mapbox bills a visitor’s searches and the address they pick as one session.
