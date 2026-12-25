# How to Manually Set the Page for a Form

Visitors complete a multi-page form in order, so you can’t open a new form partway through. When different visitors need different pages, such as residential and commercial customers, you can send each of them down the right path with page conditions and a link that answers the first question for them.

## Prerequisites

- A multi-page Formie form
- [Rendering Forms](/templates/rendering-forms) or [Rendering Pages](/templates/rendering-pages) on the front end
- [Conditions](/forms/conditions)

## Why You Can’t Skip Ahead

Formie records the page each visitor is up to, and rejects a submission from any later page with “The requested page is unavailable.” This stops anyone from skipping the required questions on earlier pages.

`form.setCurrentPage()` only changes which page is displayed. It doesn’t change the page the visitor is up to, so a new visitor who is shown page 3 can’t submit it. Formie’s `formie/submissions/set-page` action follows the same rule. It can move a visitor back to any earlier page or on to the next one, but it can’t jump over a page.

## Choose the Path from the First Page

Suppose you have an enquiry form where some pages apply to residential customers and others to commercial customers. Ask which one they are on the first page, then show only the pages that apply.

1. On the first page, add a required Radio field named **Customer Type** with the option values `residential` and `commercial`.
2. In the field’s settings, set **Prefill Query Parameter** to `customerType`.
3. On each residential page, add a [page condition](/forms/conditions) that shows the page when **Customer Type** **is** `residential`.
4. On each commercial page, add a condition that shows the page when **Customer Type** **is** `commercial`.
5. Leave pages that apply to everyone without conditions.

Render the form as usual:

```twig
{{ craft.formie.renderForm('enquiry') }}
```

Visitors who choose **Commercial** go straight from the first page to the first commercial page.

## Answer the First Question from a Link

With **Prefill Query Parameter** set, a link can choose the customer type before the visitor starts. Use this for campaign links, or for buttons on another page of your site:

```twig
<a href="{{ url('enquiry', { customerType: 'residential' }) }}">I’m a residential customer</a>
<a href="{{ url('enquiry', { customerType: 'commercial' }) }}">I’m a commercial customer</a>
```

The form still opens on its first page, with the matching option selected. The visitor can change it, so don’t use the value to control access to anything.

## Use Separate Forms for Different Audiences

If the two audiences share few questions, create a form for each and choose between them in the template:

```twig
{% set isCommercial = craft.app.request.getParam('customerType') == 'commercial' %}

{{ craft.formie.renderForm(isCommercial ? 'commercialEnquiry' : 'residentialEnquiry') }}
```

Each form opens on its own first page, so no one has to go through questions meant for someone else.

## Let Visitors Go Back

You don’t need custom code to return to an earlier page. Turn on **Show Back Button** in a page’s settings, or **Display Page Tabs** on the form’s **Appearance** tab, and visitors can go back to earlier pages.
