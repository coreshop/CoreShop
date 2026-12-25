## Unreleased

CoreShop 2027.1 contains the changes of #3330 that break backwards compatibility and were therefore held back from
2026.x (the other changes of #3330 are in 2026.3.2, see `CHANGELOG-2026.3.x.md`). Every section says what a project
has to do.

### Upgrade checklist

1. Run the Doctrine migrations (`bin/console doctrine:migrations:migrate`): `CoreShop\Bundle\IndexBundle\Migrations\Version20261129100000`
   changes the order key of every filter from `o_id` to `name` (see "Order keys of filters").
2. Replace the links of the storefront actions by POST forms with a CSRF token in overridden templates (cart,
   wishlist, address book, currency switch, checkout summary), render `form._token` in overridden checkout step and
   address templates, and pass `_token` from a custom last checkout step.
3. Add `enable_csrf: true` to the `logout` of the `coreshop_frontend` firewall (`config/packages/security.yaml`) and use
   `logout_path()` in overridden templates.
4. Include `@CoreShopFrontend/Common/Order/_voucher_payments.html.twig` in overridden cart and summary totals; check
   accounting exports and integrations that read the discount of credit vouchers or the payment total of orders.
5. Check notification rules with state conditions (they now compare the state at the time of the event).
6. OpenSearch indices: if you did not save and re-index them after 2026.3.2 (explicit mapping of `_relations`), do it
   now (save the index in Studio, then `bin/console coreshop:index`), otherwise relation filters on fields whose name is
   not lowercase find nothing.
7. Code that calls `CustomerRegistrationFormSubscriber::preSubmit()` (deprecated since 2026.3.2) must stop doing so.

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

### Storefront: checkout needs CSRF tokens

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

### Storefront: customer account

The address book and the logout are protected against requests of other sites; projects that override the templates
or configure the firewall themselves must follow (#3330):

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

### Storefront: the currency switch is a POST form

Projects that override the currency widget must follow (#3330):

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
- `Currency/_widget.html.twig` renders the switch forms (and the token) only when the store has more than one currency,
  so the token does not go into every visitor's session (full page cache).

### Credit vouchers are a payment, not a discount

A credit voucher (cart price rule action `voucherCredit`, voucher codes with `isCreditCode`) is a multi-purpose voucher in
the sense of EU VAT: a means of payment. Until 2026.x its credit was a discount on the items (incl. tax), which reduced
the taxable amount and the VAT of the order, and it paid neither the shipping nor the payment fee. Since 2027.1 (#3330):

- **Prices, totals and taxes stay as without the voucher.** `VoucherCreditActionProcessor` discounts nothing (its
  constructor is unchanged, `getDiscount()` is deprecated); it keeps the rule on the cart while the code has credit.
  The price rule item of a credit voucher has the discount 0.
- New cart processor `CoreShop\Component\Core\Order\Processor\CartVoucherCreditProcessor` (priority 290, after
  `CartPaymentProcessor`): the credit pays the open gross total (items, shipping, payment fee) up to the remaining
  credit, as a **neutral adjustment** of the new type `AdjustmentInterface::VOUCHER_CREDIT` (`voucher_credit`, label =
  voucher code, negative amount). The credit is converted from its currency into the currency of the store (before
  2026.3.2: into the currency of the cart, which is not the currency of the cart amounts).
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
  as a discount before 2027.1, custom actions), in the currency of the credit as since 2026.3.2.
- The storefront shows "Paid with voucher CODE" and "Amount to pay" below the total (new template
  `Common/Order/_voucher_payments.html.twig`, included by `Cart/Summary/_summary.html.twig` and
  `Checkout/steps/summary/_summary.html.twig`; new translations `coreshop.ui.paid_with_voucher`,
  `coreshop.ui.amount_to_pay`), the Studio sale detail summary rows `voucher_credit`/`amount_to_pay` and the voucher
  payment in the payments tab (Studio keys `coreshop_paid_with_voucher`, `coreshop_amount_to_pay`), the invoice PDF
  the voucher payments below the total. **Projects that override the summary templates should include the new
  template.** The revise page no longer counts a completed voucher payment as "order already paid".

**Existing orders are not migrated.** Orders placed before 2027.1 keep the credit as a discount (lower total and
VAT, no voucher payment); cancelling them still gives the credit back through `VoucherModifier`. Carts that hold a
credit voucher are recalculated with the new behaviour on their next change. Check accounting exports and integrations
that read the discount of credit vouchers: the credit is a payment now (`coreshop_payment` without provider).

### Payment total includes the payment fee

`CartPaymentProcessor` set the payment total (`getPaymentTotal()`) before it added the payment fee: the payment total
of a cart lacked the fee (an order got it only when it was recalculated after it had become immutable). It is the whole
total now, so the payments of an order (credit vouchers and the payment provider) add up to it (#3330).
`CartPriceRuleProcessor::process()` returns `false` when no action of the rule applies (the voucher form said
"successfully applied" for a voucher that did not apply, e.g. a spent credit voucher).

### Base of percentage payment fees: credit vouchers are subtracted as payments

The setting `base` of the payment provider rule actions `additionPercent`/`discountPercent` and the condition `amount`
(2026.3.2) keeps its meaning, but credit vouchers are payments now (#3330):

- `amount_to_pay` (default): the total without the payment fee minus what credit vouchers pay (an order paid
  completely by vouchers has no percentage fee); `order_total`: the full total without the payment fee.
- `OrderPayableAmountResolver` takes `VoucherCreditPaymentManagerInterface` as second constructor argument (it added the
  discounts of credit vouchers to `order_total` before).
- `VoucherCreditPaymentManagerInterface` has the methods `getCreditVoucherCodes(OrderInterface $cart)` and
  `getVoucherCredit(OrderInterface $order)`; `CartVoucherCreditProcessor` takes the manager and the adjustment factory.

### Notification rules: state conditions compare the state at the time of the event

The rules run later in the messenger handler; the conditions order state, payment state, shipping state, invoice
state, sale state, quote state and the state of a payment, invoice or shipment (`SimpleStateChecker`) compared the
state the subject had when the handler ran: all notifications of a checkout saw the order "confirmed" (a rule "order
state is confirmed" sent a mail for every one of them, "order payment state is paid" for every notification of the
order, also those before the payment). The listeners now pass the states of the subject as the parameter `states`
(`AbstractNotificationRuleListener::states()`) and `SimpleStateChecker` compares those; notifications without the
parameter (custom listeners, queued messages of older versions) are checked against the current state as before.
**Check the notification rules with state conditions**: rules that matched every notification of an order before now
match only the notifications of the state they name (#3330).

### Order keys of filters with underscores

The category page splits the `sort` parameter (`<name>_<direction>`) at the last underscore, so order keys with
underscores work (`o_id_desc` sorts by `o_id`), and the sort select offers the order key of the filter. Filters had the
order key `o_id` by default, which the storefront never applied (it split `o_id_asc` at every underscore and fell back
to the name): new filters default to `name`, and the migration `CoreShop\Bundle\IndexBundle\Migrations\Version20261129100000`
changes the order key of existing filters from `o_id` to `name`, so their order stays as it was. **Run the
migrations**; to sort a category by id on purpose, set the order key `o_id` again afterwards. The migration cannot be
reverted (filters that had `name` before cannot be told apart) (#3330).

### Guest checkout: the email of a registered customer is refused

`coreshop.form.type.customer_guest.validation_groups` is `[coreshop, coreshop_customer_guest]`: the guest form refuses
the email of a registered customer (`RegisteredUser`, message `coreshop.form.guest.email_is_customer`); customers log in
instead. Projects that want to allow it set the parameter back to `[coreshop]` (#3330).

### Mini cart: the named carts form is built for logged-in customers only

`CartController::widgetAction()` builds the form of the named carts (`form`, never rendered by the mini cart template)
only for logged-in users (2026.3.2 built it without CSRF protection for visitors, so its token does not go into every
visitor's session). Templates that
override the mini cart and render `form` for visitors must check whether it is defined (#3330).

### Removed: `CustomerRegistrationFormSubscriber::preSubmit()`

The method was deprecated in 2026.3.2 (it did nothing since the subscriber maps a guest in `submit()`); it is removed.
