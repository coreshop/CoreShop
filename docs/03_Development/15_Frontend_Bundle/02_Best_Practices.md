# Best Practices for Frontend in CoreShop

We learned a lot over the years and want to share our best practices with you. This guide will help you to get the most 
out of CoreShop and to avoid common pitfalls.

## Server Side Rendering
If you do PHP Server Side Rendering with Twig, you should enable the Frontend Bundle in bundles.php:

```php
// config/bundles.php
return [
    // ...
    CoreShop\Bundle\FrontendBundle\CoreShopFrontendBundle::class => ['all' => true],
];
```

### Templates
Symfony allows to override Bundle templates by placing them in the `templates` directory. This is something we don't recommend!
We, at CoreShop, sometimes change Templates, add templates, or rename them. Sometimes on accident, sometimes on purpose.

To not run into any issues with CoreShop Demo Files to be loaded, we recommend to copy the Templates from the Demo Frontend.
There is also a new command for that:

```bash
php bin/console coreshop:frontend:install
```

This will copy all the templates from CoreShop into `coreshop` and it also replaces all the Bundle Prefixes. That way, you
can be sure that you are using the correct templates.

This command also creates a configuration to change the `TemplateConfigurator` to use your app template paths and not the
FrontendBundle paths.

### Links to the current page

Listings link to the page they are on with other query parameters (list/grid view, pagination). Use
`pimcore_url(coreshop_current_route_parameters()|merge({'page': 2}))`: `pimcore_url()` alone regenerates the current
route from the query parameters only, which fails for routes with path parameters (the legacy category route
`/{name}~c{category}`). `coreshop_current_route_parameters()` returns the path parameters of the current route and
nothing for the URL slugs of data objects.

### Actions that change data: POST forms with a CSRF token

A link (`<a href>`, a GET request) must never change data: another site can make the browser of a logged-in
customer follow it (an image, a link in a mail). The actions of the storefront that change the cart, the wishlist or
the account are POST forms with a CSRF token, and their routes only accept POST:

| Route | Token id | Rendered by |
|-------|----------|-------------|
| `coreshop_cart_remove` | `coreshop_cart_remove` | `Cart/Summary/_items` (forms) + `Cart/Summary/_item` (buttons), `Cart/_widget` |
| `coreshop_cart_remove_price_rule` (field `code`) | `coreshop_cart_remove_price_rule` | `Cart/Summary/_items` (forms) + `Cart/Summary/_rules` (buttons) |
| `coreshop_cart_create_quote` | `coreshop_cart_create_quote` | `Cart/summary` ("Request a quote") |
| `coreshop_customer_address_delete` | `coreshop_customer_address_delete` | `Customer/addresses` |
| `coreshop_wishlist_remove` | `coreshop_wishlist_remove` | `Wishlist/summary`, `Product/detail`, `Product/_preview`, `Category/_grid`, `Category/_list` |
| `coreshop_cart_remove` from the summary step | `coreshop_cart_remove` | `Checkout/steps/summary` (forms) + `Common/Order/_item` (buttons) |
| `coreshop_checkout_do` (places the order; query `_token`) | `coreshop_checkout_do` | issued by `SummaryCheckoutStep` after the summary form was submitted |
| `coreshop_switch_currency` (changes the cart's currency) | `coreshop_switch_currency` | `Currency/_widget` (one form per currency of the store, the entry is the button) |

```twig
<form method="post" action="{{ path('coreshop_wishlist_remove', {item: item.id|coreshop_string}) }}">
    <input type="hidden" name="_token" value="{{ csrf_token('coreshop_wishlist_remove') }}">
    <button type="submit">{{ 'coreshop.ui.remove'|trans }}</button>
</form>
```

Forms cannot be nested: the items and vouchers of the cart page are inside the cart form, so their remove buttons
point to forms rendered after it with the `form` attribute (`<button type="submit" form="coreshop-cart-remove-42">`).
A `formaction` button inside the cart form would not do: it would become the default button of the form, and Enter in
a quantity field would remove the first item. A request without a valid token changes nothing: the customer lands on
the cart (wishlist) with the message `coreshop.ui.error.invalid_csrf_token`. Selecting and deleting named carts
(`coreshop_cart_list`) and the other forms of the storefront are Symfony forms with their own token — including the
forms of the checkout steps and of the revise page (`csrf_protection: true`; `AbstractResourceType` turns it off for
API forms, so a storefront form type based on it has to turn it on). A custom last checkout step that leads to
`coreshop_checkout_do` passes `_token` with `csrf_token('coreshop_checkout_do')`.

The deprecated pay route `/pay/{order}` with the numeric id pays only orders of the logged-in customer; links for
guests and mails use `/pay/{token}` (`coreshop_payment_token`), the thank-you and revise pages the order token.
`core_shop_order.order_token_lifetime` limits how long these pages answer after the order date, and the payment
routes start no payment for a paid or cancelled order (see
[Payment](../10_Payment/index.md#how-long-the-pay-and-thank-you-pages-are-served)). Controllers of your own that
show an order by its token ask `OrderTokenAccessInterface::isAccessible()` as well.

Logging out is a link with a token as well: templates use `logout_path()` (Symfony adds `_csrf_token` when the
firewall's logout has `enable_csrf: true`, see the installation guide); `/logout` without the token answers 403.

### Currencies and languages

- The currency switcher offers the currencies of the store's countries (`CurrencyRepository::findActiveForStore()`);
  `CurrencyController::switchAction` answers 404 for any other currency and leads back to the page it was posted from
  (the referer of the same host, else the homepage). The chosen currency is a cookie per store; prices are converted
  from the store's currency, every amount on its own (a line total is the converted base total).
- The language switcher (`coreshop_locale_switcher(document)`) links the current route with another `_locale` and
  keeps the query (search term, sort order, page); a product or category page links to its slug in that language,
  with the base URL of the request (front controller, sub directory). A language without slug is not offered.
- Every text of a template goes through the translator (`'coreshop.ui.…'|trans`), also `aria-label`s and the greeting
  of the account menu (`coreshop.ui.greeting` with `%name%`); a language without its own translation shows the fallback
  language (English).

### The customer account

- Account pages (and the quote page) send visitors to the login page with the page as `target`
  (`FrontendController::redirectVisitorToLogin()`); the login form posts it as `_target_path` and the firewall leads
  back after the login. Targets are paths without the base URL (the firewall prepends it) and only of this host.
- Id-based routes check the owner: addresses through `AddressAssignmentManagerInterface::checkAddressAffiliationPermissionForCustomer()`
  (own addresses, or company addresses depending on the address access type), orders and quotes by their customer.
  A foreign or unknown id leads to the address book, the order history or the homepage (quotes).
- A quote belongs to a logged-in customer: the cart's "Request a quote" asks visitors to log in first, the summary step
  offers the quote button to customers with a user only (not to guests).

### Pimcore's full page cache

Pimcore caches every GET page of the default context by host and address and serves it to every later visitor; it
skips only visitors whose PHP session (`$_SESSION`) holds data. Storefront pages depend on more: the cart and the
customer in the header, flash messages, CSRF tokens of forms, the currency (cookie) and a customer who comes back
through "remember me" (cookie, no session yet on the first request). The FrontendBundle's
`FullPageCacheExclusionListener` keeps such pages out of the cache with Pimcore's own switch
(`FullPageCacheListener::disable()`, the reason is sent as `X-Pimcore-Output-Cache-Disable-Reason`):

- before Pimcore looks up the cache: a request with a cookie of `excluded_cookies`, or with a session that holds data
  (read through Symfony's session API, so any session storage works), is neither served from the cache nor stored;
- before Pimcore stores the page: pages of the routes in `excluded_routes`, pages of a logged-in user and pages whose
  request put something into the session are not stored.

```yaml
core_shop_frontend:
    full_page_cache:
        # route names, * as wildcard (defaults: login, register, password reset, cart, checkout, account, wishlist,
        # quotes, orders, payment, currency switch, Payum)
        excluded_routes: ['coreshop_login', 'coreshop_cart_*', 'app_my_account_*']
        # cookie names, * as wildcard (defaults: APP_CORESHOP_REMEMBER_ME, REMEMBERME, _currency_*, _store_id)
        excluded_cookies: ['APP_CORESHOP_REMEMBER_ME', 'REMEMBERME', '_currency_*', '_store_id', 'my_remember_me']
```

A page that renders a form with a CSRF token puts the token into the visitor's session and is therefore never cached:
the product page and every listing with product tiles (add-to-cart and wishlist forms) are not cacheable. Pages
without forms (content pages, empty listings, a search without results) are. The header renders no token for
visitors: the currency switcher only renders its forms when the store has more than one currency, and the mini cart
builds the form of the named carts only for logged-in customers. Add the routes of your own session-dependent pages
to `excluded_routes` and the name of your remember-me cookie (`security.yaml`) to `excluded_cookies`.

### Accessibility

Every form field has a label (`<label>`, or an `aria-label` where the design shows none: search, quantities, voucher
code, the payment provider select, the share link of the wishlist), every image an `alt`, the document its `lang`.
The storefront scenarios check this on the main pages (`crosscutting/accessibility.feature`). Narrow windows (phones)
get Bootstrap's collapsed navigation; the header search has a row of its own there.

## Headless
If you are going headless, you can simply not enable the Frontend Bundle and do whatever need for your Headless API.