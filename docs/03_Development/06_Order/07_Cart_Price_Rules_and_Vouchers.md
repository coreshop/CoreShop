# Cart Price Rules and Vouchers

In CoreShop, Cart Price Rules provide a mechanism to apply discounts to a shopping cart. This is achieved by creating
Cart Price Rules and then adding Cart Price Rule Vouchers to the cart. For a detailed understanding of Cart Price Rules,
refer to [Cart Price Rules](./../../02_User_Documentation/03_Price_Rules/01_Cart_Price_Rules.md).

## Discount and Surcharge Application

Discounts or surcharges from Cart Price Rules are applied as [Adjustments](./05_Adjustment.md) to the order. To ensure
correct tax calculations, these discounts or surcharges are applied proportionally to the items in the cart.

### Example Scenario

Consider a cart with the following items:

| Product   | Quantity | Price   |
|-----------|----------|---------|
| Product A | 1        | €50.00  |
| Product B | 1        | €200.00 |

Product A accounts for 20% of the total price, while Product B accounts for 80%.

If a discount of €50 is applied, it will be distributed as follows:

| Product   | Quantity | Price   | Discount | Discounted Price |
|-----------|----------|---------|----------|------------------|
| Product A | 1        | €50.00  | €10.00   | €40.00           |
| Product B | 1        | €200.00 | €40.00   | €160.00          |

This example demonstrates how the discount is proportionally divided among the products based on their contribution to
the total cart value. This proportional allocation ensures that the discount is fairly distributed and that tax
calculations remain accurate.

## Credit Vouchers

A voucher code with a credit (`creditAvailable`, `creditUsed`, `creditCurrency`) of a rule with the action
`voucherCredit` works like a gift card. In the sense of EU VAT it is a **multi-purpose voucher: a means of payment, not
a price reduction**. The credit pays the order; it does not change its prices, totals or taxes.

### In the cart

- The action `voucherCredit` (`VoucherCreditActionProcessor`) discounts nothing. It keeps the rule on the cart while
  the code has credit left; a code whose credit is spent does not apply ("This voucher is invalid").
- The cart processor `CartVoucherCreditProcessor` (priority 290, after `CartPaymentProcessor` added the payment fee)
  lets every credit code of the cart pay the open gross total (items, shipping, payment fee) up to its remaining
  credit, one code after the other. What a code pays is a **neutral adjustment** of the type
  `AdjustmentInterface::VOUCHER_CREDIT` (`voucher_credit`) on the cart, labelled with the voucher code, with the
  negative amount (gross = net). Neutral adjustments change no total.
- The remaining credit is converted from the currency of the credit into the currency of the store (the base currency
  of the cart amounts).
- A percentage payment fee and the amount condition of payment provider rules refer by default to what is left for
  the payment provider (the total before the fee minus the credit of the cart's credit codes), or to the full order
  total: setting `base`, see [Payment](../10_Payment/index.md#base-of-percentage-fees-and-amount-conditions).
- The amount left to pay with the payment provider is `total + getNeutralAdjustmentsTotal('voucher_credit')`. The
  payment step is skipped when it is 0 (`PaymentCheckoutStep::isRequired()`).
- Cart, checkout summary, thank-you page, revise page and the customer's order detail show below the total one line
  "Paid with voucher CODE: -€30.00" per code (`coreshop.ui.paid_with_voucher`) and "Amount to pay"
  (`coreshop.ui.amount_to_pay`): template `@CoreShopFrontend/Common/Order/_voucher_payments.html.twig`.

### Placing the order: a payment of the order

When the order is created (`coreshop_order` transition `create`), `VoucherCreditPaymentManager::bookPayments()`
(workflow callback of CoreBundle, after `request_payment`) books every `voucher_credit` adjustment as a **payment** of
the order (`coreshop_payment`):

| Field | Value |
|-------|-------|
| `paymentProvider` | none |
| `state` | `completed` (the voucher is settled when the order is placed) |
| `totalAmount` | the amount, in minor units of 100 like `getPaymentTotal()` and the payments of payment providers |
| `number` / `description` | `<order number>_voucher_<code>` / `Voucher <code>` |
| `details` | `voucher_code`, `voucher_credit_amount` (what was taken from the credit, in its currency), `voucher_credit_currency` |

It adds that amount to `creditUsed` of the code, so a code pays several orders until its credit is spent. If the credit
changed since the cart was calculated, the payment takes what is left.

The order keeps its full total and taxes; `getPaymentTotal()` is the whole total (payment fee included). The payment of
the payment provider is created for what is left: `OrderPaymentProvider` subtracts the completed payments of the order.
The order payment state follows from all payments (`OrderPaymentStateResolver`):

- the vouchers pay everything: the order is `paid` (and `confirmed`) right away, the checkout takes the zero-total path
  (no payment provider payment, thank-you page);
- they pay a part: the order stays `awaiting_payment` until the payment provider's payment arrives
  (`partially_paid`/`paid` then). The revise page lets the customer pay the rest again after a failed payment (a
  completed voucher payment does not count as "already paid" there).

### Cancelling and refunding

Refunding a voucher payment (transition `refund` of `coreshop_payment`) gives its credit back to the code
(`VoucherCreditPaymentManager::returnCredit()`). Cancelling the order (Studio, revise page "Cancel") refunds its
completed voucher payments (`refundPayments()`, callback of the `cancel` transition), so the credit is back exactly
once. A refund in Studio does the same.

### Where it shows

| Where | What |
|-------|------|
| Storefront (cart, summary, thank-you, revise, order detail) | "Paid with voucher CODE" lines and "Amount to pay" below the total |
| Studio sale detail | summary rows `voucher_credit` (with `voucherCode`) and `amount_to_pay` below the total; the payment in the payments tab ("Paid with voucher CODE" as provider) |
| Invoice PDF (`OrderDocumentPrint/invoice_items.html.twig`) | the full total and taxes, then the voucher payments of the order; an invoice of the whole order shows the amount to pay |

The default order mails render no totals.

Orders placed before 2026.4 booked the credit as a discount on the items; they keep it (see "Credit vouchers are a
payment, not a discount" in `CHANGELOG-2026.4.x.md`).
