# Testing the storefront with Behat

The storefront (FrontendBundle) is tested in a real headless Chrome, like the Studio UI
([Testing the Studio UI](../14_Studio/09_Testing.md)), but with its own profiles. The generic storefront test code
(the storefront page object with requests, form posts, CSRF tokens and browser sessions, the form, flash message,
pagination and header elements, the route completeness check, the hooks, the recording and the run tooling) is part of
the **testing kit** in the TestBundle, which the separate bundles and projects use too: see
[Testing Kit](../16_Testing_Kit/index.md).

| What | Where |
|------|-------|
| Features | `features/ui/frontend/` |
| Profiles | `ui` (environment `test`, `/index_test.php`), `ui_precision` (environment `test_precision`, `/index_test_precision.php`, money factor 1 000 000, tag `@ui_precision`), `ui_cache` (environment `test_cache`, `/index_test_cache.php`, Pimcore's full page cache on, tag `@ui_cache`): the testing kit's templates (`src/CoreShop/Bundle/TestBundle/Resources/config/behat/`), imported by `src/CoreShop/Behat/Resources/config/profiles/*.yml`, which only add the kernel environment |
| Suites | `src/CoreShop/Behat/Resources/config/suites/ui/` (imported by `suites/ui.yml`), one per area |
| Contexts (step definitions) | generic (`StorefrontContext` base, `StorefrontFormContext`, `StorefrontRouteContext`, `HeaderContext`): `src/CoreShop/Bundle/TestBundle/Context/Ui/Frontend/`; CoreShop's (catalog, cart, checkout, …, and its `StorefrontContext` subclass with customers, carts and wishlists): `src/CoreShop/Behat/Context/Ui/Frontend/` |
| Page objects | generic (`StorefrontPage`, `FrontendInteractionTrait`, `AbstractFrontendPage`): `src/CoreShop/Bundle/TestBundle/Page/Frontend/`; CoreShop's pages: `src/CoreShop/Behat/Page/Frontend/` |
| Elements | generic (`FrontendFormElement`, `FlashMessagesElement`, `PaginationElement`, `HeaderElement`): `src/CoreShop/Bundle/TestBundle/Element/Frontend/`; CoreShop's: `src/CoreShop/Behat/Element/Frontend/` |
| CI | `.github/workflows/behat_ui.yml` |

Scenarios are tagged `@ui` plus the tag of their suite (`@cart`, `@checkout`, `@storefront`, ...), precision
scenarios `@ui_precision` in addition. Features tagged `@ui_cache` run (also) in the profile `ui_cache` with the full
page cache on; a feature that only makes sense with the cache (`crosscutting/full_page_cache.feature`) has `@ui_cache`
without `@ui`. They are never tagged `@ui_studio`. `@wip` scenarios (open defects, each with a
comment above it) are skipped by both profiles.

| Suite | Tag | Features | Covers |
|-------|-----|----------|--------|
| `ui_storefront` | `@storefront` | `storefront/` | Every page route renders (route outline and completeness check), the header (mini cart, currency switcher, account menu, search, links), forms, flash messages, the pagination, the shared DB assertions |
| `ui_catalog` | `@catalog` | `catalog/`, `search/` | Homepage (latest products, main menu), category pages (listing, list/grid, sorting, page sizes, paging, subcategories, variants, breadcrumbs, menus, 404s, legacy route), product tiles, search |
| `ui_filter` | `@filter` | `filter/` | Every filter condition type as condition and pre-condition with the MySQL and the OpenSearch worker (same examples, completeness and parity checks), filters with sorting (order key of the filter), paging and the address |
| `ui_homepage` | `@homepage` | `homepage/` | Latest products |
| `ui_category` | `@category` | `category/` | Category listing, menus, sorting, filters |
| `ui_product` | `@product` | `product/` | Product page: 404s, price block per price source (rules, stores, currencies, tax, rounding), stock, add to cart incl. edge cases, units, quantity price ranges, images, texts, breadcrumbs, title/meta, wishlist, variant selection |
| `ui_cart` | `@cart` | `cart/` | Cart: adding, quantities, removing, automatic rules and vouchers of the older features, CSRF protection of the cart actions |
| `ui_cart_rules` | `@cart_rules` | `cart_rules/` | Every cart price rule condition and action as the customer sees it (outline with completeness check), vouchers, the totals block (taxes, rounding, shipping, payment fee), the shipping estimate |
| `ui_multi_cart` | `@multi_cart` | `multi_cart/` | Named carts: create, list, select, delete, foreign carts, CSRF |
| `ui_checkout` | `@checkout` | `checkout/` | Every checkout step and branch: progress bar and step guards, customer step (login, guest, terms, registered email), address step (address book, other shipping address, adding addresses, address formats per country), shipping step (carriers, comment, no carrier, digital products) with every shipping rule condition and action, payment step with every payment provider rule condition and action (fee), summary (items, gifts, price rules, terms, quote, CSRF of placing the order), credit vouchers and zero-total orders, the stored order (items, taxes per rate, adjustments, addresses, carrier, provider, states, payments) |
| `ui_payment` | `@payment` | `payment/` | Where a payment leads per status (test gateway `behat_status`), payment settings of a gateway, revise (pay again, cancel and restore the cart, CSRF), the pay routes (ownership of `/pay/{order}`), the lifetime of the order token and the pay link of paid or cancelled orders (`order_token_lifetime.feature`) |
| `ui_domain_payment` | `@ui_domain` | `payment/` | Concurrent notify and capture (`concurrency.feature`), the revise page as plain HTTP |
| `ui_wishlist` | `@wishlist` | `wishlist/` | Wishlist: product page, tiles, removing (CSRF), share link in another browser session, read-only shared view, the wishlist across the login |
| `ui_login` | `@account_login`, `@account_logout` | `account/` | Login, logout |
| `ui_register` | `@account_register` | `account/` | Registration |
| `ui_reset` | `@account_reset` | `account/` | Password reset |
| `ui_customer_profile` | `@customer_profile` | `account/profile/` | Profile, addresses, password |
| `ui_account` | `@account` | `account/` | The account: login (targets, wrong credentials, remember me), logout (CSRF), login-required pages, registration (all fields, guest upgrade, newsletter double opt-in, validation), password reset end to end (mail link, single use, expiry), personal information, password, address book (countries, states, "/" streets, default address), order history and detail, ownership and CSRF of every account action |
| `ui_quote` | `@quote` | `quote/` | Quotes from the cart and from the summary step, the quote page, guards (visitor, guest, empty cart, no address), ownership |
| `ui_context` | `@context` | `context/` | Currencies (switcher, conversion and rounding, cart, checkout and order in the chosen currency, persistence over the login, POST/CSRF, currencies the store does not offer), stores (prices, products, carts, carriers and payment providers per store, the store of a Pimcore site by the host), languages (switcher with slugs and query, German storefront texts, completeness of the German translations, money format), country and taxes |
| `ui_crosscutting` | `@crosscutting` | `crosscutting/` | Pimcore's full page cache (profile `ui_cache`: what is cached, what never, no state of another visitor, remember me), page titles and meta/Open Graph tags of products, categories and documents, every tracker for every tracked action (data layer, gtag, analytics.js), a phone-sized window (collapsed navigation, search, mini cart, checkout), basic accessibility of the main pages, cart and checkout with six decimals (profile `ui_precision`), the last routes of the security sweep (fragments, Payum) |
| `ui_notification` | `@notification` | `notification/` | The mails as the customer gets them: the mail documents and rules of the installation (registration, password reset, newsletter, order confirmation, shipping, comments, German mails), every notification rule condition and action type (completeness check), recipients, cc, bcc, "do not send to the designated recipient", inactive rules, languages without document, attachments |

## Running the scenarios

The storefront goes through the test front controllers, so any web server that serves `public/` will do. Run it
without the debug kernel, it is much faster (see [Speed](../14_Studio/09_Testing.md#speed)); after changing
configuration, translations, Twig templates or PHP code, warm the cache up again and restart the server.

```bash
vendor/bin/bdi detect drivers

APP_ENV=test APP_DEBUG=0 bin/console cache:warmup --no-debug
APP_ENV=test_precision APP_DEBUG=0 bin/console cache:warmup --no-debug
APP_ENV=test_cache APP_DEBUG=0 bin/console cache:warmup --no-debug
APP_DEBUG=0 symfony server:start --port=9080 --dir=public --no-tls

# one suite
CORESHOP_SKIP_DB_SETUP=1 vendor/bin/behat -c behat.yml.dist -p ui --suite ui_storefront
# one feature (the suite is needed when a feature matches the tags of several suites)
CORESHOP_SKIP_DB_SETUP=1 vendor/bin/behat -c behat.yml.dist -p ui --suite ui_storefront features/ui/frontend/storefront/header.feature
# precision
CORESHOP_SKIP_DB_SETUP=1 vendor/bin/behat -c behat.yml.dist -p ui_precision
# with Pimcore's full page cache on (warm up APP_ENV=test_cache like test_precision)
CORESHOP_SKIP_DB_SETUP=1 vendor/bin/behat -c behat.yml.dist -p ui_cache --suite ui_crosscutting
```

See [Tests](../../01_Getting_Started/04_Tests.md) for installing Pimcore and CoreShop into the test database. Settings
of `config/packages/test/config.yaml`:

- Pimcore's full page cache is disabled in `test` (only the debug kernel skips it otherwise). The environment
  `test_cache` (`config/packages/test_cache/config.yaml`, front controller `public/index_test_cache.php`, profile
  `ui_cache`) is `test` with the cache on, as in production: its scenarios prove that cached pages never show the
  state of another visitor (see [Pimcore's full page cache](02_Best_Practices.md#pimcores-full-page-cache)).
- One session store for every test environment (`%kernel.cache_dir%/../sessions` instead of a directory per
  environment): the browser has one `MOCKSESSID` cookie per host, and requests without the front controller of the
  profile (`/favicon.ico`) reach `index.php` (environment `test`), which otherwise found no session, saved it empty and
  cleared the cookie of a `test_precision`/`test_cache` session.
- The debug store context is enabled (`core_shop_store.debug: true`; scenarios switch the store with the `_store_id`
  cookie).

The hooks purge the database before every scenario: every scenario creates the store, products, customers, ... it
needs (`Given` steps). Pages are reached through routes, there are no documents. A shop page answers 500 while no store
exists — the first `Given` of every scenario creates one.

Failed steps leave a screenshot and the page source in `etc/build/`, the errors of the web server are in `var/log/`.

### Lanes and CI

CI (`behat_ui.yml`) spreads the suites of the `ui` profile over four shards by their number of scenarios
(`.github/bin/behat-shard.php --profile=ui`); a new suite only has to be imported in `suites/ui.yml`. The precision
scenarios run on the first shard after the others, with `PANTHER_EXTERNAL_BASE_URI` pointing to
`index_test_precision.php`; the full page cache scenarios (profile `ui_cache`) on the second shard, with
`index_test_cache.php`. The web server runs with `APP_DEBUG=0` and an OPcache sized for Pimcore, like the Studio
workflow.

Locally the storefront scenarios can run in parallel lanes exactly like the Studio scenarios
([Running suites in parallel locally](../14_Studio/09_Testing.md#running-suites-in-parallel-locally)), with the run
tooling of the testing kit ([Running the tests](../16_Testing_Kit/02_Running.md): `coreshop-testkit all 6 frontend`). Things a lane
must keep for itself in addition: the public directory of assets and thumbnails (`pimcore.asset.storage`,
`asset_cache`, `thumbnail`, `document_static` point into a public directory per lane, which the lane's web server
serves) — the purge hook deletes all assets before every scenario. Sessions (mock files in the cache directory), the
notification rule log and the Pimcore email log are per lane through the cache directory and the storages already.

### Videos of the scenarios

`BEHAT_RECORD=1` records every scenario of the profiles `ui` and `ui_precision` (and `ui_studio`) as a video with the
current step below the page and a green/red result card at the end; `var/behat-videos/latest/index.html` lists them by
profile, area and feature, with one video per feature. Nothing changes without the variable.

```bash
BEHAT_RECORD=1 CORESHOP_SKIP_DB_SETUP=1 vendor/bin/behat -c behat.yml.dist -p ui --suite ui_cart
open var/behat-videos/latest/index.html
```

It needs Node.js >= 22 and ffmpeg; how it works, the variables and what it costs are described in
[Recording the scenarios as videos](../14_Studio/09_Testing.md#recording-the-scenarios-as-videos). Storefront pages
mostly change on navigation, so their videos have few frames and are small; the timing is real (a page that stays
unchanged for two seconds stays two seconds in the video).

## How the tests find things

The storefront renders on the server. Clicking a link or a submit button loads a new document; right after the click
the old document is still there and complete, and the next lookup would find (or miss) elements on the page that is
being left. Every navigating interaction therefore goes through `DriverHelper::waitForNavigation($session, $action)`
(TestBundle): it marks the current document, runs the action and waits until a new document has loaded.
`DriverHelper::waitForPageToLoad()` alone is only for interactions that stay on the page.

Pages and elements use `FrontendInteractionTrait` (testing kit, `src/CoreShop/Bundle/TestBundle/Page/Frontend/`), which polls instead of
sleeping:

| Helper | Purpose |
|--------|---------|
| `testAttribute('name', 'value')` | CSS selector of a test attribute: `[data-test-name="value"]`, without a value `[data-test-name]` |
| `waitUntil($condition, $message, $timeout, $previous)` | Polls a condition every 50 ms (default timeout 10 s); exceptions count as "not yet" |
| `waitForVisible($css, $scope)` / `findVisible()` / `hasVisible()` | The first visible match, waiting / without waiting |
| `waitForElement($css, $scope)` | The first match, visible or not (contents of closed dropdowns) |
| `interactUntil($interact, $hasEffect, $message)` | Repeats an interaction every 2 s while its effect is missing (never once it is there) — for clicks that can get lost; never use "the click did not throw" as the effect |
| `navigate($action, $description)` | Runs an action that loads another page and waits for it, fails when no navigation happens |
| `clickAndNavigate($element)` | Scrolls the element to the middle of the window, clicks it and waits for the next page |
| `clickWhenUncovered($element)` | Clicks, waiting while another element covers it (the flash messages slide through the lower right corner for a few seconds); `clickAndNavigate()` uses it |
| `typeInto($input, $value)` | Sets the value of an input until the browser has it |
| `setChecked($input, $checked)` | Checks/unchecks a checkbox or chooses a radio until the browser shows the state |
| `scrollToCenter($element)` | Scrolls an element instantly into the middle of the window: elements at the bottom edge get their clicks intercepted, and Bootstrap's `scroll-behavior: smooth` would still move the page under a click (a click meant for a checkbox once hit the submit button below it) |
| `openDropdown($toggle)` | Opens a Bootstrap dropdown and returns its menu |
| `textOf($element)` | Text content, also of hidden elements (WebDriver returns visible text only) |
| `responseStatus()` | HTTP status of the current document (Navigation Timing; the last response of a redirect chain) |
| `currentRoute()` | Route of the current page as printed by the layout (`data-test-page`) |

Elements are located by `data-test-*` attributes. The templates print them with
`coreshop_test_html_attribute('name', value)` (HTML) and `coreshop_test_form_attribute('name', value)` (the `attr`
option of a form widget); both print nothing outside of environments starting with `test`, so projects never see them.
The storefront uses `data-test-*`, not Studio's `data-testid`. They are attributes only: projects override these
templates, so adding a hook must never restructure the markup. Form fields need no hook, they are found by their
Symfony field names (see [forms](#forms-storefrontformcontext)).

Test attributes for the shared steps (besides the many page specific ones the existing page objects use):

| Attribute (value) | Template | Element |
|-------------------|----------|---------|
| `page` (route name) | `layout.html.twig` | `<main>` of every page; slug pages print their dynamic route (`data_object_<id>_0_/en/t-shirt`) |
| `page-content` (`customer-profile`, `customer-orders`, `customer-order-detail`, `customer-addresses`, `customer-address`, `customer-settings`, `customer-change-password`, `newsletter-confirmation`, `register`, `password-reset-request`, `password-reset`, `search`, `cart-list`) | `Customer/*`, `Register/*`, `Search/search`, `Cart/list_storage_lists` | Main element of a page without another hook |
| `header`, `home-link`, `wishlist-link`, `cart-list-link` | `Header/*` | The header and its links |
| `header-account-link`, `header-cart-link`, `header-checkout-link`, `login-link`, `register-link`, `logout-button` | `Customer/_header`, `Header/_header`, `Customer/_userwidget` | Navigation links (logged in / visitor) |
| `mini-cart`, `mini-cart-toggle`, `mini-cart-count`, `cart-total` | `Cart/_widget` | Mini cart, its button, the number of items, the total next to the icon |
| `mini-cart-item` (product name), `mini-cart-item-quantity`, `mini-cart-item-total`, `mini-cart-item-remove` (product name) | `Cart/_widget` | Items of the open mini cart |
| `mini-cart-subtotal`, `mini-cart-total`, `mini-cart-cart-link`, `mini-cart-checkout-link` | `Cart/_widget` | Totals and links of the open mini cart |
| `currency-selector`, `currency-current` (ISO code), `currency-selector-code` (ISO code) | `Currency/_widget` | Currency switcher (every entry is the button of a POST form with the token `coreshop_switch_currency`) |
| `locale-selector`, `locale-current` (locale), `locale-selector-code` (language) | `Header/_topbar_buttons` | Language switcher: every valid language, linking the current route with another `_locale`, the slug of the object in that language or the translated document |
| `account-menu`, `account-menu-toggle`, `account-menu-greeting`, `account-menu-link` (route name) | `Customer/_userwidget` | Account menu of a logged in customer |
| `search-input`, `search-submit` | `Search/_widget` | Search of the header |
| `flash-message` (`success`, `danger`, `info`, `warning`) | `Common/Macro/messages` | Flash messages and form errors rendered as messages |
| `pagination`, `pagination-page` (number), `pagination-current`, `pagination-previous`, `pagination-next` | `Common/paginator` | Pagination of category and search listings |
| `product-tile` (product name), `product-tile-price` | `Product/_latest`, `Product/_preview`, `Category/_grid`, `Category/_list` | A product in a listing |
| `category-name` (category name) | `Category/index` | Heading of a category |
| `view-list`, `view-grid`, `view-active` (`list`, `grid`), `order-selection`, `per-page-selection` | `Category/index` | List/grid toggle (the active one carries `view-active`), sort order and page size selects |
| `breadcrumbs`, `breadcrumb` (name) | `Category/index` | Breadcrumbs of a category page |
| `category-menu-top` (name), `category-menu-top-child` (name) | `Category/_menu` | Main menu: first-level entries, entries of their dropdown (the category itself, then its children) |
| `category-menu-left` (name), `category-menu-left-active` | `Category/_menu-left` | Category menu of the left column (first level, children of the active category) |
| `filter-condition` (field name or label), `filter-type` (template), `filter-option` (value) | `Category/filter/_*` | A filter condition and its options |
| `filter-range-min`, `filter-range-max`, `category-filter-submit` | `Category/filter/_range`, `Category/index` | Inputs of a range condition, the submit button of the filter |
| `cart-summary-line` (`subtotal`, `subtotal-excl`, `discount`, `discount-excl`, `shipping`, `shipping-excl`, `tax`, `payment-fee`, `total-tax`, `total`, `voucher-payment`, `amount-to-pay`, `comment`), `cart-summary-tax` (tax name), `cart-summary-voucher` (code of a `voucher-payment` line), `amount-to-pay` | `Cart/Summary/_summary`, `Checkout/steps/summary/_summary`, `Common/Order/_voucher_payments` | A line of the totals of the cart and of the summary step (the cart shows the payment fee too); what a credit voucher pays and the amount to pay follow the total |
| `cart-item-row` / `cart-item-name` (item name), `cart-item-unit-price`, `cart-item-total-price`, `cart-item-quantity-input`, `cart-remove-button` (item name) | `Cart/Summary/_item` | An item of the cart page; the remove button is a `<button>` of a POST form (see below) |
| `csrf-token` (token id: `coreshop_cart_remove`, `coreshop_cart_remove_price_rule`, `coreshop_wishlist_remove`, `coreshop_cart_create_quote`, `coreshop_customer_address_delete`, `coreshop_switch_currency`) | `Cart/Summary/_items`, `Cart/_widget`, `Wishlist/summary`, `Product/detail`, `Product/_preview`, `Category/_grid`, `Category/_list`, `Currency/_widget` | The hidden CSRF token of an action form (for crafted requests, `{csrf_token:...}`) |
| `shipping-calculator`, `shipping-calculator-carrier` (carrier name), `shipping-calculator-price`, `shipping-calculator-free`, `shipping-calculator-no-carrier` | `Cart/ShipmentCalculator/_widget` | The shipping estimate of the cart page (form `coreshop_shipping_calculator`, posted and replaced by `shop.js`) |
| `wishlist-items`, `wishlist-item-row` / `wishlist-item-name` (product name), `wishlist-empty`, `share-wishlist-link` | `Wishlist/summary` | The wishlist page (the shared view has no remove buttons and no share link) |
| `named-cart` (cart name, "My Cart" without one), `cart` (radio, cart name), `name`, `total`, `cart-select-button`, `cart-delete-button` | `Cart/list_storage_lists` | The cart list of multi-cart |
| `cart-price-rule` (rule name), `cart-price-rule-discount`, `cart-price-rule-remove` (voucher code) | `Cart/Summary/_rules`, `Checkout/steps/summary/_rules` | Cart price rules and vouchers applied to the cart |
| `cart-item-gift` (item name), `cart-checkout-button`, `cart-continue-shopping` | `Cart/Summary/_item`, `Cart/summary` | Gift items, buttons of the cart page |
| `checkout-steps`, `checkout-step` (step identifier) with `checkout-step-state` (`current`, `done`, `open`) | `Checkout/_order-steps` | Progress bar of the checkout (also on the cart page) |
| `checkout-error` | `Checkout/layout` | The error of a step that could not be committed (no carrier chosen, terms not accepted, ...) |
| `add-invoice-address`, `add-shipping-address` (footer around the link), `no-address-found` | `Checkout/steps/address_customer` | Links of the address step to add an address and come back, the message of a customer without addresses |
| `carrier` (carrier identifier), `carrier-label`, `carrier-price`, `carrier-description`, `carrier-select` (radio), `no-carrier` | `Checkout/steps/shipping` | The carriers of the shipping step, the message when no carrier ships the cart |
| `order-item` (item name), `order-item-quantity`, `order-item-unit-price`, `order-item-total`, `order-item-gift`, `cart-remove-button` (item name, summary step only) | `Common/Order/_item` | Items of the summary step, the thank-you page, the revise page, the order detail and the quote |
| `order-invoice-address`, `order-shipping-address` | `Common/order_detail` | Addresses on the thank-you page, the revise page and the order detail |
| `checkout-step-content` (step identifier) | `Checkout/layout` | Content of the current checkout step |
| `invoice-address-panel`, `shipping-address-panel` | `Checkout/steps/address_customer` | Address cards of the address step (filled by JavaScript) |
| `summary-invoice-address`, `summary-shipping-address` | `Checkout/steps/summary` | Addresses on the summary step |
| `order-detail` (order number) | `Common/order_detail` | Order details on thank-you, revise and account order pages |
| `order-row` (order number), `order-date`, `order-total`, `order-state`, `order-detail-link` (order number) | `Customer/orders` | Order history |
| `address-row` (street), `address-street`, `address-number`, `address-postcode`, `address-city`, `address-country` (cells), `addresses-link` / `address-delete` (street: edit link, delete button of a POST form), `address-add` | `Customer/addresses` | Address book |
| `login-form` | `Security/_login-form` | Login form (login page and customer step of the checkout) |
| `quote-detail` (quote number), `quote-items`, `quote-empty` | `Quote/show` | Quote detail (items, totals and addresses with the attributes of the order pages) |
| `cart-create-quote-button` | `Cart/summary` | "Request a quote" (POST form with the token `coreshop_cart_create_quote`) |
| `product-name` (name), `product-ean` (EAN), `product-brand` (manufacturer), `product-short-description`, `product-description`, `product-stock` (`in-stock`, `out-of-stock`) | `Product/detail` | Texts and stock badge of the product page |
| `product-price-block`, `product-price` (formatted price), `product-original-price` (struck-through price before the discount), `product-discount` ("(-€10.00)"), `product-price-tax-label` (`incl`, `excl`), `product-tax-line` | `Product/detail`, `Common/Macro/product_price` | Price block and tax line (the macro is also used by the product tiles) |
| `product-default-unit-label`, `product-additional-unit` (unit name), `product-unit-price-<unit name>`, `product-additional-unit-conversion` | `Common/Macro/product_price` | Unit prices of a product with unit definitions |
| `product-quantity-price-range` (unit name or ""), `product-quantity-price-rule-start` / `-price-inc` / `-price-exc` (values), `product-quantity-price-rule-note`, `product-quantity-price-rule-best-offer` | `ProductQuantityPriceRanges/quantity_price_ranges_volume` | Rows of the quantity price ranges table |
| `product-image` / `product-image-thumbnail` (file name) | `Product/detail` | Slides of the gallery and its thumbnails |
| `breadcrumbs`, `breadcrumb` (name) | `Product/detail` | Breadcrumbs of the product page (like the category page) |
| `add-to-cart`, `quantity`, `unit`, `add-to-cart-not-available`, `add-to-wishlist`, `wishlist-remove-button` (product name) | `Product/_addToCart`, `Product/_addToWishlist`, `Product/detail` | Add-to-cart form (the button is disabled with the `add-to-cart-not-available` hint for a tracked product without stock), wishlist buttons |
| `attribute-group-name` (group name), `attribute-name` (attribute name), `attribute` / `attribute-label` (attribute id) | `Product/_variants`, `Product/attributes/detail/_color`, `_text` | Variant selector |

## Available steps

Values and names are captured with their quotes, like the Studio steps: the argument transformations of the setup
contexts would otherwise turn bare words (`customer`, `product…`, `cart…`) into entities. Every `ui` suite contains the
shared contexts below (`coreshop.behat.context.ui.storefront`, `…ui.storefront_header`, `…ui.storefront_form`,
`…domain.resource_data`, `…domain.sale_data`, `…domain.storefront_data`, `…setup.storefront_account`,
`…hook.storefront_state`); `ui.storefront_routes` is in `ui_storefront` only.

### Pages and routes (`StorefrontContext`)

```gherkin
# visitor does nothing; an email logs in as that user (like "I am logged in as")
Given I browse the storefront as "visitor"
Given I browse the storefront as "john@example.com"
# prepares the session through the storefront: "an empty cart", "the product in my cart",
# "the product in my wishlist" (the product of the scenario; the wishlist is stored as "wishlist")
Given I start my visit with "the product in my cart"
When I open the storefront route "coreshop_cart_summary"
# parameters as a query string; {key.path} is a property of an entry of the shared storage
When I open the storefront route "coreshop_customer_address_edit" with "name={address.street}&address={address.id}"
When I open the storefront route "coreshop_search" with "coreshop[text]=Shirt"
# the slug of a data object of the shared storage, optionally with a query string
When I open the storefront route "link of category" with "type=grid&perPage=5"
When I open the storefront path "/en/shop/cart"
Then the storefront should answer with status 200
Then I should be on the storefront route "coreshop_login"
Then I should be on the storefront route "/^data_object_\d+_/"
Then I should be on the storefront path "/en/shop/cart"
# the query of the current address, parameters and list values in any order; "" for none
Then the storefront address should have the query "type=grid&sort=name_desc&sku[]=SKU-1"
# a test attribute, with "=value" for a value
Then the storefront page should show "checkout-step-content=address"
Then the storefront page should not show "cart-items"
Then the storefront page should show "product-tile" 5 times
```

In parameters and queries, `{category:Shoes}` / `{manufacturer:Nike}` is the id of the data object with that key
(`ObjectIdPlaceholderTrait`; fixtures get their name as key): `When I open the storefront route
"coreshop_category_list" with "name=shoes&category={category:Shoes}"`.

### Crafted requests and a second browser (`StorefrontContext`)

Data-changing actions of the storefront are POST forms with a CSRF token. To prove that a link or a form of
another site changes nothing, a scenario sends the request from the browser (same origin, with the session
cookie, redirects followed) and then checks the database:

```gherkin
When I send a GET request to the storefront route "coreshop_cart_remove" with "cartItem={cart_item:T-Shirt}"
Then the storefront should have answered the request with status 405
# form data as a query string; {csrf_token:<id>} is the token the page renders for an action
# (data-test-csrf-token), {form_token:<form name>} the token of a Symfony form of the page
When I send a POST request to the storefront route "coreshop_wishlist_remove" with "item={wishlist_item:Hat}" and the form data "_token={csrf_token:coreshop_wishlist_remove}"
Then the storefront should have redirected the request to the storefront route "coreshop_index"
# a form of the page with its values (token included) and some fields replaced; "<button>=" clicks a button
When I post the storefront form "coreshop" directly with "list={named_cart:Jane's Cart}&deleteList="
```

Placeholders for ids of what the storefront created (`StorefrontDataContext::replaceStorefrontPlaceholders()`,
in route parameters and form data): `{cart_item:<item name>}` (latest cart having such an item),
`{wishlist_item:<product>}`, `{cart_of:<email>}` (latest cart of a customer), `{named_cart:<name>}`,
`{order_of:<email>}` / `{order_token_of:<email>}` (id / token of the latest order of a customer), `{quote_of:<email>}`
(id of the latest quote of a customer), `{address_of:<email>:<street>}` (id of the address of a customer with that
street).

```gherkin
# where a request ended after its redirects, with route parameters
Then the storefront should have redirected the request to the storefront route "coreshop_order_revise" with "token={order_token_of:john@example.com}"
```

Another browser session — a second visitor, another device of the same customer — keeps the cookies of the
current session under its name (the first one is "main") and starts without cookies:

```gherkin
Given I switch to the browser session "friend"
And I browse the storefront as "jane@example.com"
When I switch to the browser session "main"
```

`StorefrontPage(Interface)` is the page object behind them: `openRoute()`, `openPath()`, `generatePath()`,
`getResponseStatus()`, `getCurrentRoute()`, `getCurrentPath()`, `hasTestElement()`, `countTestElements()`,
`describe()` (title, status, route and the start of the text, for failure messages), `sendRequest()`,
`postFormDirectly()`, `getFormToken()`, `getCsrfToken()`, `switchBrowserSession()`, `resetBrowserSessions()`.

### Flash messages (`FlashMessagesElement`)

```gherkin
Then I should see the success message "New Address has been successfully created"
Then I should see the error message "Invalid credentials."
Then I should see the info message "..."
Then I should see no storefront messages
```

The text is compared by "contains". Global messages (`coreshop_global_*`) are rendered by the layout on every page,
`success`/`error` messages only by pages that include `Common/flash_messages.html.twig` (cart, login, account,
wishlist, ...); elsewhere they stay queued and appear on a later page. `FlashMessagesElementInterface`:
`getMessages()` (`[{type, text}]`), `waitForMessage($type, $text)`, `hasMessage($type, $text)`. The older
`NotificationCheckerInterface` (TestBundle) still works for the existing steps.

### The header (`HeaderContext`, `HeaderElement`)

```gherkin
Then the mini cart should show 1 item
Then the mini cart should show the total "€10.00"
Then the mini cart should list:
  | name    | quantity | total  |
  | T-Shirt | x1       | €10.00 |
Then the mini cart should show the subtotal "€10.00" and the total "€10.00"
When I remove "T-Shirt" from the mini cart
When I go to the cart from the mini cart
When I go to the checkout from the mini cart
Then the storefront currency should be "EUR"
Then the storefront should offer the currencies "EUR, GBP"
When I switch the storefront currency to "GBP"
Then the storefront language should be "en"
Then the storefront should offer the languages "en, de, fr"
When I switch the storefront language to "de"
Then I should be logged in to the storefront
Then I should not be logged in to the storefront
Then the account menu should greet "Hi, John Doe"
Then the account menu should offer "Profile, Order History, Addresses, Personal Information, Change Password"
When I open "Addresses" in the account menu
When I log out of the storefront
When I search the storefront for "Shirt"
# links: home, wishlist, cart list, cart, checkout, account, login, register
When I follow the "register" link of the header
Then the header should offer the "login" link
Then the header should not offer the "account" link
```

The currency switcher lists the currencies of the countries of the store (`CurrencyRepository::findActiveForStore()`):
a second currency needs a country (`the site has a country "Great Britain" with currency "GBP"`, `the country "Great
Britain" is valid for store "Austria"`).

### Forms (`StorefrontFormContext`)

Any Symfony form of the storefront is addressed by its name (the `name` of `<form>`: `customer` for the registration,
`coreshop` for most others, `""` for the unnamed login form) and its fields by their path (`email.first`,
`address.country`, `user.plainPassword.first`). `FrontendFormElement` turns the path into the HTML name
(`customer[address][country]`) and detects the widget: text inputs and textareas take the value, selects the label or
value of an option (comma separated for a multiple select), a single checkbox `true`/`false`, radios and checkbox
groups the label(s) or value(s) of the option(s). Forms inside the page content win over forms of the header with the
same name (the search widget is a `coreshop` form, too).

```gherkin
When I fill in the storefront form "customer" with:
  | firstname        | John             |
  | email.first      | john@example.com |
  | address.country  | Austria          |
  | termsAccepted    | true             |
When I fill in "lastname" of the storefront form "customer" with "Doe"
When I submit the storefront form "customer"
# a submit field of the form or the text of a button
When I submit the storefront form "coreshop" with the button "submitOrder"
Then the field "lastname" of the storefront form "customer" should show the error "This value should not be blank."
Then the field "firstname" of the storefront form "customer" should show no error
Then the storefront form "customer" should show the error "..."
Then the storefront form "customer" should show no errors
Then the field "firstname" of the storefront form "customer" should have the value "John"
Then the field "address.country" of the storefront form "customer" should offer "Austria"
Then the storefront form "customer" should not have the field "firstname"
```

An expected error written as `/regular expression/` is matched as such (for messages with quotes, which a step
argument cannot hold): `Then the storefront form "guest" should show the error "/^This email is already registered\./"`.

The errors of a field are those rendered next to it (the largest ancestor of the field that contains no other field):
`.form-error-message` (`Common/theme`), `.invalid-feedback` (Bootstrap 5) or a danger message (`Form/theme`).
`FrontendFormElementInterface`: `fill()`, `fillAll()`, `getValue()`, `getChoices()`, `hasField()`, `getErrors()`,
`getAllErrors()`, `submit()`.

### The pagination (`PaginationElement`)

```gherkin
Then the pagination should offer the pages "1, 2"
Then the pagination should show page "2" as the current one
Then the pagination should offer a previous page
Then the pagination should not offer a next page
Then there should be no pagination
When I go to page "1" of the pagination
When I go to the next page of the pagination
When I go to the previous page of the pagination
```

`PaginationElementInterface` also has `getPageUrl($page)` (page 1 links without `page`).

### The catalog (`CatalogContext`)

Product listings (category pages, search results, the latest products of the homepage) through
`ProductListingElement`, the main menu, the category menu and the breadcrumbs through `CategoryNavigationElement`.
Lists are comma separated; products are addressed by name (`data-test-product-tile`).

```gherkin
# the slug of a category, optionally with a query string
When I open the category "Shoes" in the storefront
When I open the category "Shoes" in the storefront with "type=grid&sort=name_desc"
# the tiles in the order shown / in any order / none
Then the listing should show the products "Shirt A, Shirt B"
Then the listing should show the products "Shirt B, Shirt A" in any order
Then the listing should show no products
Then the product tile "Plain Shirt" should show the price "€120.00"
# a discounted price and the struck-through price before the discount (or the retail price)
Then the product tile "Sale Shirt" should show the price "€108.00" instead of "€120.00"
Then the product tile "Sold Out Shirt" should not offer adding it to the cart
When I add the product tile "Sale Shirt" to the cart
When I open the product tile "Sale Shirt"
Then the listing should be shown as a grid
When I show the listing as a list
Then the listing should offer the sort orders "Name Ascending, Name Descending"
Then the listing should be sorted by "Name Descending"
When I sort the listing by "Name Descending"
Then the listing should offer "12, 24, 36" products per page
Then the listing should show "12" products per page
When I show "24" products per page
Then the main menu should offer the categories "Coats, Shoes"
# the dropdown of an entry: the category itself, then its children ("" without dropdown)
Then the main menu entry "Shoes" should offer the categories "Shoes, Boots, Sneakers"
When I open the category "Sneakers" from the main menu
Then the category menu should offer "Coats, Shoes, Boots, Sneakers"
Then the category menu should highlight "Shoes"
Then the category menu should highlight nothing
When I open the category "Boots" from the category menu
Then the breadcrumbs should show "Home, Shoes, Sneakers"
When I follow the breadcrumb "Shoes"
```

The homepage steps of `HomepageContext` (`When I visit the homepage`) open the homepage; its latest products are a
listing like any other. Fixtures added for the catalog: `the category "Hidden" is not published`, `the category
"German Shoes" is only available for store "Germany"`, `the product "Product 1" was created 9 days ago` (products created
in the same second have no order), `the product "Boot Brown" is also in category "Sneakers"` (`... is in category ...`
replaces the categories), `the product "Foreign Shirt" is only available for a store whose id starts with the id of store
"Austria"` (store `12` → `121`, for queries that match store ids as substrings).

`ProductListingElementInterface`: `getProductNames()`, `getTilePrices($product)`, `canAddToCart()`, `addToCart()`,
`openProduct()`, `getViewMode()`, `switchView()`, `getSortOptions()`, `getSelectedSort()`, `sortBy()`,
`getPerPageOptions()`, `getSelectedPerPage()`, `showPerPage()` (the sort and page size selects reload the page through
`shop.js`). `CategoryNavigationElementInterface`: `getMainMenuCategories()`, `getMainMenuChildren()`,
`openFromMainMenu()` (opens the dropdown first), `getCategoryMenu()`, `getActiveCategoryMenuEntry()`,
`openFromCategoryMenu()`, `getBreadcrumbs()`, `followBreadcrumb()`.

### Filters (`FilterContext`, `Domain\FilterContext`)

Fixtures: an index (`Setup\IndexContext`), a filter with conditions of any type (`Setup\FilterContext`), the filter on
a category, the index generated in the Behat process:

```gherkin
Given the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
And the index has following fields:
  | key | name   | type   | getter | interpreter | columnType | interpreterConfig                   |
  | sku | sku    | object |        |             | STRING     |                                     |
  | ean | colors | object |        | expression  | STRING     | {"expression": "',' ~ value ~ ','"} |
And the site has a filter "shoes" for index "catalog"
# kind: user (shown to the customer) or pre (pre-condition); configuration: JSON like the condition type's form,
# missing fields are null; {category:Boots}/{manufacturer:Nike} become ids; nested: "conditions" with type, label,
# configuration
And the filter has these conditions:
  | kind | type        | label | configuration                                   |
  | user | multiselect | SKUs  | {"field": "sku"}                                |
  | pre  | select      | Color | {"field": "colors", "preSelect": "red"}         |
# order key and direction (new filters: "name" "asc"); the sort select shows "Newest First" for "o_id" "desc"
And the filter is sorted by "o_id" "desc"
And the filter gets added to category "Shoes"
And I generate index "catalog" for products
```

An index of type `opensearch` gets the search client `default` (one shard, no replicas), and `I generate index` refreshes
it so the next page finds the documents. The OpenSearch indices of the CoreShop worker (`coreshop_index_os_<name>`) are
NOT separated per lane: give the index of a feature a name no other feature uses.

Conditions are addressed by their field name (the `name` of a search, the label of a nested condition), options by
label or value; a range is `"15 - 35"`, a search the text:

```gherkin
Then the storefront should show no filter
# the template a condition is rendered with (select_from_multiselect -> select)
Then the filter should show the condition "colors" as "select"
Then the filter should show the conditions:
  | condition | type        |
  | sku       | multiselect |
# options in any order; a range "10.00 - 40.00", a search ""
Then the filter "sku" should offer "SKU-1, SKU-2"
Then the filter "sku" should have "SKU-1, SKU-3" chosen
Then the filter "sku" should have nothing chosen
When I choose "SKU-1, SKU-3" in the filter "sku"
When I choose "15 - 35" in the filter "weight"
When I clear "SKU-1" in the filter "sku"
When I apply the filter
# choose and apply
When I filter the products by "boot" in the filter "q"
```

What the index returns for the same query, computed in the Behat process like `CategoryController` does (products of
the store below the category, the conditions of its filter), and the values the index offers with their counts:

```gherkin
Then the index should return the products "Boot Black, Boot Brown" for the filter of category "Shoes" with "q=boot"
Then the index should offer "SKU-1 (1), SKU-2 (1)" for the condition "sku" of the filter of category "Shoes" with "sku=SKU-1"
```

The data-driven check of `filter/filter_conditions.feature` compares the `kind`/`type` columns of all its examples
(`@wip` tables included, `FeatureExamplesTrait`) with the registered condition types:

```gherkin
Then every filter condition type should be covered by the examples of this feature
```

The three completeness checks of CoreShop's types (filter conditions, product price rule actions, cart price rule
conditions and actions) read the type registries of the testing kit ("filter condition", "product price rule action",
"cart price rule" in `src/CoreShop/Behat/Resources/config/testkit.yml`); their phrases are CoreShop's names for the
kit's generic step `every type of the "<registry>" registry should be covered by the examples of this feature`, which
any feature can use for any registered registry (see [Testing Kit](../16_Testing_Kit/index.md)).

Both workers run the same examples: `filter/filter_opensearch.feature` has the example tables of
`filter/filter_conditions.feature` verbatim (same conditions, products, offered values and counts) on an OpenSearch
index, and checks that they stay identical:

```gherkin
# every row of every Examples table (@wip ones included) is in both features
Then the examples of this feature should be the same as those of "filter_conditions.feature"
```

Numbers in offered values are compared by value (`NumberValueTrait`): MySQL returns a decimal column as `10.00`,
OpenSearch a double as `10`, so `"10.00 - 40.00"` matches a range input with `min="10"`.

The default order key of filters and its migration are tested in the domain suite `domain_filter`
(`features/domain/filter/order/filter_order_key.feature`); `Cli\MigrationContext` runs the `up()` of one Doctrine
migration against the data of the scenario without touching the migration metadata:

```gherkin
When the migration "CoreShop\Bundle\IndexBundle\Migrations\Version20261129100000" runs
Then the stored filter "by-id" should have:
  | orderKey | name |
```

`FilterElementInterface`: `isShown()`, `getConditions()`, `getOffered()`, `getChosen()`, `choose()`, `clear()`,
`apply()`.

### The product page (`ProductDetailContext`, `ProductDetailElement`)

```gherkin
# by the slug the link generator gives (a master product links to its main variant), optionally with a query;
# "the product" / "the variant" are the last ones of the scenario
When I open the product "T-Shirt" in the storefront
When I open the product in the storefront through its slug
# the legacy route coreshop_product_detail (/en/shop/t-shirt~p42)
When I open the product in the storefront through its legacy link
Then I should be on the page of the product "T-Shirt blue S"
Then the product page should show the product "T-Shirt"
# price block: no old price / discount, with the struck-through price, with the discount amount
Then the product page should show the price "€120.00"
Then the product page should show the price "€96.00" instead of "€120.00"
Then the product page should show the price "€86.40" instead of "€96.00" with a discount of "€9.60"
# for outlines: "" = none
Then the product page should show the price "<price>", the old price "<old>" and the discount "<discount>"
Then the product page should show the prices including tax
Then the product page should show the tax line "incl. 20% Tax (€20.00)"
Then the product page should show the product as out of stock
# texts: name, ean, brand, short description, description ("" = not shown)
Then the product page should show:
  | ean   | 9001234567890 |
  | brand | Shirtmaker    |
Then the product page should show the images "front.png, back.png"
Then the product page should show no images
Then the gallery of the product page should show "front.png"
When I click the thumbnail "back.png" on the product page
# add to cart (the quantity is set as the form submits it, without typing)
Then the product page should (not) offer adding the product to the cart
# a tracked product without stock: the button is disabled and has a hint
Then the product page should show the add-to-cart button disabled with the hint "Currently not available"
Then the product page should show no add-to-cart hint
# posts the form with the page's CSRF token without its button (works when it is disabled), like a crafted request
When I submit the add-to-cart form of the product page directly
When I submit the add-to-cart form of the product page directly with the quantity "2.5"
Then the product page should (not) offer adding the product to the wishlist
When I add the product to the cart from the product page
When I add "2" of the product to the cart from the product page in the unit "Carton"
# a crafted request: the form without the browser's min/step checks
When I add "0" of the product to the cart from the product page without the browser's validation
When I try to add "-1" of the product to the cart from the product page
Then the browser should have refused the quantity
Then the quantity field of the product page should show "1"
Then the quantity field of the product page should accept steps of "1" from "0" with the precision "0"
When I increase the quantity on the product page 3 times
When I decrease the quantity on the product page
# units
Then the product page should offer the units "Pieces, Carton"
When I choose the unit "Carton" on the product page
Then the product page should show the default unit price as "Price per Pieces:"
Then the product page should show the additional unit prices:
  | unit   | price     | conversion          |
  | Carton | €2,000.00 | including 24 Pieces |
# quantity price ranges (any subset of the columns unit, from, price, priceExcl, note, bestOffer)
Then the product page should show the quantity price ranges:
  | unit | from | price   | priceExcl | note          | bestOffer |
  |      | 10   | €96.00  | €80.00    | You Save: 20% | yes       |
Then the product page should show no quantity price ranges
# wishlist
When I add the product to the wishlist from the product page
When I remove the product from the wishlist on the product page
Then the product page should show the product (not) in the wishlist
# variant selector: every attribute in the order shown, state selected / enabled / disabled
Then the product page should offer the attributes:
  | group | attribute | state    |
  | Color | red       | selected |
Then the product page should offer no attributes
When I choose "blue" of "Color" on the product page
When I choose "S" of "Size" on the product page and get to its variant
# completeness check of prices.feature: the columns rule (price rule, specific price rule) and type of its examples
Then every product price rule action should be covered by the examples of this feature
```

The price expectations of `product/detail/prices.feature` are computed by hand from the fixtures and cross-checked
with the price calculator of the Behat process (`Domain\ProductContext`, in the `ui_product` suite): `the product
"T-Shirt" should be priced at "9000"` (net, with discounts), `... "10800" including tax`, `the product "T-Shirt" should
have the prices, price: ... and discount-price: ... and retail-price: ... and discount: ...`.

`ProductDetailElementInterface`: `getName()`, `getPrices()` (`price`, `old`, `discount`, `taxLabel`), `getTaxLine()`,
`getStock()`, `getDetails()`, `canAddToCart()` (an enabled button: the variant selector disables it while the chosen
attributes name no variant, the template for a tracked product without stock), `getAddToCartHint()`,
`submitAddToCartFormDirectly($quantity)`, `getQuantityField()`, `addToCart($quantity, $unit, $browserValidation)`,
`tryToAddToCart()`, `useQuantitySpinner()`, `getUnitOptions()`, `chooseUnit()`, `getUnitPrices()`,
`getQuantityPriceRanges()`, `hasQuantityPriceRanges()`, `getImages()` (also whether the browser loaded every image),
`getShownImage()`, `chooseThumbnail()`, `canAddToWishlist()`, `isInWishlist()`, `addToWishlist()`,
`removeFromWishlist()`, `getAttributeGroups()`, `chooseAttribute()`.

Fixtures added for the product page:

```gherkin
# a real PNG (Pimcore creates the thumbnails; each lane serves its own public/var)
Given the site has an image asset "front.png"
# creates missing images
Given the product "T-Shirt" has the images "front.png, back.png"
Given the product "T-Shirt" description is "<p>Made of <strong>organic</strong> cotton.</p>"
Given the product "T-Shirt" short description is "A plain cotton shirt"
# manufacturers are created unpublished, the storefront shows only published ones
Given the manufacturer "Shirtmaker" is published
Given the price range is highlighted
Given the price range has a pseudo price of 9500
```

Units: use `the product "T-Shirt" has the additional unit "Carton" with a conversion rate of 24 and a precision of 0
priced at 200000 for store "Austria"`; the older `... with conversion rate "24" ...` steps cast the quoted number to
a conversion rate of 0. Every quantity price range step now remembers its range for `the price range ...` (the fixed,
increase and unit variants did not).

The older steps of `ProductContext` (`I open the product's detail page`, `I should be on the detail page for variant
with key "..."`, `I click on attribute color "..."`) still work. `I should be on the ... detail page` compared the
full URL with the path using `!==` and therefore never failed (`AbstractFrontendPage::isOpenWithUri()`); it now
compares the path and waits for the redirect of the variant selector. `JavascriptHelper::waitForVariantsToBeReady()`
waits for `window.variantReady` (it checked `jQuery.variantReady`, which no longer exists, and slept one second).

### Quantities in the cart summary (`CartContext`, `CartPage`)

The older cart steps (`I add this product to the cart`, `I change "TShirt" quantity to 2`, `I should see "TShirt" with
quantity 2 in my cart`, ...) are listed in `Context/Ui/Frontend/CartContext.php`. For the quantity validation:

```gherkin
# sets the value without typing and submits "Update cart" with novalidate (like a crafted request)
When I change "TShirt" quantity to "0" without the browser's validation
# step and data-cs-unit-precision of the item's quantity field (the precision of its unit)
Then the quantity field of "Rope" in my cart should accept steps of "0.01" with the precision "2"
```

`CartPageInterface::changeQuantity($name, $quantity, $browserValidation)`, `getQuantityFieldSettings($name)`.

### The cart page, vouchers and the shipping estimate (`CartContext`, `CartPage`)

```gherkin
# every line of the totals block, exactly these ("tax <tax name>" for the tax lines)
Then the cart should show the totals:
  | subtotal      | €120.00 |
  | subtotal-excl | €100.00 |
  | tax AT        | €20.00  |
  | total         | €120.00 |
# some lines (outlines); discount, shipping, payment-fee, voucher-payment <code> and amount-to-pay must be absent
# unless listed
Then the cart should show the totals "subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00"
# a credit voucher is a payment: what it pays and the amount to pay below the unchanged total
Then the cart should show the totals "total €110.00; voucher-payment CREDIT -€30.00; amount-to-pay €80.00"
# items: any subset of name, gift (yes/no), removable (yes/no), quantity ("read-only" without a field), unitPrice, total
Then the cart should show the items:
  | name | gift | removable | quantity  | total |
  | Hat  | yes  | no        | read-only | €0.00 |
Then the cart should show the price rules:
  | rule        | discount          | removable |
  | Spring Sale | -€10.00 (-€10.00) | yes       |
Then the cart should show no price rules
Then the cart price rule "Rule" should apply
Then the cart price rule "Rule" should not apply
When I apply the voucher code "SPRING" with the Enter key
When I apply an empty voucher code
When I remove the voucher "SPRING" from the cart
Then the cart should offer the shipping estimate
When I estimate the shipping costs to "Austria" "4600"
Then the shipping estimate should offer:
  | carrier | price  |
  | Post    | €12.00 |
Then the shipping estimate should find no carrier
# multi-cart: any subset of name, total, selected (yes/no)
Then the cart list should show:
  | name      | total   | selected |
  | Project A | €100.00 | no       |
When I delete the named cart "Project A"
```

These steps open the cart (the cart list) unless the browser shows it already, so flash messages of the
previous action stay visible. `CartPageInterface`: `openUnlessShown()`, `getSummaryLines()`, `getPriceRules()`,
`getItems()`, `removeVoucher()`, `applyVoucherCodeWithEnter()`, `hasShippingCalculator()`, `estimateShipping()`,
`getEstimatedCarriers()`; `CartsListPageInterface`: `getNamedCarts()`, `deleteNamedCart()`.

The data-driven `cart_rules/cart_price_rule_types.feature` covers every condition and action type of cart price
rules and of the item rules of a `cartItemAction`. Its fixtures come from one table:

```gherkin
# kind: condition, action, item condition, item action (of the last cartItemAction of the table);
# configuration: the JSON of the type's form; ids as quoted placeholders "{product:T-Shirt}", "{category:Shirts}",
# "{currency:EUR}", "{country:Austria}", "{zone:Europe}", "{store:Austria}", "{carrier:Post}", "{cart rule:Other}",
# "{customer:john@example.com}", "{customer group:VIP}"; "{date:-1 day}" is a timestamp in ms;
# nested: {"operator": "and", "conditions": [{"type": "...", "configuration": {...}}]}
Given the cart rule has these conditions and actions:
  | kind      | type           | configuration                                                    |
  | condition | amount         | {"minAmount": 50, "maxAmount": 200}                              |
  | action    | discountAmount | {"amount": 10, "currency": "{currency:EUR}", "applyOn": "total"} |
Given the cart rule "Spring" has these conditions and actions:
Given the voucher code "RULE" has been used 1 time
# the last scenario: the columns kind/type of all Examples tables against the tagged services
Then every cart price rule condition and action should be covered by the examples of this feature
```

(`Setup\CartPriceRuleConfigurationContext`, `Ui\Frontend\CartRulesContext`). Other fixtures added here:
`the address is the default address of the customer "john@example.com"` (the cart of a customer uses it as invoice
and shipping address before the checkout: country/zone conditions, taxes, shipping) and `the customer-group "VIP"
is published` (groups are created unpublished, and Pimcore hides unpublished objects in relations outside of the
admin: the storefront sees the customer without the group).

### Wishlist and product tiles (`WishlistContext`, `CatalogContext`)

```gherkin
# the wishlist page the browser shows (own or shared), in any order; "" for none
Then the wishlist should show the products "T-Shirt, Hat"
# no remove buttons, no share link
Then the wishlist should be shown read-only
Given I remember the share link of my wishlist
When I open the remembered share link of the wishlist
When I add the product tile "Plain Shirt" to the wishlist
When I remove the product tile "Plain Shirt" from the wishlist
Then the product tile "Plain Shirt" should show the product in the wishlist
Then the product tile "Plain Shirt" should show the product not in the wishlist
Then the product tile "Plain Shirt" should show no wishlist button
```

`WishlistPageInterface`: `openUnlessShown()`, `getProductNames()`, `getRemovableProductNames()`, `showsShareLink()`;
`ProductListingElementInterface`: `getWishlistState()`, `addToWishlist()`, `removeFromWishlist()`.

### The checkout (`CheckoutContext`, `CheckoutElement`)

`CheckoutElementInterface` (`src/CoreShop/Behat/Element/Frontend/`) reads every step and the pages after it:
`getProgress()`, `getCurrentStep()`, `getStepError()`, `openStepThroughProgressBar()`, `chooseInvoiceAddress()`,
`chooseShippingAddress()`, `useInvoiceAsShippingAddress()`, `isShippingAddressShown()`, `canAddShippingAddress()`,
`followAddAddressLink()`, `getAddress('invoice'|'shipping')` (lines as rendered, address step panels, summary, order
pages), `getCarriers()`, `chooseCarrier()`, `getChosenCarrier()`, `showsNoCarrier()`, `getPaymentProviders()`,
`choosePaymentProvider()`, `getPaymentSettingsFields()`, `getTotals()`, `getItems()`, `getPriceRules()`, `removeItem()`,
`getOrderNumber()`. The totals, items and price rules are read by `OrderSummaryTrait` (the cart page uses it too).

```gherkin
When I open the checkout step "summary"
Then I should be on the checkout step "address"
Then the checkout progress should show:
  | step     | state   |
  | cart     | done    |
  | customer | done    |
  | address  | current |
When I go back to the checkout step "shipping" through the progress bar
Then the checkout step should show the error "Please choose a carrier."
# composite steps: from the address step with what the steps preselect; the carrier and provider by title
When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
When I check out with the carrier "Post" and the payment provider "Bankwire"
# from the customer step on; a visitor continues as the guest "max@example.com" (guest checkout enabled)
When I go through the checkout up to the step "payment"
When I continue as the guest "max@example.com"
# address step (the address select contains the text)
When I choose the invoice address "Freiung"
When I want the order shipped to another address
When I want the order shipped to the invoice address
Then the address step should show the shipping address
Then the address step should (not) offer adding a shipping address
Then the address step should say that I have no address
When I follow the link to add an invoice address
When I follow the link to add a shipping address
# address step, summary, thank-you, revise, order detail: the lines of the address, " / " separated
Then the page should show the invoice address "John Doe / Freiung / 4600 / Austria"
Then the page should show no shipping address
# shipping step
Then the shipping step should offer the carriers "Post, DHL"
Then the shipping step should offer the carriers:
  | carrier | price  | description              |
  | Post    | €10.00 | Delivered in 2 to 3 days |
Then the shipping step should offer no carrier
Then the shipping step should have the carrier "Post" chosen
When I choose the carrier "DHL"
# payment step and revise page
Then the payment step should offer the payment providers "Bankwire, Card"
When I choose the payment provider "Card"
Then the page should show the payment settings "outcome"
# lifetime of the order token and paying settled orders (Setup\OrderTokenAccessContext: core_shop_order.order_token_lifetime
# and allow_payment_of_settled_orders for the scenario, in the web server too; reset after it)
Given the order token lifetime is 3600 seconds
Given paying settled orders again is allowed
Given the stored order of "john@example.com" was placed 2 hours ago
# the return from the payment provider in the browser (test gateway "behat_status")
Given a payment that will end "captured" was started for the stored order of "john@example.com"
When the payment provider sends me back to the shop
# summary, thank-you, revise, order detail
Then the page should show the order totals:
  | subtotal | €175.00 |
  | tax AT   | €22.00  |
  | total    | €187.00 |
Then the page should show the order totals "subtotal €100.00; payment-fee €5.00; total €115.00"
Then the page should show the order totals "total €137.00; voucher-payment CREDIT -€30.00; amount-to-pay €107.00"
Then the page should show the order items:
  | name    | gift | removable | unitPrice | total   |
  | T-Shirt | no   | yes       | €120.00   | €120.00 |
Then the page should show the order price rules:
  | rule      | discount            |
  | Gift Card | -€110.00 (-€110.00) |
When I remove "Hat" on the summary step
Then I should see the thank-you page of the order "1"
Then I should see the revise page of the order "1"
# the "do" events of the checkout the web server dispatched in this scenario (CheckoutEventRecorder)
Then the checkout should have dispatched the events "do.pre, payment.pre, do.post"
```

The older steps (`I submit the address step`, `I submit the shipping step`, `I submit the payment step`, `I accept the
checkout terms of service`, `I submit the order`, `I submit the quote`, `I select the payment provider "…"`, the guest
steps) still work; their pages click through `clickAndNavigate()`.

`CheckoutEventRecorder` (`src/CoreShop/Behat/Service/`, Behat services, so the web server of the test environment has
it) appends `coreshop.checkout.do.pre`, `.payment.pre` and `.do.post` to a file in the cache directory of the lane,
which the Behat process reads; `CheckoutContext` clears it before every scenario.

Fixtures for the checkout:

```gherkin
# shipping rules and payment provider rules from a table, like the cart price rules (kind condition|action,
# type, JSON of the configuration form); placeholders as for cart price rules plus "{shipping rule:Other}",
# "{payment provider rule:Other}"
Given the carrier "Express" ships with a rule that has these conditions and actions:
  | kind      | type   | configuration                               |
  | condition | amount | {"minAmount": 0, "maxAmount": 150}          |
  | action    | price  | {"price": 25, "currency": "{currency:EUR}"} |
Given the payment provider "Card" is offered with a rule that has these conditions and actions:
Given the shipping rule "Valid Rule" has these conditions and actions:
Given the payment-provider-rule "Valid Rule" has these conditions and actions:
Given the carrier "Post" has the description "Delivered in 2 to 3 days"
Given the product "E-Book" is a digital product
Given the address has these values:
  | firstname | John |
# the completeness checks of checkout/shipping_rules.feature and checkout/payment_provider_rules.feature
Then every type of the "shipping rule" registry should be covered by the examples of this feature
Then every type of the "payment provider rule" registry should be covered by the examples of this feature
```

(`Setup\CheckoutRuleConfigurationContext`; `Setup\RuleConfigurationTrait` holds the JSON/placeholder/form handling
of it and of `CartPriceRuleConfigurationContext`. The type registries "shipping rule" and "payment provider rule" are
in `src/CoreShop/Behat/Resources/config/testkit.yml`.)

### Payments (`ui_payment`): the test gateway `behat_status`

A payment provider with the factory `behat_status` (`the site has a payment provider "Card" using factory
"behat_status"`) uses a Payum gateway of the Behat services (`src/CoreShop/Behat/Service/Payum/Status/`): it has
payment settings with the field `outcome` (`captured`, `authorized`, `pending`, `failed`, `cancelled`, default
`captured`), and its capture ends in that status without leaving the shop. The settings appear on the payment step
and on the revise page when the provider is chosen:

```gherkin
When I choose the payment provider "Card"
And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "failed"
And I submit the payment step
```

The concurrency gateway `concurrency` (`payment/concurrency.feature`) sleeps one second in its capture while the
notification of the same payment runs.

### Page title and meta tags (`StorefrontContext`)

```gherkin
Then the storefront page title should be "T-Shirt | CoreShop"
# by name or property, "" for none
Then the storefront page should have the meta "description" "The softest shirt of the season"
```

### Account fixtures (`Setup\StorefrontAccountContext`)

```gherkin
# what the reset mail links to: the token (64 hex characters), the user stores its hash; shared storage "password_reset_token"
Given the user "john@example.com" requested a password reset with the token "9fbb47aed418eb366941b7e92236596f07276aacb5ec2dedb5f6782b9ac9c452"
# newsletter double opt-in pending; shared storage "newsletter_token"
Given the customer "john@example.com" has to confirm the newsletter with the token "abc"
# the reset link is valid for an hour
Given the password reset of the user "john@example.com" was requested 61 minutes ago
```

### The customer account (`AccountContext`, `AccountElement`)

The forms of the account are filled with the form steps (registration `customer`, address/settings/password/reset
`coreshop`, login `""`); `AccountContext` (`coreshop.behat.context.ui.account`, suites `ui_account`, `ui_quote`) adds:

```gherkin
# fills the login form of the current page (login page, customer step) and submits it
When I log in to the storefront as "john@example.com" with the password "secret"
When I log in to the storefront as "john@example.com" with the password "secret" and remember me
# the mails of the account as the notification rules get them (registration, password reset,
# newsletter confirmation, newsletter confirmed) and the links they carry
Then the password reset mail should have been sent to "john@example.com"
Then no password reset mail should have been sent
When I follow the link of the password reset mail to "john@example.com"
When I follow the link of the newsletter confirmation mail to "john@example.com"
# address book (opened unless shown), columns any subset of street, number, postcode, city, country
Then my address book should list:
  | street  | city | country |
  | Freiung | Wels | Austria |
Then my address book should be empty
When I add an address to my address book
When I edit the address "Freiung" in my address book
When I delete the address "Freiung" from my address book
# order history (opened unless shown), columns any subset of number, date (d.m.Y), total, state
Then my order history should list:
  | number | total   | state            |
  | 1      | €252.00 | Awaiting Payment |
Then my order history should be empty
When I open the order "1" from my order history
# quotes
Then the cart should (not) offer requesting a quote
When I request a quote from the cart
```

The mails are read from the notifications the rules processor received in the web server
(`NotificationRuleListener::getFiredParameters('user')`, files in the cache directory of the lane): the parameters a
mail is rendered with, e.g. `recipient`, `type`, `resetLink`, `confirmLink`. The order detail, the quote page and the
thank-you page share the order partials: `the page should show the order items:` (now also with the column
`quantity`), `the page should show the order totals ...`, `the page should show the invoice address ...` work on all
of them.

Generic steps added to the testing kit for the account:

```gherkin
# cookies of the browser (the session cookie of the test environment is MOCKSESSID)
Given the browser drops the storefront cookie "MOCKSESSID"
Then the browser should have the storefront cookie "APP_CORESHOP_REMEMBER_ME"
Then the browser should not have the storefront cookie "APP_CORESHOP_REMEMBER_ME"
# what the browser asks for before it submits (required attribute); comma separated
Then the fields "firstname, lastname" of the storefront form "coreshop" should be required
Then the field "company" of the storefront form "coreshop" should not be required
```

The browser refuses empty required fields, so the server-side validation of such a field is checked with a crafted
request: `When I post the storefront form "coreshop" directly with "password.first=&password.second="` and a
database assertion.

The other fixtures are the setup steps of the domain suites (`Context/Setup/*`), e.g. `the site has a customer
"john@example.com" with password "secret" and name "John" "Doe"`, `I am logged in as "john@example.com"` (logs in by a
session cookie, without the login form), `the customer "john@example.com" has an address with country "Austria",
"4600", "Wels", "Freiung", "9-11"` (shared storage `address`), `there is an order of customer "john@example.com" with
the product "T-Shirt"` (shared storage `order`, with a token), `there is a quote of …` (`quote`).

### Currencies, stores, languages and countries (`ui_context`)

```gherkin
# the store of the debug store context (cookie _store_id, test environments only)
Given I changed my current store to "Germany"
When I change my current store to "Austria"
# products and categories in several stores; the tax rule group is a store value (of the latest store)
Given the product "T-Shirt" is also available for store "Germany"
Given the category "Shirts" is also available for store "Germany"
# the store of a Pimcore site; requests to a domain of the site are in that store (testing kit: site and document steps)
Given there is a document-page at path "/" with key "uk"
And the document-page is a Site
And the site has main-domain "127.0.0.1"
And the store "Great Britain" belongs to the site
# the same web server under another host name (cookies are per host)
When I open the storefront path "/de/shop/search?coreshop[text]=Shirt" on the host "127.0.0.1"
# names in another language (fixtures name countries, carriers, categories in English only); products and categories
# get the slug of the new name
Given the product "T-Shirt" is called "Leiberl" in "de"
Given the category "Shirts" is called "Hemden" in "de"
Given the country "Austria" is called "Österreich" in "de"
Given the carrier "Post" is called "Post" in "de"
Given the payment provider "Bankwire" is called "Überweisung" in "de"
# texts the visitor sees (labels, headings: the language of the page); /regex/ allowed
Then the storefront page should show the text "Zum Warenkorb"
Then the storefront page should not show the text "Add to Cart"
# no message key of a missing translation (coreshop.ui.cart) on the page
Then the storefront page should show no translation keys
# every message of a language has its own translation in another one (testing kit, TranslationCatalogueContext)
Then every "messages" message starting with "coreshop.ui." in "en" should be translated to "de"
```

Fixtures that matter here: carriers and payment providers belong to the latest store of the scenario (create a second
store after them, or the checkout of the first store offers none); countries created by `the site has a country
"Germany" with currency "EUR"` have no address format (`the countries "Germany" address format is "..."`) and the ISO
code of their name. Formatted amounts are compared with normal spaces: Intl puts a no-break space into "79,99 £"
(`FrontendInteractionTrait::textOf()` and the price attributes read it as a space). The composite checkout steps
(`I check out with the carrier ...`) stay in the language of the page the browser shows.

### Mails and notification rules (`ui_notification`)

The notification rules run in a messenger handler (transport `coreshop_notification`, a worker in production). The
mail steps of the testing kit (`MailContext`) first handle the queued messages of the transports in
`core_shop_test.mails.transports` in the Behat process, like a worker, and then check the mails the Symfony mailer got
(`MailRecorder`: web server and Behat process of a lane record into the cache directory). Before every scenario the
recorded mails and the queued messages of earlier scenarios are dropped. Pimcore's debug mode would send every mail to
the debug addresses; the recorder keeps the real recipients. The test environment's sender is `shop@example.com`
(`pimcore.email.sender`), and documents that wkhtmltopdf would convert become a minimal PDF of their text
(`Behat\Service\Print\FallbackPdfProcessor`: there is no wkhtmltopdf in the test environments).

```gherkin
# the email documents and notification rules of coreshop:install
Given the site has the mail documents and notification rules of the installation
# a mail document like those of the installation; subject and text are Twig templates of the mail parameters
Given the site has the mail document "/en/mails/order" with the subject "Order {{ orderNumber }}" and the text "<p>Hi {{ firstname }}</p>"
Given the mail document "/en/mails/order" has these values:
  | to  | sales@example.com   |
  | bcc | archive@example.com |
# rules: types with their notification type, configurations as the JSON of their forms; placeholders
# "{document:/en/mails/order}", "{store:Austria}" (also as object key), "{carrier:Post}"
Given the site has an active notification rule "Rule" with the condition "order.orderTransition" configured as {"transition": "confirm"}
Given the notification rule "Rule" has the action "order.mail" configured as {"mails": {"en": "{document:/en/mails/order}"}}
Given the notification rule "Rule" sends the mail document "/en/mails/rule"
Given the notification rule "Rule" has these conditions and actions:
  | kind      | type                  | configuration             |
  | condition | order.orderTransition | {"transition": "confirm"} |
# what the staff does with an order of the storefront (latest order of the customer)
When the shop receives the payment of the order of "john@example.com"
When the shop ships the order of "john@example.com"
When the shop invoices the order of "john@example.com"
When the shop cancels the order of "john@example.com"
When the shop comments "Your parcel leaves tomorrow" on the order of "john@example.com" and mails the comment to the customer
When the shop saves the order of "john@example.com" after editing it in the backend
# the mails (testing kit); a mail is addressed by a recipient (to, cc, bcc) and, where needed, its subject
Then no mail should have been sent
Then 2 mails should have been sent
Then 1 mail should have been sent to "john@example.com"
Then the mails should be:
  | to               | cc | bcc                 | from             | subject   | attachments                   |
  | john@example.com |    | archive@example.com | shop@example.com | Order 1   | invoice-1.pdf, shipment-1.pdf |
Then the mail to "john@example.com" should have the subject "Order 1"
Then the mail "Order 1" to "john@example.com" should contain "Hi John"
Then the mail to "john@example.com" should not contain "Internal note"
Then the mail to "john@example.com" should be sent from "shop@example.com"
Then the mail to "john@example.com" should have the attachments "invoice-1.pdf"
Then no mail "Order 1" should have been sent to "sales@example.com"
When I follow the link "/password-reset?token=" of the mail to "john@example.com"
When the queued messages are handled
```

The data-driven `notification/notification_rule_types.feature` covers every condition and action type of the
registry "notification rule" (`coreshop.notification_rule.conditions` / `.actions`, `testkit.yml`) with the columns
`kind` and `type`; its comment lists the notifications of an order's life (checkout, payment, shipping, invoicing).
The older `AccountContext` mail steps (`the password reset mail should have been sent to ...`) read the parameters the
rules processor got (`NotificationRuleListener`), not mails.

### Cross-cutting checks (`ui_crosscutting`)

Pimcore's full page cache (`StorefrontContext`, testing kit; profile `ui_cache`): the browser opens the page (a fresh
browser) or requests it twice with its cookies; the second answer must (not) be a cache hit (`X-Pimcore-Output-Cache-Tag`),
"because" checks the reason Pimcore sends for not caching the first answer (`X-Pimcore-Output-Cache-Disable-Reason`):

```gherkin
Then the storefront route "link of category" should be served from the full page cache
Then the storefront route "coreshop_login" should not be served from the full page cache because "depends on the visitor"
Then the storefront route "coreshop_search" with "coreshop[text]=Shirt" should not be served from the full page cache because "the session holds"
```

Open a page without forms first to see the reason of a visitor without session (the route); a page with forms puts
their CSRF tokens into the session. `StorefrontPageInterface::sendRequest()` and `postFormDirectly()` return the
response headers (`headers`, lower-case names), `showsAPage()` tells whether the browser shows a page yet.

Cookies, titles and meta tags (testing kit):

```gherkin
Given the browser has the storefront cookie "coreshop_behat_trackers" with the value "google-analytics-4"
# "/regex/" for values that depend on the environment
Then the storefront page should have the meta "og:image" "/^http:\/\/127\.0\.0\.1(:\d+)?\/.*coreshop_seo\/front.*$/"
# documents (Setup\DocumentContext): Pimcore's title and description of a page
Given the documents title is "About our shop"
Given the documents description is "Who we are"
# categories (Setup\CategoryContext)
Given the category "Shirts" has the meta title "All our shirts"
Given the category "Shirts" has the meta description "Shirts made of organic cotton"
Given the category "Shirts" has the description "<p>Our <strong>shirts</strong></p>"
```

Pimcore takes the host of `og:image` from the request, except `localhost` (then the domain of the system settings,
none in the tests): open the page `on the host "127.0.0.1"` to see an absolute URL.

Trackers: the test web server enables the trackers named in the cookie `coreshop_behat_trackers` for that request
(`Behat\Service\Tracking\TrackerSwitch`, all others off; the configuration has them all off). What the page queued for
Google's libraries is read by `DataLayerContext` (testing kit, `StorefrontPageInterface::getTrackedCalls()`):
`window.dataLayer` (gtag() calls as `gtag event view_item`, pushed objects as `dataLayer <event>` or
`dataLayer <keys>`), `ga.q` (`ga ec:setAction detail`) and `_paq`:

```gherkin
Given the storefront uses the tracker "google-analytics-4"
Then the storefront should have tracked "gtag event view_item" with "T-Shirt"
Then the storefront should have tracked "nothing"
Then the storefront should have tracked nothing
# completeness: the columns action/tracker of all examples against the registry "tracker" (testkit.yml)
Then every type of the "tracker" registry should be covered by the examples of this feature
```

A phone and basic accessibility (testing kit, `ViewportContext`, `AccessibilityContext`):

```gherkin
# 390 x 844 (or "desktop": 1200 x 1000, the size of the profiles); reset after the scenario
Given I use the storefront on a phone
# lang on <html>, alt on every image, a label for every form field (<label for>, around, aria-label, aria-labelledby, title)
Then the storefront page should pass the basic accessibility checks
```

On a phone the links of the header and the main menu are behind Bootstrap's menu buttons: the elements open the
collapsed navigation when an entry is hidden there (`FrontendInteractionTrait::revealCollapsed()`, by the toggle's
`aria-controls`).

### What is stored

The storefront writes through the web server. `StorefrontStateContext` (`coreshop.behat.context.hook.storefront_state`,
part of every `ui` suite) clears Doctrine's identity map after every `When` step and Pimcore's runtime cache after
every `When` and `Then` step, and the data steps below read anew from the database. Write actions as `When` steps;
entities kept in the shared storage are detached after one — create fixtures before the first action.

Sales (`Domain\SaleDataContext`, see also [Fixtures and stored data of sales](../14_Studio/09_Testing.md#fixtures-and-stored-data-of-sales-setupsalecontext-setupcompanycontext-domainsaledatacontext)):

```gherkin
Then the stored order of "john@example.com" should have these values:
  | orderState | confirmed |
# a visitor's cart, a guest's order: the latest sale of its state, whoever it belongs to
Then the latest stored cart should have the items:
  | product | quantity | total |
  | T-Shirt | 1        | 1000  |
Then the latest stored cart should have these values:
  | currency.isoCode | GBP |
Then there should be 1 stored cart in total
# an empty table (header only) asserts no items
Then the latest stored cart should have the items:
  | product |
```

Item columns (any subset): `product` (name), `quantity`, `itemPrice`, `total`, `totalNet`, `discount` (minor units), `unit`
(name of the unit, "" for items without unit), `defaultUnitQuantity` (the quantity in the default unit: 2 cartons of 24 =
48), `gift` (`true` for gift items), `priceRules` (names of the cart price rules applied to the item).

```gherkin
# taxes merged per rate (items and shipping): name, rate, amount
Then the stored order of "john@example.com" should have the taxes:
  | name | rate | amount |
  | AT   | 20   | 2200   |
# adjustments of the sale itself in the order they were added: type, label, amount, amountNet
Then the latest stored order should have the adjustments:
  | type     | amount | amountNet |
  | shipping | 1200   | 1000      |
# payments (also "the stored order of ... should have the payments:"), oldest first: provider, voucher (code of a
# payment by credit voucher, which has no provider), amount (minor units of 100), state
Then the latest stored order should have the payments:
  | provider | voucher | amount | state     |
  |          | CREDIT  | 3000   | completed |
  | Bankwire |         | 18700  | new       |
# rule (name), voucherCode, discount, discountNet (minor units, negative for discounts); header only = none
Then the latest stored cart should have the price rules:
  | rule        | voucherCode | discount | discountNet |
  | Spring Sale | SPRING      | -1000    | -1000       |
Then the stored cart of "john@example.com" should have the price rules:
# names only, any order, "" for none
Then the latest stored cart should have the price rules "Other, Rule"
# multi-cart: the names of the carts of a customer, any order
Then the stored carts of "john@example.com" should be named "Project A, Project B"
```

Credit vouchers in the domain suites (`features/domain/cart/rules/voucher_credit_action.feature`,
`features/domain/order/voucher_credit_payment.feature`):

```gherkin
# domain_cart: what a code pays (neutral voucher_credit adjustment) and what is left to pay
Then the voucher "asdf" should pay "2000" of the cart
Then the cart amount to pay should be "10000"
# domain_order: payment total minus completed payments (minor units of 100), the payments (provider, voucher, amount, state)
Then the order amount to pay should be "9000"
Then the order should have the payments:
  | provider | voucher | amount | state     |
  |          | CREDIT  | 3000   | completed |
When I apply payment transition "refund" to the voucher payment "CREDIT" of my order
# creditUsed read anew from the database
Then the voucher code "CREDIT" should have used the credit "0"
# a gross amount discount
Given the cart rule has a action discount with 10 in currency "EUR" off including tax
```

Customers, users, addresses and wishlists (`Domain\StorefrontDataContext`, `Domain\ResourceDataContext`):

```gherkin
Then there should be no stored customer "john@example.com"
Then the stored customer "john@example.com" should have:
  | firstname        | John |
  | newsletterActive | true |
Then the stored customer "john@example.com" should have the addresses:
  | firstname | street  | number | postcode | city | country | identifier | default |
  | John      | Freiung | 9-11   | 4600     | Wels | AT      |            | false   |
Then the stored customer "john@example.com" should have no addresses
Then there should be a stored user "john@example.com"
Then the stored user "john@example.com" should have the password "secret123"
Then the stored user "john@example.com" should belong to the stored customer "john@example.com"
Then the stored wishlist of "john@example.com" should have the products "T-Shirt, Hat"
Then the latest stored wishlist should have the products "T-Shirt"
Then there should be 1 stored wishlist in total
```

Address columns (any subset): `firstname`, `lastname`, `company`, `street`, `number`, `postcode`, `city`, `country`
(ISO code), `state`, `phoneNumber`, `identifier` (address identifier), `default`. Users are found by their login
identifier. Amounts are minor units.

## Every page renders (`features/ui/frontend/storefront/routes.feature`)

One scenario outline opens every storefront route a visitor or a customer can reach, with the fixtures it needs (a
product in a category, a customer with an address, an order, a quote, a password reset token, a pending newsletter
confirmation, a cart or wishlist prepared through the storefront), and checks the status, the route the page lands on
(redirects included: the checkout with an empty cart lands on the cart, a later checkout step on the first invalid
one, account pages of a visitor on the login page) and the page's main element:

```gherkin
Scenario Outline: A storefront page renders
  Given I browse the storefront as "<user>"
  And I start my visit with "<start>"
  When I open the storefront route "<route>" with "<parameters>"
  Then the storefront should answer with status 200
  And I should be on the storefront route "<landing>"
  And the storefront page should show "<element>"
```

The last scenario of the feature compares the examples with the routing (`StorefrontRouteContext`):

```gherkin
Then every storefront route should be opened by the examples of this feature, except:
  | route                  | reason                                                    |
  | coreshop_cart_remove   | action: removes an item from the cart                     |
```

Storefront routes are the routes named `coreshop_*` whose path is not one of the administration (`/{backend}`,
`/admin`, `/pimcore-studio`); Payum's `payum_*` routes are gateway endpoints and not checked. That is the set `default`
of `core_shop_test.storefront.route_checks` (`src/CoreShop/Behat/Resources/config/testkit.yml`); a bundle registers a
set for its own routes and checks it with
`every storefront route of the "<set>" routes should be opened by the examples of this feature, except:`. A route that is neither in
an example (all `Examples:` tables of the file count, also `@wip` ones) nor in the exceptions fails the scenario: **a
new storefront route needs a row** — in the examples with its fixtures, or as an exception with the reason when it is
an action or a fragment. Rows that document an open defect go into an `Examples:` table of their own, tagged `@wip`,
with the defect described above it.

## Writing a new scenario

1. `Given` — fixtures through the setup contexts (PHP, fast); log in with `I am logged in as "<email>"`. Add the
   contexts a suite needs to its suite file in `suites/ui/` (the shared storefront contexts are in every `ui` suite).
2. `When` — the action in the storefront through page objects/elements; steps say what the user does, never which
   selector is used.
3. `Then` — assert in the page AND in the database (the data steps above; add a small domain step if none fits).

Rules for test code:
- Selectors: `data-test-*` attributes (add one to the template with `coreshop_test_html_attribute()` when there is
  none, prefixed by what it belongs to, never restructuring the markup) and Symfony field names. No CSS classes, no
  translated texts unless the user addresses something by its label (account menu entries, links of the header).
- No `sleep()`: `FrontendInteractionTrait` polls. Every interaction that loads another page goes through
  `navigate()`/`clickAndNavigate()` (or `DriverHelper::waitForNavigation()` in the older page objects).
- Generic behaviour belongs into the shared elements; prefer scenario outlines where the UI is generic.
- New PHP classes get the usual file header, an interface where the siblings have one, and a service definition
  (`services/pages.yml`, `services/elements.yml`, `services/contexts/*.yml`). Steps use PHP attributes.
- Product defects: fix small, obviously right ones; otherwise tag the scenario `@wip` with a comment describing the
  defect.
