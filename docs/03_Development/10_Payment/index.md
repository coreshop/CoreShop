# Payment

CoreShop features a highly flexible payment management system, supporting a wide range of gateways (payment providers).
It utilizes [Payum](https://github.com/payum/payum), a payment abstraction library, to handle various aspects of payment
processing, including capturing, refunding, and recurring payments.

## Available Payment Gateways for CoreShop

CoreShop supports several payment gateways, each with its own set of features and capabilities:

| Name            | State  | Link                                                         | Support                                                                                                      | Offsite | Supports Server-Notification | Supports Refund |
|-----------------|--------|--------------------------------------------------------------|--------------------------------------------------------------------------------------------------------------|---------|------------------------------|-----------------|
| **Heidelpay**   | stable | [Github](https://github.com/coreshop/PayumHeidelpayBundle)   | PayPal, Klarna Sofort, Credit Card                                                                           | No      | Yes                          | No              |
| **SaferPay**    | stable | [Github](https://github.com/coreshop/PayumSaferpayBundle)    | [Supported Payment Methods](https://saferpay.github.io/sndbx/index.html#paymentmethods)                      | Yes     | Yes                          | Partially       |
| **PostFinance** | stable | [Github](https://github.com/coreshop/PayumPostFinanceBundle) | PostFinance Card, PostFinance E-Finance, Visa, MasterCard, Diners Club, American Express, JCB, PayPal, TWINT | Yes     | Yes                          | No              |
| **PowerPay**    | dev    | [Github](https://github.com/coreshop/PayumPowerpayBundle)    | invoice, automatic credit check                                                                              | No      | No (not required)            | No              |
| **CuraBill**    | dev    | [Github](https://github.com/coreshop/PayumCurabillBundle)    | invoice, instalments via iframe                                                                              | No      | No (not required)            | No              |

## Payment Model

Each payment in CoreShop, whether successful or failed, is represented by a payment model. This model contains essential
information and a reference to the relevant order.

## Creating a Payment Programmatically

To create a new payment method programmatically, use a factory and assign a unique code:

```php
$payment = $this->container->get('coreshop.factory.payment')->createNew();

$payment->setOrder($order);
$payment->setCurrencyCode('EUR');

$this->container->get('coreshop.repository.payment')->add($payment);
```

## What a payment pays

`OrderInterface::getPaymentTotal()` is the whole total of the order (payment fee included) in minor units of 100, the
unit of `PaymentInterface::getTotalAmount()`. The order payment state compares the payments with it
(`OrderPaymentStateResolver`: completed payments >= payment total → `paid`). A new payment of the payment provider
(`OrderPaymentProvider::provideOrderPayment()`) is created for the payment total minus the completed payments of the
order. If nothing is left to pay, the payment routes start no payment; with
`core_shop_order.allow_payment_of_settled_orders: true` they start another one for the payment total minus what credit
vouchers paid.

## Payments by credit voucher

A credit voucher (cart price rule action `voucherCredit`) is a means of payment: placing the order books what it pays
as a completed payment without payment provider (details `voucher_code`, `voucher_credit_amount`,
`voucher_credit_currency`); the payment provider collects the rest. Refunding that payment (cancelling the order, or by
hand in Studio) gives the credit back to the code. `VoucherCreditPaymentManagerInterface::isVoucherCreditPayment()`
tells such a payment apart. Details: [Credit Vouchers](../06_Order/07_Cart_Price_Rules_and_Vouchers.md#credit-vouchers).

## Base of percentage fees and amount conditions

The payment provider rule actions `additionPercent` and `discountPercent` and the condition `amount` refer to an
amount chosen by the setting `base` of their configuration (Studio: "Based on"):

| `base` | Amount | Example: order 132.00, a credit voucher pays 30.00, fee 10% |
|--------|--------|--------------------------------------------------------------|
| `amount_to_pay` (default) | what is paid with the payment provider: the total without the payment fee minus what credit vouchers pay, never below 0 | fee 10.20, the provider collects 112.20; an order paid completely by vouchers has no fee |
| `order_total` | the full total without the payment fee, whatever pays it | fee 13.20 (the voucher pays a part of it), the provider collects 115.20 |

A configuration without `base` (stored before 2026.3.2) counts as `amount_to_pay`: until 2027.1 a credit voucher was a
discount, which reduced the total and so the fee base, so such rules keep calculating as before. Studio shows
`amount_to_pay` for new entries and stores it on save (`empty_data`). Fixed amounts (`price`, `additionAmount`,
`discountAmount`) have no base; to charge a fixed fee only when something is left to pay, add an `amount` condition
with a minimum based on `amount_to_pay`.

`PayableAmountResolverInterface::getAmount($payable, $base)` (`CoreShop\Component\Payment\Resolver`) resolves the
amount; `getBase($configuration)` reads the setting. CoreShop's implementation for carts and orders
(`OrderPayableAmountResolver`, CoreBundle decorates the Payment component's default) takes the credit of the cart's
credit voucher codes (`VoucherCreditPaymentManagerInterface::getVoucherCredit()`; for a placed order its
`voucher_credit` adjustments) and works in the money of the store, like the rule amounts and the fee. The payment fee
itself is never part of the base, so the fee calculated by `CartPaymentProcessor` and the providers offered by the
payment step see the same amount. Custom actions/conditions can use the resolver the same way.

## Concurrent payment requests

A payment provider often notifies the shop (Payum `notify`) while the customer returns from it (`capture`, then
`coreshop_payment_after`). CoreShop runs these requests in a database transaction (`TransactionListener`) and reads the
payment with a row lock (`LockingStorage`, the class of Payum's Doctrine storage, `SELECT ... FOR UPDATE`): the second
request waits until the first one has committed and sees the payment state it left, so a transition such as
"complete" is applied once.

## Where the customer lands

After the payment (`coreshop_payment_after`) the customer comes to the thank-you page when the payment is completed,
authorized or processing (pending), and to the revise page of the order otherwise (failed, cancelled), where the
payment can be started again with the same or another payment provider or the order can be cancelled (its items go
back into the cart).

## How long the pay and thank-you pages are served

The thank-you page (`coreshop_checkout_thank_you`), the revise page (`coreshop_order_revise`) and the payment routes
(`coreshop_payment_token`, `coreshop_order_revise_pay`, the deprecated `coreshop_payment`) need nothing but the token
of the order. Two options of the OrderBundle limit them:

```yaml
core_shop_order:
    # Seconds after the order date during which these pages answer. 0 (default): no limit.
    order_token_lifetime: 86400

    # Whether the payment routes start another payment for an order that is paid, authorized, refunded or
    # cancelled. Default: false.
    allow_payment_of_settled_orders: false
```

| Option | Default | Effect |
|--------|---------|--------|
| `order_token_lifetime` | `0` (no limit) | Past the lifetime the pages answer as for an unknown token: the thank-you page redirects to the shop's index, the revise page and the payment routes answer 404. The age is counted from the order date (`orderDate`; the creation date for a sale without one). |
| `allow_payment_of_settled_orders` | `false` | With `false` the payment routes answer 404 for an order nothing is left to pay for: payment state `paid`, `authorized`, `partially_refunded`, `refunded` or `cancelled`, or order state `cancelled`. Orders that still await (part of) their payment are paid as before. `true` restores the behaviour before CoreShop 2026.3.x, where every call of a payment route created a payment. |

The return from the payment provider is not limited: `coreshop_payment_after` and Payum's `notify` and `capture` routes
are identified by the Payum token of the payment, so a payment the customer started in time is processed however long
they stayed at the provider. The browser that returns keeps access to the pages of that order for another lifetime
(kept in the session), so the customer sees the thank-you page, or the revise page to pay again, even when the order
token has expired in the meantime. Any other visitor with the link gets the answer of an unknown token.

Both decisions are made by one service, `CoreShop\Component\Order\OrderTokenAccessInterface` (OrderBundle), which
the controllers of the FrontendBundle and the PayumBundle ask:

| Method | Used by |
|--------|---------|
| `isAccessible($order)` | `CheckoutController::thankYouAction()`, `OrderController::reviseAction()` |
| `isPayable($order)` | `PaymentController::prepareCaptureAction()` (all payment routes) |
| `grant($order)` | `PaymentController::afterCaptureAction()`: the returning visitor keeps the pages of the order (`OrderTokenAccessGrantStorageInterface`, in the session) |

Decorate the service for other rules (a lifetime per store, pages that stay open for logged-in customers, …), and call
`isAccessible()` in controllers of your own that show an order by its token.

## Additional Resources

For more information on payment integration and management in CoreShop:

- **[Payment Provider](./01_Payment_Provider.md)**
- **[Encrypt Payment Gateway Configuration](./02_Encrypt_Config.md)**
- **[Payum Providers](./03_Payum_Providers.md)**
