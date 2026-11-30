## Unreleased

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

**Amounts saved through Studio before 2026.4 are stored too large.** In 2026.2 and 2026.3 (and the 2026.1 beta) the
Studio inputs of `MoneyType` fields showed and sent the stored amount in the smallest unit (`38312`), and the form
multiplied it by the decimal factor again: every save through Studio stored the amount 100 times too large with the
default `decimal_factor` of 100 (10 000 times when it was saved twice, and so on). Affected are the amounts in the
configurations of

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

### Storefront (FrontendBundle): cart and wishlist actions are POST forms with a CSRF token

Removing a cart item, removing a voucher, turning the cart into a quote and removing a wishlist item were plain
links (GET requests without a token): any other site could make the browser of a customer remove items from the
cart or the wishlist. These routes now accept POST only and check a CSRF token (#3330):

| Route | Methods | Token id (`_token`) | Other parameters |
|-------|---------|---------------------|------------------|
| `coreshop_cart_remove` | POST | `coreshop_cart_remove` | `cartItem` (path) |
| `coreshop_cart_remove_price_rule` | POST | `coreshop_cart_remove_price_rule` | `code` (form field) |
| `coreshop_cart_create_quote` | POST | `coreshop_cart_create_quote` | |
| `coreshop_wishlist_remove` | POST | `coreshop_wishlist_remove` | `item` (path) |

A GET answers 405 (`/wishlist/remove/{id}` 404: it is taken for the share link of a list); a POST without a valid
token changes nothing and redirects to the cart (wishlist) with the flash message `coreshop.ui.error.invalid_csrf_token`
(new translation key).

**If your project overrides these templates, replace the links by forms** (see
[Best Practices](docs/03_Development/15_Frontend_Bundle/02_Best_Practices.md#actions-that-change-data-post-forms-with-a-csrf-token)):

- `Cart/Summary/_item.html.twig` (remove button: `<button type="submit" form="coreshop-cart-remove-{{ item.id }}">`)
  together with `Cart/Summary/_items.html.twig` (renders the forms `coreshop-cart-remove-<id>` and
  `coreshop-cart-remove-voucher-<n>` after the cart form),
- `Cart/Summary/_rules.html.twig` (voucher remove button: `form="coreshop-cart-remove-voucher-{{ loop.index }}"`),
- `Cart/_widget.html.twig` (mini cart),
- `Wishlist/summary.html.twig`, `Product/detail.html.twig`, `Product/_preview.html.twig`, `Category/_grid.html.twig`,
  `Category/_list.html.twig` (remove from the wishlist).

### Storefront: other changes in the cart and the wishlist

Fixes of the cart and the wishlist pages; overridden templates may need the changes named here (#3330):

- The share link of a wishlist (`/wishlist?identifier=<token>`) showed every visitor their own list:
  `StorageListController::summaryAction()` now reads the token from the query as well as from the route
  (`/wishlist/{identifier}`).
- `StorageListBlamerListener` (login, registration) stores the list it assigns to the customer (new optional constructor
  argument `$manager`): a wishlist started as a visitor belongs to the customer in every browser.
- A voucher code typed into the cart is applied by any submit button of the cart form (Enter in the voucher field submits
  "Update cart"). Removing a voucher shows `coreshop.ui.success.voucher.successfully_removed`.
- The shipping estimate of the cart page (`Cart/ShipmentCalculator/_widget.html.twig`) works again: it is rendered for
  carts with shippable items (`Cart/Summary/_items.html.twig`, controller reference `CartController::shipmentCalculationAction`
  with `::`), its form is named `coreshop_shipping_calculator` (the name `shop.js` posts) instead of `coreshop`, and the
  calculation gets the context of the cart. Overridden templates using `form.vars` of the old name need the new one.
- The cart summary (`Cart/Summary/_summary.html.twig`) shows the payment fee line like the checkout summary;
  `Cart/Summary/_item.html.twig` translates "Each" (`coreshop.ui.each`, new) and "Total".
- The wishlist heart of the category tiles (`Category/_grid`, `Category/_list`) checks the wishlist permissions
  (it checked the cart permissions and hid the heart for products out of stock), like the product page.

### Storefront: checkout

Placing the order and the checkout forms are CSRF protected now; custom checkout steps and overridden step templates
must pass the token (#3330):

- **Placing the order needs a CSRF token.** `coreshop_checkout_do` (`CheckoutController::doCheckoutAction`) checks the
  token `coreshop_checkout_do` (query or form field `_token`); without a valid one it places no order and redirects to
  the summary step with `coreshop.ui.error.invalid_csrf_token`. `SummaryCheckoutStep` redirects there with the token
  (new optional constructor arguments `CsrfTokenManagerInterface $csrfTokenManager` and `StateMachineManagerInterface
  $stateMachineManager`; the token id is `SummaryCheckoutStep::CHECKOUT_DO_TOKEN_ID`). **A custom last checkout step
  that redirects to `coreshop_checkout_do` must add `_token`** (`csrf_token('coreshop_checkout_do')`).
- **The checkout forms are CSRF protected**: `Checkout\AddressType`, `Checkout\CarrierType`, `Checkout\PaymentType`,
  `Checkout\SummaryType` and the revise form `Order\PaymentType` set `csrf_protection: true` (`AbstractResourceType`
  disables it). Overridden step templates that call `form_end(form, {render_rest: false})` must render
  `form_row(form._token)`.
- The quote button of the summary step turns the cart into a quote in `SummaryCheckoutStep::getResponse()` and redirects
  to the quote; it redirected to `coreshop_cart_create_quote`, which now takes POST requests with its own token only
  (the button would end in a 405).
- The remove button of the summary items (`Common/Order/_item.html.twig`) is a `<button form="coreshop-cart-remove-<id>">`
  of a POST form rendered by `Checkout/steps/summary.html.twig` (it was a GET link to `coreshop_cart_remove`, which
  now answers 405); gift items have no remove button. "Each", "Total" and "Remove" are translated.
- An unknown checkout step and an optional step the cart skips (`/checkout/shipping` for digital products only,
  `/checkout/payment` of a cart without total) redirect to the homepage (it was an HTTP 500).
- `Checkout/layout.html.twig` renders the flash messages and the error of a step that could not be committed
  (`exception`, translated: `coreshop.ui.error.coreshop_checkout_*`, new keys); `address_customer.html.twig` no longer
  includes the flash messages itself. The "add new shipping address" footer of the address step is shown unless the
  invoice address is used as shipping address (it was always hidden).
- The login form of the customer step gets the path without the base URL as target and failure path (it doubled
  the front controller or sub directory of the shop: the login on the customer step ended in a 404 there).
- Guests have to accept the terms (`IsTrue` on `termsAccepted` of `GuestRegistrationType`), and the email of a
  registered customer is rejected (`coreshop.form.type.customer_guest.validation_groups` is now
  `[coreshop, coreshop_customer_guest]`; message `coreshop.form.guest.email_is_customer`).
- Zero-total orders dispatch `CheckoutEvents::CHECKOUT_DO_POST` once (it was dispatched twice).
- `Checkout/steps/shipping.html.twig` says when no carrier ships the cart (`coreshop.ui.cart.shipment.no_valid_carrier_found`).

### Storefront and Payum: payments

Payments of the storefront and of Payum (#3330):

- `CoreShop\Bundle\PayumBundle\Storage\LockingStorage` is enabled again (`payum.storage.doctrine.orm.class`): Payum's
  requests read the payment with a row lock (`SELECT ... FOR UPDATE`) inside their transaction, so a notification of
  the payment provider and the customer returning from the capture no longer both apply the same transition
  (an order got two "complete" payment state changes). It no longer calls `Connection::setAutoCommit(false)`, which
  commits the open transaction under doctrine/dbal 4. `TransactionListener` commits only an active transaction.
- `/pay/{order}` (`coreshop_payment`, deprecated) pays only orders of the logged-in customer and answers 404 for any
  other order id; `/pay/{token}` (`coreshop_payment_token`) is unchanged.
- The "Cancel order and restore cart" button of the revise page works (it threw an exception): it cancels the order,
  puts its items (without gift items) into the current cart and redirects to the cart with
  `coreshop.ui.order.revise.cancelled` (new key). It needs the CSRF token of the revise form.
- The payment settings of a gateway (`coreshop.payment.form.settings`) appear when a payment provider is chosen on the
  payment step and the revise page (`shop.js` looked for elements that the templates never rendered).

### Credit vouchers are a payment, not a discount

A credit voucher (cart price rule action `voucherCredit`, voucher codes with `isCreditCode`) is a multi-purpose voucher in
the sense of EU VAT: a means of payment. Until 2026.3 its credit was a discount on the items (incl. tax), which reduced
the taxable amount and the VAT of the order, and it paid neither the shipping nor the payment fee. Since 2026.4 (#3330):

- **Prices, totals and taxes stay as without the voucher.** `VoucherCreditActionProcessor` discounts nothing (its
  constructor is unchanged, `getDiscount()` is deprecated); it keeps the rule on the cart while the code has credit.
  The price rule item of a credit voucher has the discount 0.
- New cart processor `CoreShop\Component\Core\Order\Processor\CartVoucherCreditProcessor` (priority 290, after
  `CartPaymentProcessor`): the credit pays the open gross total (items, shipping, payment fee) up to the remaining
  credit, as a **neutral adjustment** of the new type `AdjustmentInterface::VOUCHER_CREDIT` (`voucher_credit`, label =
  voucher code, negative amount). The credit is converted from its currency into the currency of the store (before:
  into the currency of the cart, which is not the currency of the cart amounts).
- **Placing the order books it as a payment** (`coreshop_payment`, no payment provider, state `completed`, details
  `voucher_code`, `voucher_credit_amount`, `voucher_credit_currency`) and adds the amount to `creditUsed` of the code:
  new service `CoreShop\Component\Core\Payment\VoucherCreditPaymentManagerInterface`, workflow callbacks
  `book_voucher_credit_payments` (`coreshop_order` `create`), `refund_voucher_credit_payments` (`coreshop_order`
  `cancel`) and `return_voucher_credit` (`coreshop_payment` `refund`) in CoreBundle. A code pays several orders until
  its credit is spent; a spent code is refused like an invalid one.
- An order the vouchers pay completely is `paid` and `confirmed` without a payment of a payment provider (zero-total
  path of the checkout, which now also applies when the total is not 0 but nothing is left to pay); otherwise the
  payment provider's payment is created for the rest (`OrderPaymentProvider` has a new optional constructor argument
  `PaymentRepositoryInterface $paymentRepository` and subtracts the completed payments of the order).
- Cancelling the order (also "Cancel" on the revise page) or refunding the voucher payment in Studio refunds it and
  gives the credit back. `VoucherModifier` changes `creditUsed` only for price rule items with a discount (orders booked
  as a discount before 2026.4, custom actions).
- The storefront shows "Paid with voucher CODE" and "Amount to pay" below the total (new template
  `Common/Order/_voucher_payments.html.twig`, included by `Cart/Summary/_summary.html.twig` and
  `Checkout/steps/summary/_summary.html.twig`; new translations `coreshop.ui.paid_with_voucher`,
  `coreshop.ui.amount_to_pay`), the Studio sale detail summary rows `voucher_credit`/`amount_to_pay` and the voucher
  payment in the payments tab (Studio keys `coreshop_paid_with_voucher`, `coreshop_amount_to_pay`), the invoice PDF
  the voucher payments below the total. **Projects that override the summary templates should include the new
  template.** The revise page no longer counts a completed voucher payment as "order already paid".

**Existing orders are not migrated.** Orders placed before 2026.4 keep the credit as a discount (lower total and
VAT, no voucher payment); cancelling them still gives the credit back through `VoucherModifier`. Carts that hold a
credit voucher are recalculated with the new behaviour on their next change. Check accounting exports and integrations
that read the discount of credit vouchers: the credit is a payment now (`coreshop_payment` without provider).

### Payment total includes the payment fee

`CartPaymentProcessor` set the payment total (`getPaymentTotal()`) before it added the payment fee: the payment total
of a cart lacked the fee (an order got it only when it was recalculated after it had become immutable). It is the whole
total now, so the payments of an order (credit vouchers and the payment provider) add up to it (#3330).
`CartPriceRuleProcessor::process()` returns `false` when no action of the rule applies (the voucher form said
"successfully applied" for a voucher that did not apply, e.g. a spent credit voucher).

### Base of percentage payment fees and amount conditions of payment provider rules

The payment provider rule actions `additionPercent`/`discountPercent` and the condition `amount` have a new setting
`base` (Studio: "Based on"): `amount_to_pay` — what is paid with the payment provider, i.e. the total without the
payment fee minus what credit vouchers pay (an order paid completely by vouchers has no percentage fee) — or
`order_total` — the full total without the payment fee (#3330).

- **No migration, same results as 2026.3:** a configuration without `base` counts as `amount_to_pay`. Until 2026.3 a
  credit voucher was a discount and reduced the total the fee was calculated on, which is what
  `amount_to_pay` does now that the voucher is a payment. Set `order_total` to charge the fee on the full order total.
- New service `CoreShop\Component\Payment\Resolver\PayableAmountResolverInterface` (`getAmount($payable, $base)`,
  `getBase($configuration)`; default `PayableAmountResolver`, decorated by CoreBundle's
  `CoreShop\Component\Core\Payment\OrderPayableAmountResolver` for carts and orders). `AdditionPercentActionProcessor`,
  `DiscountPercentActionProcessor` and the payment `AmountConditionChecker` take it as a new optional constructor
  argument; without it they behave as before (`$price` / `getPaymentTotal()`).
- With the resolver the base is in the money of the store (like the rule amounts and the fee adjustment) and never
  contains the payment fee: before, the percentage was taken of `getPaymentTotal()` (minor units of 100, wrong for
  stores with another `decimal_factor`) and the payment step compared the amount condition with a total that already
  contained the fee of the provider chosen before.
- `VoucherCreditPaymentManagerInterface` has two new methods, `getCreditVoucherCodes(OrderInterface $cart)` and
  `getVoucherCredit(OrderInterface $order)`; `CartVoucherCreditProcessor` lost its first constructor argument
  (`CartPriceRuleVoucherRepositoryInterface`; the manager finds the codes now).
- New form type `CoreShop\Bundle\PaymentBundle\Form\Type\Rule\Common\PayableAmountBaseChoiceType` (field `base` of the
  three configuration form types) and new form option `studio_default` (StudioFormBundle
  `StudioDefaultValueExtension`): the value a Studio schema form shows for a field without a value. New Studio
  translations `coreshop_payment_rule_base`, `coreshop_payment_rule_base_amount_to_pay`,
  `coreshop_payment_rule_base_order_total`.

### Storefront: customer account

The account pages, the address book and the logout are protected against requests of other sites; projects that
override the templates or configure the firewall themselves must follow (#3330):

- **Account pages send visitors to the login page.** `CustomerController` (profile, orders, order detail, addresses,
  address form, address delete, settings, change password) and `QuoteController::showAction` redirect a visitor to
  `coreshop_login` with the requested page as `target` (the login form posts it as `_target_path`); after the login
  the firewall leads back to it. Before, they redirected to `coreshop_index`. New protected helper
  `FrontendController::redirectVisitorToLogin(?string $target = null)` (target: a path without the base URL).
- **Deleting an address is a POST form with a CSRF token.** `coreshop_customer_address_delete` only accepts POST
  (GET → 405) and checks the token `coreshop_customer_address_delete` (field `_token`; missing/wrong → error flash,
  redirect to the address book, nothing deleted). Projects that override `Customer/addresses.html.twig` must replace
  the delete link by a form:
  ```twig
  <form method="post" action="{{ path('coreshop_customer_address_delete', {address: address.id}) }}">
      <input type="hidden" name="_token" value="{{ csrf_token('coreshop_customer_address_delete') }}">
      <button type="submit">{{ 'coreshop.ui.delete'|trans }}</button>
  </form>
  ```
- **The address form of the account has CSRF protection** (`csrf_protection: true` passed by
  `CustomerController::addressAction`; `AddressType` is a resource form type without it). A template that renders the
  form with `form_end(form, {render_rest: false})` must render `form._token`.
- **Logging out needs a CSRF token.** The templates link to `logout_path()` instead of `path('coreshop_logout')`, and
  the firewall's logout has `enable_csrf: true` (`config/packages/security.yaml`, installation docs). Add
  `enable_csrf: true` to the `logout` of your `coreshop_frontend` firewall and use `logout_path()` in overridden
  templates (`Customer/_userwidget`, `Customer/_header`, `Header/_header`); without the token a GET of `/logout`
  answers 403 and keeps the customer logged in. Without `enable_csrf` `logout_path()` is the plain path as before.
- `coreshop_customer_address_edit` accepts streets with `/` (requirement of `name` is `.+`, was `[^/]+`: the address
  book answered 500 for such an address).
- `AddressType`: the `state` field is optional (`required: false`, empty option). Before, the browser preselected the
  first state of any country and every address saved through the form got it.
- The address book shows the country name (was the ISO code through `__toString()`).
- `RegisterController`: a logged-in customer is sent to the profile (the controller read `CustomerContextInterface`,
  which it never subscribed, so the registration form was shown); `getCustomer()` uses the shopper context.
  The password reset request reads the field named after the login identifier (`username` failed before).
- `CustomerRegistrationFormSubscriber` (final) maps the submitted registration onto an existing guest with the same
  email in `FormEvents::SUBMIT` (method `submit()`, was `preSubmit()`): the `setData()` of the old PRE_SUBMIT listener
  was ignored (the form data is locked when the controller passes it), so every registration created a second
  customer next to the guest.
- `Common/Order/_item.html.twig` shows the quantity (summary step, thank-you page, revise page, order detail, quote).

### Storefront: quotes

Requesting a quote from the cart and the quote page (#3330):

- The cart page has a "Request a quote" button (`coreshop.ui.request_quote`): a POST form to
  `coreshop_cart_create_quote` with the token `coreshop_cart_create_quote`.
- `CartController::createQuoteAction` sends visitors to the login page (target: the cart), refuses an empty cart and a
  cart without invoice address with an error flash (`coreshop.ui.error.quote.cart_empty`,
  `coreshop.ui.error.quote.address_missing`; before: a visitor's cart became a quote nobody could open, a cart without
  address failed with 500) and checks that the workflow allows the transition.
- The summary step offers the quote button to logged-in customers only (`Checkout/steps/summary.html.twig`), and
  `SummaryCheckoutStep::getResponse()` turns no guest cart into a quote (redirect to the summary): a guest lost the
  cart to a quote and landed on the login page.
- `Quote/show.html.twig` is built from the order partials (`Common/Order/_item`, `Checkout/steps/summary/_summary`,
  addresses) with the quote number as heading (`data-test-quote-detail`); the old table showed no quantity for normal
  items. Overridden templates keep working.

### Storefront: currencies and languages

The currency switch is a POST form now; projects that override its template must follow (#3330):

- **Switching the currency is a POST form with a CSRF token.** `coreshop_switch_currency`
  (`CurrencyController::switchAction`, `/switch-currency/{currencyCode}`) accepts POST only (GET → 405) and checks the
  token `coreshop_switch_currency` (field `_token`; without a valid one nothing changes, global error flash
  `coreshop.ui.error.invalid_csrf_token`). It changed the currency of the cart (persisted) on any GET, also for links
  of other sites. Only the currencies the store offers can be chosen (404 for others; before, a currency of another
  store was set on the cart while the prices stayed in the store's currency). It leads back to the referer of the same
  host, else to the homepage (it redirected to any referer). New constant `CurrencyController::SWITCH_TOKEN_ID`.
  **Projects that override `Currency/_widget.html.twig` must render forms instead of links:**
  ```twig
  {% for currency in currencies %}
      <form method="post" action="{{ path('coreshop_switch_currency', {'currencyCode': currency.isoCode}) }}">
          <input type="hidden" name="_token" value="{{ csrf_token('coreshop_switch_currency') }}">
          <button type="submit" class="dropdown-item">{{ currency.name }} ({{ currency.isoCode }})</button>
      </form>
  {% endfor %}
  ```
- The language switcher (`LocaleSwitcherExtension`, `coreshop_locale_switcher()`) keeps the query of the page (search
  term, sort order, page) and links slugs of products and categories with the base URL of the request (it linked
  `/de/t-shirt` without the front controller or sub directory of the shop).
- German storefront: 22 missing translations added (`messages.de.yaml`: cart list, password reset messages, brand,
  "no description", "no address", tax labels, ...), `coreshop.ui.price.per_unit_name` is "pro %s". Hard-coded English
  texts are translated: the search button (`coreshop.ui.search`, `Search/_widget`), the menu toggle (`coreshop.ui.menu`,
  `coreshop.ui.toggle_navigation`, `Header/_header`, `Category/_menu`) and the greeting of the account menu
  (`coreshop.ui.greeting` with `%name%`, `Customer/_userwidget`; new keys `coreshop.ui.menu`, `coreshop.ui.greeting`).

### Notification rules and mails

State conditions, parameters and mail actions of notification rules (#3330):

- **State conditions compare the state at the time of the event.** The rules run later in the messenger handler; the
  conditions order state, payment state, shipping state, invoice state, sale state, quote state and the state of a
  payment, invoice or shipment (`SimpleStateChecker`) compared the state the subject had when the handler ran: all
  notifications of a checkout saw the order "confirmed" (a rule "order state is confirmed" sent a mail for every one
  of them, "order payment state is paid" for every notification of the order, also those before the payment). The
  listeners now pass the states of the subject as the parameter `states` (`AbstractNotificationRuleListener::states()`)
  and `SimpleStateChecker` compares those; notifications without the parameter (custom listeners, queued messages of
  older versions) are checked against the current state as before.
- The notifications of payments, invoices, shipments and of an order edited in the backend have the parameters of the
  order (`AbstractNotificationRuleListener::orderParameters()`): `_locale`, `recipient`, `firstname`, `lastname`,
  `orderNumber`, `store_id`. Before, the actions "mail" and "store mail" of these types failed ("Language is not set",
  no recipient, "Store is not set"); the order notifications have `store_id` and `states` too.
- The condition "stores" of user notifications uses the store of the request (`store_id`); a customer belongs to no
  store and the condition never matched. `StoreOrderMailActionProcessor` read `$params['store']` (undefined) instead of
  `store_id`.
- The order mail action ("order mail", "store order mail") with invoices or shipments as attachments: a store without
  the wkhtmltopdf options of the configuration failed with a `TypeError` in `OrderDocumentWkhtmlPrintOptionsListener` and
  the mail was not sent; the listener keeps the default options, and `OrderMailProcessor` sends the mail without a
  document that cannot be rendered (it caught `\Exception` only).
- Installed mail documents (`FrontendBundle/Resources/install/pimcore/documents.yml`): the English registration mail had
  the German subject; the German order confirmation said "eingangen". Existing installations keep their documents.

### Storefront: full page cache, tracking, SEO, accessibility

Projects with session-dependent routes of their own add them to the full page cache exclusions; projects with Google
trackers load the Google scripts themselves (#3330):

- Pimcore's full page cache: the new `FullPageCacheExclusionListener` (FrontendBundle) keeps pages that depend on the
  visitor out of the cache (Pimcore's `FullPageCacheListener::disable()`): pages of the routes in
  `core_shop_frontend.full_page_cache.excluded_routes` (login, register, password reset, cart, checkout, account,
  wishlist, quotes, orders, payment, currency switch, Payum), requests with a cookie of `excluded_cookies`
  (`APP_CORESHOP_REMEMBER_ME`, `REMEMBERME`, `_currency_*`, `_store_id`) or with a session that holds data, and pages
  of a logged-in user. Before, a customer coming back through "remember me" or a visitor with another currency could
  be served a page cached for someone else (and with a session storage that does not fill `$_SESSION` every session
  page). Projects with their own session-dependent routes or another remember-me cookie name add them to the
  configuration.
- Pages with forms of the visitor (product page, listings with product tiles: add-to-cart and wishlist forms) keep
  their CSRF tokens in the session and are not cached, as before. Two tokens no longer go into every visitor's
  session: `Currency/_widget.html.twig` renders the switch forms (and the token `coreshop_switch_currency`) only when
  the store has more than one currency (otherwise just the current currency, no dropdown), and
  `CartController::widgetAction()` builds the form of the named carts (`form`, never rendered by the mini cart
  template) only for logged-in users. Templates that override the mini cart and render `form` for visitors must check
  whether it is defined.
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

### Testing kit and test services

The storefront browser tests and the shared testing kit of `coreshop/test-bundle`; implementations of the kit's
interfaces outside the kit must add the new methods (#3330):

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
