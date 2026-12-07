## Unreleased

### Lifetime for the pay and thank-you pages, no payment for paid or cancelled orders

The thank-you page, the revise page and the payment routes of an order need nothing but its token and answered
without any limit (#2568). See
[Payment](docs/03_Development/10_Payment/index.md#how-long-the-pay-and-thank-you-pages-are-served).

- New option `core_shop_order.order_token_lifetime` (seconds after the order date, default `0`: no limit, as before).
  Past the lifetime `coreshop_checkout_thank_you` redirects to the index like for an unknown token, and
  `coreshop_order_revise`, `coreshop_payment_token`, `coreshop_order_revise_pay` and `coreshop_payment` answer 404.
  The return from the payment provider (`coreshop_payment_after`, Payum's capture and notify routes) is not limited,
  and the browser that returns keeps the pages of its order for another lifetime.
- **Behaviour change:** the payment routes answer 404 for an order nothing is left to pay for (payment state `paid`,
  `authorized`, `partially_refunded`, `refunded` or `cancelled`, or a cancelled order). Before, every call created
  another payment and sent the customer to the payment provider again. Projects that rely on that set:

  ```yaml
  core_shop_order:
      allow_payment_of_settled_orders: true
  ```

- New service `CoreShop\Component\Order\OrderTokenAccessInterface` (`isAccessible()`, `isPayable()`, `grant()`) that
  the FrontendBundle and the PayumBundle ask; controllers of your own that show an order by its token can use it too.
  `PaymentController` (PayumBundle), `CheckoutController` and `OrderController` (FrontendBundle) subscribe to it: a
  subclass that overrides `getSubscribedServices()` without calling the parent adds it.
- Testing kit of CoreShop core: `Setup\OrderTokenAccessContext` (`the order token lifetime is <n> seconds`,
  `paying settled orders again is allowed`, `the stored order of "<email>" was placed <n> hours ago`).

### Backend routes only below /pimcore-studio/api

Pimcore 2026 has no firewall for `/admin` (the classic admin interface is gone), so the `/admin/...` variants of
CoreShop's backend routes did not get the authentication of Pimcore Studio (#3361).

- `coreshop.admin.route.backend_requirement` is `pimcore-studio\/api` (was `(admin|(pimcore-studio\/api))`) and every
  backend route defaults to `backend: pimcore-studio/api`, the routes of `type: coreshop.resources` included. Nothing of
  CoreShop answers below `/admin` any more; the Studio frontends already used `/pimcore-studio/api`.
- Routes of your own that use `%coreshop.admin.route.base%` with `defaults: { backend: admin }` must default to
  `backend: pimcore-studio/api`, otherwise generating their URL fails; a route of your own with a path below `/admin`
  runs without a login and belongs below `/pimcore-studio/api` (see
  [Custom Entities](docs/03_Bundles/Resource_Bundle/01_Custom_Entities.md)).
- The mail log of the order's correspondence tab and the user avatars of the order history use the Studio API instead
  of URLs of the classic admin interface.
- `coreshop/grid/apply-action` refuses a request without objects (the permission check runs per object).
- The menu entry "StudioForm Demos" (debug mode only) is shown to administrators only.
- Testing kit: `BackendAccessContext` (`the backend should answer these requests without login with <status>:`).

### Studio: sale extension points, money with currency, order document PDFs and the shipment dialog

Fixes found while checking the CoreShop bundles in Pimcore Studio (#3352):

- `@coreshop/order` exports the extension points of the sale detail view: `useSaleContext`,
  `SaleContextProvider`, `ButtonRegistry`, `SaleTabRegistry`, `registerComponent`/`getComponent`/`hasComponent`,
  `saleServiceIds` and `useTableCardStyles`. Plugins import them from the package root instead of deep paths such as
  `@coreshop/order/src/modules/sales/context`; the sale context exists once per page, so `useSaleContext()` in a
  plugin finds the provider of the OrderBundle. See
  [External Plugins](docs/03_Development/14_Studio/08_External_Plugins.md).
- Data objects with a `coreShopMoneyCurrency` field show and save the value in Studio (new data adapter in the
  CurrencyBundle).
- Invoice and shipment PDFs get the rendered header and footer instead of the path of a temporary file, and
  `WkhtmlOptionsEvent::getOptions()` returns `''` when no listener set options instead of failing.
- The "Create Shipment" and "Create Invoice" dialogs keep the values entered in the item grid when the sale view
  renders again (for example after choosing another carrier), including fields that bundles add to the items.
- Grid collection widgets can ask for the values of their row: a widget resolver that returns `rowAware: true` also
  passes `row` and `rowKey` to the widget (see the StudioFormBundle documentation).

### The Studio API checks the permission of every action

CoreShop's Studio API now checks permissions in every action, not only where a panel happened to ask for them (#3316).
See [Permissions of the Studio API](docs/03_Development/14_Studio/02_Base_Infrastructure/07_Permissions.md) for the
full table.

- `ResourceController` checks the area permission (`coreshop_permission_<permission>`) in **every** action, including
  `list`, which was not checked before. A resource **without** a `permission` parameter in its definition was open to
  every Studio user; it is now open to administrators only. Projects with resources of their own (a resource definition
  with a `ResourceController`) add a `permission` parameter to the definition and give their users that permission, or
  accept that only administrators reach the resource. Users who worked with a CoreShop panel without its permission
  (the list was readable) need the permission of the area now.
- Selects and groups that show the entries of another area must read them through the new `…/list-options` action
  (`EntityApi::listOptions()`), which every Studio user may call and which returns only identifying fields. Custom
  Studio code that fills a select with `EntityApi::list()` stays empty for users without the permission of that area.
- The CoreShop portlets of the dashboard (`portlet/*`) and the reports (`report/*`) show the sales of the shop and need
  Pimcore's `reports` permission. Give it to the users who should keep seeing them.
- The settings permission `coreshop_permission_settings` is now also declared by the ConfigurationBundle, so the bundle
  works without the CoreBundle. Nothing to do for projects with the CoreBundle.

### Editing the items of a placed order follows `allow_order_edit`

The order-edit actions of the Studio API (`order-edit/add-items`, `order-edit/edit-items`, `order-edit/remove-item`) now
answer 403 unless the sale is editable: `core_shop_order.allow_order_edit` is enabled (it is off by default) and the
order is not paid, cancelled or complete (`OrderEditPossibleInterface`, the same decision the sale detail shows as
`editable`). Before, they did not check it. Projects that edit placed orders through these actions enable the option
(#3317):

```yaml
core_shop_order:
    allow_order_edit: true
```

An item added to a placed order now gets the name of its product in every locale and its wholesale price, like the
item of a cart (`CartTextProcessor` and `CartItemsWholesaleProcessor` skipped immutable orders entirely); the items
placed before keep theirs.

### Money amounts of forms in the Studio API are in the smallest unit

`CoreShop\Bundle\MoneyBundle\Form\Type\MoneyType` (block prefix `coreshop_money`) has a new option `minor_units`. It
defaults to `true` for requests under the Studio API prefix (`pimcore_studio_backend.url_prefix`) and to `false` for
everything else (CLI, fixtures, the storefront). With `true` the submitted amount is taken over as it is, in the
smallest unit of the currency (`38312` for 383.12 EUR) — the same value the API returns and the Studio money input
works with. Custom Studio code that posts decimal amounts to a CoreShop form (`383.12`) now stores `383` (cents):
send the amount in the smallest unit, or build the form with `'minor_units' => false` (#3316).

**Amounts saved through Studio before this release are stored too large.** In 2026.2, 2026.3.0 and 2026.3.1 (and the
2026.1 beta) the Studio inputs of `MoneyType` fields showed and sent the stored amount in the smallest unit (`38312`),
and the form multiplied it by the decimal factor again: every save through Studio stored the amount 100 times too large
with the default `decimal_factor` of 100 (10 000 times when it was saved twice, and so on). Affected are the amounts in
the configurations of

- cart price rules: the condition `amount` (`minAmount`, `maxAmount`), the actions `discountAmount` and
  `surchargeAmount`, and the same condition and action of the cart item rules of the action `cartItemAction`,
- product price rules and the specific price rules of products: the actions `price`, `discountPrice` and
  `discountAmount`,
- shipping rules: the condition `amount` and the actions `price`, `additionAmount` and `discountAmount`,
- payment provider rules: the condition `amount` and the actions `price`, `additionAmount` and `discountAmount`,
- the ranges of quantity price rules: `amount` and `pseudoPrice`.

The prices of the store values (`coreShopStoreValues`, including the prices of the unit definitions) are not affected:
Studio converted them to decimal amounts before. The update does not repair stored values, because an automatic fix
cannot tell a wrong amount from a legitimately high one. Check the amounts listed above that were saved through Studio
with these versions and correct them: after the update, Studio shows the stored amount as a decimal amount; enter the
intended amount and save.

### Renamed form block prefixes

The block prefixes of three form types collided with others and were renamed. Projects that customise these forms
by block prefix (Twig form themes, Studio form widgets registered for the prefix, `FormSchemaEnricher`s) must use the
new names (#3316):

| Form type | Before | Now |
|-----------|--------|-----|
| `CoreBundle\Form\Type\Payment\Rule\Action\AdditionAmountActionConfigurationType` | `coreshop_shipping_rule_action_addition_amount` | `coreshop_payment_provider_rule_action_addition_amount` |
| `CoreBundle\Form\Type\Payment\Rule\Action\DiscountAmountActionConfigurationType` | `coreshop_shipping_rule_action_discount_amount` | `coreshop_payment_provider_rule_action_discount_amount` |
| `CoreBundle\Form\Type\Notification\Action\StoreOrderMailConfigurationType` | `coreshop_notification_rule_action_store_mail` | `coreshop_notification_rule_action_store_order_mail` |

### `active` of payment providers is serialized as a boolean

The serializer configuration of `PaymentProvider` (PaymentBundle and CoreBundle, groups `List` and `Detailed`) exposes
`active` as a boolean (`true`/`false`) instead of a string (`"1"`/`""`). API consumers that compare the string must
compare the boolean (#3316).

### The label of product specific price rules is saved

The label (and every other translation) of a product specific price rule entered in the object editor was dropped on
save: `EntityMerger` reset the `translations` of the rule to their stored state, because `ORMTranslatableListener`
maps them with cascade persist and remove only. `EntityMerger` now always merges the `translations` association of a
`TranslatableInterface`, so new and changed translations of entities stored through a CoreExtension data type are kept.
In Studio, changing one setting of a specific price rule also keeps the other settings (#3315).

### The label of product specific price rules can be edited in every language

The product specific price rules field of the Studio object editor edited the label in English only: the panel fell
back to `en` (and to `en`, `de` as languages), and nothing let the user choose another language. The field now has a
language select next to its "add" button that offers the valid languages of Pimcore; the label is edited and saved in
each of them, and the labels of the other languages are kept.

Schema forms (`DynamicForm`) lost the value of a localized field when the user switched to another language and back
if the entity had no translations when it was loaded: the backend serializes them as an empty list (`[]`), and the
form store dropped the values of the other languages from it. `DynamicForm` now keeps `translations` as an object
keyed by locale and no longer adds the current locale to the data of its parent.

### Index column names reserved by the worker

Saving an index now validates that no column uses a name the worker reserves for its own columns (#3316): for the
MySQL worker `o_id`, `o_key`, `o_virtualObjectId`, `o_virtualObjectActive`, `o_classId`, `o_className`, `o_type`,
`active` and, for localized columns, `oo_id`, `language`, `name`; for the OpenSearch worker, whose documents have one
namespace for all fields, `o_id`, `oo_id`, `o_key`, `o_classId`, `o_className`, `o_virtualObjectId`,
`o_virtualObjectActive`, `o_type`, `active`, `name` and `_relations` for every column; plus the system columns of the
index extensions. For the
MySQL worker such an index could not be saved before either (it failed with an error 500 while creating the tables).
An **existing OpenSearch index** with such a column (e.g. a column `name`) was accepted, although its values mixed
with the system attribute of the same name; it can no longer be saved until the column is renamed. Rename the column
(and the filters and code that use it), then save and re-index the index.

### Storefront fixes found by the storefront browser tests

The storefront browser tests of #3330 found the fixes below. None of them needs a change in a project; where a
template changed, overridden templates keep working (they only miss the fix). The changes that need projects to act
(POST forms with CSRF tokens for the cart, wishlist, address, currency and checkout actions, the logout token, credit
vouchers booked as payments, the payment total including the fee, state conditions of notification rules at the time
of the event, order keys of filters with underscores, the guest checkout with the email of a registered customer) ship
with 2027.1 (branch `2027.x`, `CHANGELOG-2027.1.x.md`).

#### Cart and wishlist

- The share link of a wishlist (`/wishlist?identifier=<token>`) showed every visitor their own list:
  `StorageListController::summaryAction()` now reads the token from the query as well as from the route
  (`/wishlist/{identifier}`).
- `StorageListBlamerListener` (login, registration) stores the list it assigns to the customer (new optional constructor
  argument `$manager`): a wishlist started as a visitor belongs to the customer in every browser.
- A voucher code typed into the cart is applied by any submit button of the cart form (Enter in the voucher field submits
  "Update cart"). Removing a voucher shows `coreshop.ui.success.voucher.successfully_removed`.
  `CartPriceRuleProcessor::process()` returns `false` when no action of the rule applies (the voucher form said
  "successfully applied" for a voucher that did not apply, e.g. a spent credit voucher).
- The shipping estimate of the cart page (`Cart/ShipmentCalculator/_widget.html.twig`) works again: it is rendered for
  carts with shippable items (`Cart/Summary/_items.html.twig`, controller reference `CartController::shipmentCalculationAction`
  with `::`), its form is named `coreshop_shipping_calculator` (the name `shop.js` posts) instead of `coreshop`, and the
  calculation gets the context of the cart. Overridden templates using `form.vars` of the old name need the new one.
- The cart summary (`Cart/Summary/_summary.html.twig`) shows the payment fee line like the checkout summary;
  `Cart/Summary/_item.html.twig` translates "Each" (`coreshop.ui.each`, new) and "Total".
- The wishlist heart of the category tiles (`Category/_grid`, `Category/_list`) checks the wishlist permissions
  (it checked the cart permissions and hid the heart for products out of stock), like the product page.
- Quantities: the validation mapping of cart items (`OrderBundle/Resources/config/validation/CartItem.yml`) named the
  class `CoreShop\Component\Order\Model\CartItem`, which does not exist, so it never applied; it maps `OrderItem` now.
  `CartItemType` refuses an empty quantity and quantities of 0 and below (`coreshop.cart_item.quantity.not_blank`,
  `coreshop.cart_item.quantity.min`; before, the quantity modifier ignored them silently and the cart said "updated").
  `CartItemTypeExtension` takes the step and precision of the quantity from the unit of the item (or the default unit of
  the product) and refuses more decimal places than the unit allows (`coreshop.cart_item.quantity.integer`,
  `coreshop.cart_item.quantity.precision`, new validator translations); `CartItemQuantityDataMapper` maps the unit before
  the quantity, and `CartItemQuantityModifier` updates the quantity in the default unit when only the unit changes. The
  errors of the item quantities are shown as flash messages of the cart.
- The add-to-cart button of a tracked product without stock is disabled with a message
  (`coreshop.ui.add_to_cart_not_available`); the server refused such a product before as well.
- The quote of the cart page: a "Request a quote" button (`coreshop.ui.request_quote`, a POST form to
  `coreshop_cart_create_quote`). `CartController::createQuoteAction` sends visitors to the login page (target: the cart),
  refuses an empty cart and a cart without invoice address with an error flash (`coreshop.ui.error.quote.cart_empty`,
  `coreshop.ui.error.quote.address_missing`; before: a visitor's cart became a quote nobody could open, a cart without
  address failed with 500) and checks that the workflow allows the transition. `Quote/show.html.twig` is built from the
  order partials (`Common/Order/_item`, `Checkout/steps/summary/_summary`, addresses) with the quote number as heading;
  the old table showed no quantity for normal items. Overridden templates keep working.

#### Checkout

- The summary step offers the quote button to logged-in customers only (`Checkout/steps/summary.html.twig`), and
  `SummaryCheckoutStep::getResponse()` turns the cart into the quote itself (new optional constructor argument
  `StateMachineManagerInterface $stateMachineManager`; without it, it redirects to `coreshop_cart_create_quote` as
  before) and turns no guest cart into a quote (redirect to the summary): a guest lost the cart to a quote and landed on
  the login page.
- An unknown checkout step and an optional step the cart skips (`/checkout/shipping` for digital products only,
  `/checkout/payment` of a cart without total) redirect to the homepage (it was an HTTP 500).
- `Checkout/layout.html.twig` renders the flash messages and the error of a step that could not be committed
  (`exception`, translated: `coreshop.ui.error.coreshop_checkout_*`, new keys); `address_customer.html.twig` no longer
  includes the flash messages itself. The "add new shipping address" footer of the address step is shown unless the
  invoice address is used as shipping address (it was always hidden).
- The login form of the customer step gets the path without the base URL as target and failure path (it doubled
  the front controller or sub directory of the shop: the login on the customer step ended in a 404 there).
- Guests have to accept the terms (`IsTrue` on `termsAccepted` of `GuestRegistrationType`; the checkbox was shown but
  not checked).
- Zero-total orders dispatch `CheckoutEvents::CHECKOUT_DO_POST` once (it was dispatched twice).
- `Checkout/steps/shipping.html.twig` says when no carrier ships the cart (`coreshop.ui.cart.shipment.no_valid_carrier_found`).
- The items of the summary (`Common/Order/_item.html.twig`) show the quantity; gift items have no remove button;
  "Each", "Total" and "Remove" are translated.

#### Payments (storefront and Payum)

- `CoreShop\Bundle\PayumBundle\Storage\LockingStorage` is enabled again (`payum.storage.doctrine.orm.class`): Payum's
  requests read the payment with a row lock (`SELECT ... FOR UPDATE`) inside their transaction, so a notification of
  the payment provider and the customer returning from the capture no longer both apply the same transition
  (an order got two "complete" payment state changes). It no longer calls `Connection::setAutoCommit(false)`, which
  commits the open transaction under doctrine/dbal 4. `TransactionListener` commits only an active transaction.
- `/pay/{order}` (`coreshop_payment`, deprecated) pays only orders of the logged-in customer and answers 404 for any
  other order id; `/pay/{token}` (`coreshop_payment_token`) is unchanged. Links for guests use the token route.
- The "Cancel order and restore cart" button of the revise page works (it threw an exception): it cancels the order,
  puts its items (without gift items) into the current cart and redirects to the cart with
  `coreshop.ui.order.revise.cancelled` (new key).
- The payment settings of a gateway (`coreshop.payment.form.settings`) appear when a payment provider is chosen on the
  payment step and the revise page (`shop.js` looked for elements that the templates never rendered).

#### Customer account

- Account pages send visitors to the login page: `CustomerController` (profile, orders, order detail, addresses,
  address form, address delete, settings, change password) and `QuoteController::showAction` redirect a visitor to
  `coreshop_login` with the requested page as `target` (the login form posts it as `_target_path`); after the login
  the firewall leads back to it. Before, they redirected to `coreshop_index`. New protected helper
  `FrontendController::redirectVisitorToLogin(?string $target = null)` (target: a path without the base URL).
- `coreshop_customer_address_edit` accepts streets with `/` (requirement of `name` is `.+`, was `[^/]+`: the address
  book answered 500 for such an address).
- `AddressType`: the `state` field is optional (`required: false`, empty option). Before, the browser preselected the
  first state of any country and every address saved through the form got it.
- The address book shows the country name (was the ISO code through `__toString()`).
- `RegisterController`: a logged-in customer is sent to the profile (the controller read `CustomerContextInterface`,
  which it never subscribed, so the registration form was shown); `getCustomer()` uses the shopper context.
  The password reset request reads the field named after the login identifier (`username` failed before).
- `CustomerRegistrationFormSubscriber` (final) maps the submitted registration onto an existing guest with the same
  email in `FormEvents::SUBMIT` (new method `submit()`): the `setData()` of the old PRE_SUBMIT listener was ignored (the
  form data is locked when the controller passes it), so every registration created a second customer next to the
  guest. `preSubmit()` is deprecated, no longer subscribed and does nothing.
- The templates link to `logout_path()` instead of `path('coreshop_logout')` (`Customer/_userwidget`,
  `Customer/_header`, `Header/_header`): the same path, plus the CSRF token when a project turns on `enable_csrf` for
  the logout of its firewall.

#### Currencies and languages

- `coreshop_switch_currency` only switches to the currencies the store offers (404 for others; before, a currency of
  another store was set on the cart while the prices stayed in the store's currency). It leads back to the referer of
  the same host, else to the homepage (it redirected to any referer). `Currency/_widget.html.twig` shows no dropdown
  for a store with one currency.
- The language switcher (`LocaleSwitcherExtension`, `coreshop_locale_switcher()`) keeps the query of the page (search
  term, sort order, page) and links slugs of products and categories with the base URL of the request (it linked
  `/de/t-shirt` without the front controller or sub directory of the shop).
- German storefront: 22 missing translations added (`messages.de.yaml`: cart list, password reset messages, brand,
  "no description", "no address", tax labels, ...), `coreshop.ui.price.per_unit_name` is "pro %s". Hard-coded English
  texts are translated: the search button (`coreshop.ui.search`, `Search/_widget`), the menu toggle (`coreshop.ui.menu`,
  `coreshop.ui.toggle_navigation`, `Header/_header`, `Category/_menu`) and the greeting of the account menu
  (`coreshop.ui.greeting` with `%name%`, `Customer/_userwidget`; new keys `coreshop.ui.menu`, `coreshop.ui.greeting`).

#### Catalog, filters and the OpenSearch worker

- OpenSearch worker (`OpenSearchWorker`, `OpenSearchWorker\Listing`, the condition renderers): conditions, values and
  sorting address localized fields in the language of the listing (`name` → `name.en`, new public methods
  `OpenSearchWorker::getFieldPath()` and `getFieldType()`), boolean values are cast, `LIKE` is case-insensitive with
  MySQL's `%` as wildcard (`NotLikeCondition` supported), `ConcatCondition` with `OR` matches one of its conditions
  (it combined them with AND), comparisons (`CompareCondition`: `<>`, `>`, `>=`, `<`, `<=`) are rendered, relation
  conditions query the nested `_relations` documents, the values of a condition are aggregated per field with the
  conditions of the other fields (counts per product in the variant mode "include parent object"; products without a
  value are counted as `null`), `count()` returns all hits (it counted the loaded page), a listing without limit loads up
  to `index.max_result_window` (10 000) instead of OpenSearch's default of 10, and the order key of the filter is applied
  (with the id as tie-breaker). The `_relations` documents get an explicit mapping (`fieldname` keyword, `dest` integer,
  ...): **save and re-index an OpenSearch index to get it**; until then the relation conditions and the values of
  relation fields whose name is not lowercase find nothing, as before.
- Filters: pre-conditions always use their configured values (the request parameters of the category page could change
  or lift them, `FilterProcessor`), the inner conditions of a nested condition are read from the stored configuration
  (they came back as arrays and were ignored), the range condition ignores products without a value for its bounds, the
  category (multi)select conditions use `InArrayCondition` (rendered as `LIKE '%,7,%'` by MySQL, as terms by
  OpenSearch), the search pre-condition is keyed `PRECONDITION_<name>` (its columns were prefixed instead), and the
  category page keys its store and category conditions as pre-conditions (a category condition offered the categories
  of the whole store). The parent category ids of a product are stored once each (index extensions; re-index to
  update existing documents).
- Category page (`CategoryController`): the page size is limited to the offered sizes (`perPageAllowed`; an arbitrary
  `perPage` loaded the whole category), an unknown `type` falls back to the default list mode, the variant mode `hide`
  hides variants also without a filter (Pimcore's listings include variants by default), the sort select shows the
  sorting actually applied, and the pagination keeps the path parameters of the legacy category route
  `/{name}~c{category}` (new Twig function `coreshop_current_route_parameters()`; the links failed with an error 500).
  `SearchController` matches the whole store id (store 1 matched products of store 10 or 11).
- Storefront JavaScript (rebuilt `Resources/public`): quantity fields follow the precision of the chosen unit, the
  variant selection can start with any group, another sort order or page size starts on the first page, and the guest
  address form shows or hides the shipping address with its checkbox. The dev dependencies of the asset build are back
  on the toolchain the committed build is made with (`@symfony/webpack-encore` 4.7.0, `Resources/assets/package.json`
  and `package-lock.json`; Dependabot had bumped it to 7.x, which needs another configuration). See
  `docs/03_Development/15_Frontend_Bundle/04_Assets.md` for the reproducible build.

#### Notification rules and mails

- The notifications of payments, invoices, shipments and of an order edited in the backend have the parameters of the
  order (`AbstractNotificationRuleListener::orderParameters()`): `_locale`, `recipient`, `firstname`, `lastname`,
  `orderNumber`, `store_id`. Before, the actions "mail" and "store mail" of these types failed ("Language is not set",
  no recipient, "Store is not set"); the order notifications have `store_id` too.
- The condition "stores" of user notifications uses the store of the request (`store_id`); a customer belongs to no
  store and the condition never matched. `StoreOrderMailActionProcessor` read `$params['store']` (undefined) instead of
  `store_id`.
- The order mail action ("order mail", "store order mail") with invoices or shipments as attachments: a store without
  the wkhtmltopdf options of the configuration failed with a `TypeError` in `OrderDocumentWkhtmlPrintOptionsListener` and
  the mail was not sent; the listener keeps the default options, and `OrderMailProcessor` sends the mail without a
  document that cannot be rendered (it caught `\Exception` only).
- Installed mail documents (`FrontendBundle/Resources/install/pimcore/documents.yml`): the English registration mail had
  the German subject; the German order confirmation said "eingangen". Existing installations keep their documents.

#### Full page cache, tracking, SEO, accessibility

Projects with session-dependent routes of their own add them to the full page cache exclusions; projects with Google
trackers load the Google scripts themselves:

- Pimcore's full page cache: the new `FullPageCacheExclusionListener` (FrontendBundle) keeps pages that depend on the
  visitor out of the cache (Pimcore's `FullPageCacheListener::disable()`): pages of the routes in
  `core_shop_frontend.full_page_cache.excluded_routes` (login, register, password reset, cart, checkout, account,
  wishlist, quotes, orders, payment, currency switch, Payum), requests with a cookie of `excluded_cookies`
  (`APP_CORESHOP_REMEMBER_ME`, `REMEMBERME`, `_currency_*`, `_store_id`) or with a session that holds data, and pages
  of a logged-in user. Before, a customer coming back through "remember me" or a visitor with another currency could
  be served a page cached for someone else (and with a session storage that does not fill `$_SESSION` every session
  page). Projects with their own session-dependent routes or another remember-me cookie name add them to the
  configuration. Pages with forms of the visitor (product page, listings with product tiles: add-to-cart and wishlist
  forms) keep their CSRF tokens in the session and are not cached, as before. With multi carts enabled,
  `CartController::widgetAction()` builds the form of the named carts (`form`, not rendered by the mini cart template)
  without CSRF protection for visitors, so the mini cart puts no token into every visitor's session.
- Tracking: the trackers based on `GoogleMarketing\Tracker\Tracker` (`google-analytics-4`,
  `google-analytics-4-tag-manager`, `google-gtag-enhanced-ecommerce`, `google-analytics-enhanced-ecommerce`,
  `google-analytics-universal-ecommerce`) printed nothing since the Pimcore marketing bundle was dropped
  (`Tracker::buildCode()` returned null). Their calls are now put into the page by `GtmDataLayerBlockListener`
  together with the Tag Manager data layer, with the queue stubs of Google's snippets (`window.dataLayer`,
  `window.gtag`, `window.ga`): load gtag.js/analytics.js/the container yourself with your ids. Calls tracked in a
  request that redirects (cart add/remove) are kept in the flash bag (`coreshop_tracking_code`) and printed on the next
  page (they were lost). `GtmDataLayerBlockListener` has a new optional constructor argument (the Google tracker) and
  prints no empty `<script>` any more when nothing was tracked.
- SEO: `IndexController::indexAction()` puts the title and description of its document into the head
  (`SEOPresentationInterface::updateSeoMetadata($document)`); Pimcore >= 11 no longer does that, document pages had the
  shop name as title and no description. Controllers of your own document pages call it the same way.
- Header search: it was hidden below Bootstrap's `lg` breakpoint (`d-none d-lg-block`), so phones and tablets had no
  search; it now gets a row of its own there (`Header/_widgetbar.html.twig`).
- Accessibility: `aria-label`s for the search field, the quantity fields (product page, tiles, cart), the voucher field,
  the share link of the wishlist (new translation key `coreshop.ui.wishlist_share_link`) and the payment provider
  select. The select also gets the class `form-select` that was meant for it (the third argument of `form_widget()`
  was ignored).

### Base of percentage payment fees and amount conditions of payment provider rules

The payment provider rule actions `additionPercent`/`discountPercent` and the condition `amount` have a new setting
`base` (Studio: "Based on"): `amount_to_pay` — the total without the payment fee, i.e. after the discounts of credit
vouchers (default) — or `order_total` — the total without the payment fee plus what credit vouchers took off (#3330).

- **No migration, same base as before:** a configuration without `base` counts as `amount_to_pay`.
- New service `CoreShop\Component\Payment\Resolver\PayableAmountResolverInterface` (`getAmount($payable, $base)`,
  `getBase($configuration)`; default `PayableAmountResolver`, decorated by CoreBundle's
  `CoreShop\Component\Core\Payment\OrderPayableAmountResolver` for carts and orders). `AdditionPercentActionProcessor`,
  `DiscountPercentActionProcessor` and the payment `AmountConditionChecker` take it as a new optional constructor
  argument; without it they behave as before (`$price` / `getPaymentTotal()`).
- With the resolver the base is in the money of the store (like the rule amounts and the fee adjustment) and never
  contains the payment fee: before, the percentage was taken of `getPaymentTotal()` (minor units of 100, wrong for
  stores with another `decimal_factor`) and the payment step compared the amount condition with a total that already
  contained the fee of the provider chosen before.
- New form type `CoreShop\Bundle\PaymentBundle\Form\Type\Rule\Common\PayableAmountBaseChoiceType` (field `base` of the
  three configuration form types) and new form option `studio_default` (StudioFormBundle
  `StudioDefaultValueExtension`): the value a Studio schema form shows for a field without a value. New Studio
  translations `coreshop_payment_rule_base`, `coreshop_payment_rule_base_amount_to_pay`,
  `coreshop_payment_rule_base_order_total`.

### Studio shows labels instead of identifiers and translation keys

Studio showed identifiers and raw keys in several places: the titles of rule conditions and actions ("Condition:
customerGroups"), form fields without a label (`gatewayConfig`, `shippingRules`, the filter settings), the workflow
states and transitions of notification rule conditions, and states and transitions that had no translation.

- The rule editor names conditions and actions with `coreshop_condition_<type>` / `coreshop_action_<type>` ("Condition:
  Customer Groups"); the scope of notification rule types is no longer shown. New helpers `formatTypeLabel()`,
  `getTypeName()`, `getTypeTranslationKey()` and `useTypeLabel()` in `@coreshop/rule/src/rules/components`. The keys
  `coreshop_rule_condition_type_scoped` and `coreshop_rule_action_type_scoped` were removed. Custom condition and action
  types add `coreshop_condition_<type>` / `coreshop_action_<type>` to their `studio` translations.
- `FormSchemaGenerator` translates labels only when the key exists (form domain, then `studio`) and gives fields
  without a `label` one derived from their name (`coreshop_<snake_case name>`, otherwise the humanized name). Before,
  Studio showed the field name, and Pimcore created an empty translation for every unknown text it was asked for. The
  frontend (`DynamicForm`, choice widgets) translates only known keys: new `translateIfExists()` /
  `useTranslateIfExists()` in `@coreshop/studio-form`.
- The state and transition choices of notification rule conditions (`AbstractWorkflowPlaceConfigurationType`,
  `AbstractStateTransitionConfigurationType`) now have the labels `coreshop_workflow_state_<workflow>_<place>` /
  `coreshop_workflow_transition_<workflow>_<transition>`; the stored values are unchanged. Subclasses that override
  the choices are not affected.
- `WorkflowStateInfoManager` reads the Studio labels from the `studio` domain first, then `admin`. The sale detail
  header translates the states. 23 missing transition translations (payment, shipment, invoice, quote, sales type,
  `coreshop_order_confirm`) were added in English and German.
- Testing: new domain suite `domain_studio_translation` (every rule type and workflow state/transition has an English
  and a German `studio` translation). `RuleEditorElementInterface::getTitle()` and `FormElementInterface::getLabel()` (testing kit) and
  `SaleElementInterface::getStateLabels()` (core Behat) are new methods; other implementations must add them. New steps
  `… should be titled "…"`, `the "…" field should be labelled "…"`, `the opened sale should show the states:`. The
  raw-key check of `TranslationContext` also fails for field names (`baseCountry`) and identifiers after a prefix
  (`Condition: customerGroups`).

### The index and filter editors name their types

The column dialog of the index editor showed the identifiers of the getters and interpreters (`brick`,
`objectProperty`, …) while its nested interpreter selects showed some of them translated ("Object", "Expression") and the
others not; the worker select (`mysql`) and the filter conditions ("Filter: select") showed identifiers as well. Every
select and title of these types now shows a name from the `studio` domain; the stored values are unchanged:

| Type                                   | Translation key                          |
|----------------------------------------|------------------------------------------|
| Interpreter                            | `coreshop_index_interpreter_type_<type>` |
| Getter                                 | `coreshop_index_getter_type_<type>`      |
| Worker                                 | `coreshop_index_worker_type_<type>`      |
| Filter condition and pre-condition     | `coreshop_filter_condition_type_<type>`  |

- Custom interpreters, getters, workers and filter condition types of a project show their identifier until the project
  adds the key to its `studio` translations (e.g. `coreshop_index_interpreter_type_my_interpreter: 'My Interpreter'`).
- New helpers `getIndexTypeName()`, `getIndexTypeTranslationKey()`, `useIndexTypeName()` and
  `useFilterConditionTitle()` (IndexBundle `modules/shared/type-label.ts`) and the widget `TypeChoiceSelect`
  (registered for the block prefixes `coreshop_index_worker_choice`, `coreshop_index_interpreter_choice` and
  `coreshop_index_getter_choice`). The title of a filter condition is `coreshop_filter_condition_title`
  (`Filter: {{type}}`) and has the test id `coreshop-rule-condition-title`.
- Testing: the suite `domain_studio_translation` also checks that every interpreter, getter, worker and filter
  condition type has an English and a German name (new step `every interpreter, getter, worker and filter condition
  type of the indices should have a Studio translation in "…"`). Scenarios that select these types in Studio select
  them by their names ("Object Property" instead of `objectProperty`).
- The empty filter panel showed "Select" (the name of the legacy "Select" condition, `coreshop_filters_select`) instead
  of its hint; it now uses `coreshop_filters_select_hint`. The empty panels of cart price rules, product units, product
  price rules, carriers, shipping rules, tax rates and tax rule groups showed short texts like "Select carrier"; their
  `coreshop_<resource>_select` keys now say "Select a carrier to view details." like the other panels.

### Saving filters with the order direction "ASC" and the save errors of Studio

- Filters got the default order direction `ASC` (`Filter::$orderDirection`), while the choices of `FilterType` are
  `asc` / `desc`: a filter whose direction had never been changed could not be saved in Studio ("orderDirection: The
  selected choice is invalid."). New filters get `asc`, and `FilterType` accepts the direction in any case and stores it
  in lower case on the next save. No migration needed; the index listing sorts the same with either case.
- `EntityApi` (`@coreshop/resource`) now passes the message of the server on for answers with an error status (403,
  404, 500: `message` / `detail` of the JSON body) instead of only `Save request failed: <status>`, and reads a message
  given as a list. New helpers `createResponseError()` and `getResponseMessage()` in
  `@coreshop/resource/src/utils/error-handling`.

### Studio converts amounts with the configured decimal factor

Several Studio components converted money with a hard-coded factor of 100 instead of
`core_shop_currency.money_decimal_factor`, which shows wrong amounts (and stores wrong custom prices) with a factor such
as 1000 or 10000:

- `formatCurrency()` of `@coreshop/pimcore/src/utils` (all amounts of the sale detail: items, totals, payments,
  invoices, shipments) divides by the configured factor. It takes an optional fourth argument `decimalFactor`; without it
  the factor CurrencyBundle loads when Studio starts is used (`getMoneyDecimalFactor()` / `setMoneyDecimalFactor()` in
  `@coreshop/pimcore/src/utils/money`, 100 until it has been loaded). The signature stays compatible.
- Order creation: the prices of the products, the shipping price and the totals are formatted with the configured
  factor; the custom price of an item is a `MoneyInput`. The discount of an item is a percentage (as
  `CartItemsProcessor` applies it) and is no longer multiplied by 100: a discount of 10 was sent as 1000 %.
- The "Add Payment" dialog prefills the unpaid amount as the decimal amount of the configured factor (the
  `order-payment/add-payment` action multiplies it by the factor).
- The chart of the sales report converts the amounts with the configured factor.

The Studio package `@coreshop/order` now depends on `@coreshop/currency` (the OrderBundle already required
`coreshop/currency-bundle`).

### Testing kit and test services

The storefront browser tests and the shared testing kit of `coreshop/test-bundle` (#3330). The old
`CoreShop\Behat\*` class and service names keep working as aliases (deprecated since 2026.3.2); implementations of the
kit's interfaces outside the kit must add the new methods:

- Profile `ui_cache` (environment `test_cache`, `public/index_test_cache.php`, `config/packages/test_cache/`): the
  storefront with Pimcore's full page cache on, scenarios tagged `@ui_cache`; part of the testing kit's group
  `frontend`, CI runs it on the second shard. `src/Kernel.php`/`src/BehatKernel.php` register the dev bundles for
  `test_cache` too.
- All test environments share one mock session store (`config/packages/test/config.yaml`:
  `session.storage.factory.mock_file` with `%kernel.cache_dir%/../sessions`); `public/index_test_precision.php` no
  longer defines `PIMCORE_PROJECT_ROOT` a second time (it printed a PHP warning before the page).
- `StorefrontPageInterface` has new methods `setCookie()`, `showsAPage()`, `getTrackedCalls()`,
  `getAccessibilityProblems()`, `resizeWindow()`; `sendRequest()`/`postFormDirectly()` return the response `headers`.
  New kit contexts `DataLayerContext`, `ViewportContext`, `AccessibilityContext`; `FrontendInteractionTrait::revealCollapsed()`
  (the header and main menu elements open Bootstrap's collapsed navigation on narrow windows). New steps: full page
  cache (`the storefront route "…" should (not) be served from the full page cache (because "…")`), cookies, meta
  values as `/regex/`, document title/description, category SEO texts, `the storefront uses the tracker "…"` (core,
  test service `Behat\Service\Tracking\TrackerSwitch`), type registry "tracker".
- `StorefrontPageInterface` has two new methods `getCookieNames()` and `deleteCookie($name)`,
  `FrontendFormElementInterface` the new method `isRequired($form, $field)`; implementations outside the kit must add
  them.
- `CoreShop\Bundle\CoreBundle\Test\Service\NotificationRuleListener::getFiredParameters($type)`: the parameters of the
  notifications of a type (what the mail is rendered with).
- `StorefrontPageInterface` has two more new methods, `openPathOnHost($path, $host)` and `getVisibleText()`.
- New in the testing kit: `MailContext`, `Service\Mail\MailRecorder(Interface)`, `RecordedMail`,
  `Service\Messenger\TransportConsumer(Interface)`, `TranslationCatalogueContext`, configuration
  `core_shop_test.mails.transports` (CoreShop: `coreshop_notification`), storefront steps for other host names, visible
  texts and translation keys. `FrontendInteractionTrait::textOf()` reads no-break spaces as spaces. Fixed:
  `Setup\DocumentContext` (invalid regular expression of the editable steps; a page below `/` failed).
- Core Behat: `Setup\NotificationRuleConfigurationContext`, `Setup\OrderAdministrationContext`,
  `Setup\LocalizedDataContext`, mail document steps of `EmailDocumentContext`, `Behat\Service\Print\FallbackPdfProcessor`
  (decorates `CoreShop\Component\Pimcore\Print\ProcessorInterface` in the test environment), the type registry
  "notification rule". The test environment has the mail sender `shop@example.com` (`config/packages/test/config.yaml`).
- Behat profiles: the testing kit has templates for every profile (`src/CoreShop/Bundle/TestBundle/Resources/config/behat/`:
  `default.yml` (domain: formatters, error reporting, `@domain&&~@wip`) and `ui_cache.yml` are new; `profiles.yml`
  imports all five). CoreShop's own profiles (`src/CoreShop/Behat/Resources/config/profiles/*.yml`) now import them and
  only add the kernel (`default.yml`) and the environments of `ui_precision`/`ui_cache`; the resolved configuration of
  every profile is unchanged. If you imported one of core's profile files directly, you now get the kit's template
  through it; a bundle imports the kit's `profiles.yml` and deletes its own copies (Behat appends list settings such as
  the Chrome arguments of two configurations of the same profile). Checklist for bundle repositories:
  `docs/03_Development/16_Testing_Kit/03_Adopting.md`.
- Testing kit tooling: the domain profile runs over the lanes like the browser profiles (`coreshop-testkit all 6 domain`;
  `everything` now includes it, `browser` is the old meaning of `everything`). New settings
  `TESTKIT_PROFILE_<name>_BROWSER` (`0` for `default`: no lane Behat config, no browser), `TESTKIT_SCREENSHOT_DIR`,
  groups `domain` and `browser`; profiles unknown to `env.sh` get generic defaults (only `FEATURES` is required); a
  group skips profiles the app does not have. The planner reads suites and tag filters from the configuration as Behat
  resolves it (`bin/testkit/behat-config.php`, command `coreshop-testkit behat-config <profile>`), so imports relative to
  the project root work as well. The watchdog runs next to the Behat process instead of polling it every 5 seconds
  (every unit took at least 5 s).
- `CoreShop\Bundle\TestBundle\Context\Hook\PimcoreDaoContext::deleteObject()` (new, protected): the object purge ignores
  the Generic Data Index error `index_not_found_exception` (objects of a `Behat*` class left by a domain scenario, whose
  index was never created, made the purge of the next Studio/storefront scenario on the same database fail).

## 2026.3.1

### Security: SQL injection in the variant generator

The variant generator (`VariantGeneratorService`, used by the "Generate Variants" action in the admin) concatenated the
submitted attribute IDs and the product path into the SQL condition of the existing-variant lookup. An authenticated
backend user could inject SQL through the attribute IDs ([GHSA-37jc-gx47-5v9j](https://github.com/coreshop/CoreShop/security/advisories/GHSA-37jc-gx47-5v9j)).
Attribute IDs and paths are now bound as query parameters, and only positive integer attribute IDs are accepted by the
controller and the generator. `ValidAttributesTypeValidator` binds the attribute group path as well (#3321).

The existing-variant lookup now matches the full `,object|ID,` token of the relation query column, so attribute `1` no
longer matches a variant that only has attribute `12`.

### Other changes

- Behat contexts use PHP attributes instead of docblock annotations (#3303).

## 2026.3.0

### Pimcore 2026.3

CoreShop 2026.3 follows the Pimcore minor version and requires Pimcore 2026.3: `pimcore/pimcore`,
`pimcore/studio-ui-bundle`, `pimcore/studio-backend-bundle`, `pimcore/generic-data-index-bundle` and
`pimcore/opensearch-client` are now required as `^2026.3` (previously `^2026.2`). Update Pimcore to 2026.3 before
updating CoreShop. There are no other breaking changes compared to 2026.2.

### Country address formats are rendered in a Twig sandbox

The country address format is no longer rendered through the application's Twig environment but in a dedicated,
strict `Twig\Sandbox\Sandbox` (service `coreshop.address.formatter.sandbox`). Only a small allow-list of tags,
filters, tests and methods is available, and the new `AddressFormat` constraint rejects formats that use anything else
when a country is saved. CoreShop now requires `twig/twig` `^3.29` (#3304).

Existing address formats that use anything outside the allow-list (e.g. `raw` or custom Twig extensions) now throw a
`Twig\Sandbox\SecurityError` when rendered. See [Address Format](docs/03_Development/02_Localization/02_Countries/03_Address_Format.md)
and `UPGRADE-5.1.md`.

### Merged from 5.1.4

- All changes merged from 5.1.4, among them: Studio indexes no longer drop columns that share a class field (#3296)
  and submitted index columns are matched to the stored ones by name (#3299).

### Other changes

- Psalm: the doctrine/dbal 4.6 `Type` deprecations are reported as info (#3298).
- CI: upmerge pull requests are opened as coreshop-bot, and the 5.0 / 5.1 pull request workflows get the required-check
  gate (#3294, #3286).

