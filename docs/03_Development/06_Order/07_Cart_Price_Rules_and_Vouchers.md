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

## Price Rule Items

Every cart price rule applied to a cart is stored as a price rule item (fieldcollection `CoreShopPriceRuleItem`,
`PriceRuleItemInterface`) on the cart and, for rules with item actions, on its items. Proposals use
`CoreShopProposalCartPriceRuleItem` with the same fields.

| Field | Getter | Description |
|-------|--------|-------------|
| `cartPriceRule` | `getCartPriceRule()` | The applied rule |
| `voucherCode` | `getVoucherCode()` | The voucher code the rule was applied with, if any |
| `discountNet`, `discountGross` | `getDiscount(bool $withTax)` | The discount in the base currency of the cart (the currency of its store) |
| `convertedDiscountNet`, `convertedDiscountGross` | `getConvertedDiscount(bool $withTax)` | The discount in the currency of the cart |

`CartCurrencyConversionProcessor` fills the converted discount with the same conversion as the other converted values
and the converted adjustments of the cart. The migration `Version20261205120000` adds the two fields to existing
installations; price rule items of orders placed before keep `0` there.

## Credit Vouchers

A voucher code with a credit (`creditAvailable`, `creditUsed`, `creditCurrency`) of a rule with the action
`voucherCredit` works like a gift card:

- `creditAvailable` and `creditUsed` are amounts in the `creditCurrency` of the code.
- The action `voucherCredit` (`VoucherCreditActionProcessor`) discounts the cart by its remaining credit, converted
  from the currency of the credit into the base currency of the cart (the currency of its store, in which all
  non-converted values of the cart are calculated), at most the total of the cart. The discount is a
  discount incl. tax (`cart_price_rule` adjustments), like the other discounts of cart price rules.
- A code whose credit is spent does not apply ("This voucher is invalid").
- Placing the order adds the discount, converted from the base currency of the order into the credit currency, to
  `creditUsed` of the code (`VoucherModifier`); cancelling the order gives it back. Both use the current exchange rate
  of the `CurrencyConverterInterface`, the order does not store the rate it was placed with.
- A percentage payment fee and the amount condition of payment provider rules refer by default to the total after the
  credit vouchers, or to the order total before them: setting `base`, see
  [Payment](../10_Payment/index.md#base-of-percentage-fees-and-amount-conditions).

CoreShop 2027.1 books the credit as a payment of the order instead (a multi-purpose voucher in the sense of EU VAT:
a means of payment, not a price reduction), see the branch `2027.x`.
