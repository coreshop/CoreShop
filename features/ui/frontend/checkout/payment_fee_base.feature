@ui @checkout
Feature: A percentage payment fee is charged on the amount paid with the payment provider or on the order total
  In order to charge payment fees only for what a payment provider is paid
  As a shop owner
  I want to choose per fee and per amount condition whether it refers to the amount paid with the payment provider
  (after credit vouchers, the default) or to the full order total

  # Setting "base" of the payment provider rule actions additionPercent/discountPercent and of the condition amount
  # (decision 18): "amount_to_pay" = total without the fee minus what credit vouchers pay, "order_total" = total
  # without the fee. Store with net prices: T-Shirt 100.00 + 20% tax = 120.00, the carrier Post 10.00 + 20% tax =
  # 12.00, so the order is 132.00 before the fee (tax 22.00). Bankwire: an untaxed fee of 10% (the base of the
  # example). The voucher code CREDIT of the rule "Gift Card" (action voucherCredit) holds the credit of the example.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the product has the tax rule group "AT"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the carrier "Post" has tax rule group "AT"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And adding a cart price rule named "Gift Card"
    And the cart rule is active
    And the cart rule is a voucher rule with code "CREDIT"
    And the cart rule has these conditions and actions:
      | kind   | type          | configuration |
      | action | voucherCredit |               |

  # Requires 2027.1 (BC break, see branch 2027.x): credit vouchers are booked as payments, not as discounts
  @wip
  Scenario Outline: A fee of 10% <case> when a credit voucher pays 30.00
    Given the payment provider "Bankwire" is offered with a rule that has these conditions and actions:
      | kind   | type            | configuration                      |
      | action | additionPercent | {"percent": 10, "base": "<base>"} |
    And the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals "subtotal €120.00; shipping €12.00; tax AT €22.00; payment-fee <fee>; total <total>; voucher-payment CREDIT -€30.00; amount-to-pay <to pay>"
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the page should show the order totals "subtotal €120.00; shipping €12.00; payment-fee <fee>; total <total>; voucher-payment CREDIT -€30.00; amount-to-pay <to pay>"
    And the stored order of "john@example.com" should have these values:
      | paymentProviderFee | <stored fee>     |
      | total              | <stored total>   |
      | totalTax           | 2200             |
      | paymentState       | awaiting_payment |
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount            | state     |
      |          | CREDIT  | 3000              | completed |
      | Bankwire |         | <stored provider> | new       |

    Examples:
      | case                                                | base          | fee    | total   | to pay  | stored fee | stored total | stored provider |
      | of the amount paid with the provider (102.00)       | amount_to_pay | €10.20 | €142.20 | €112.20 | 1020       | 14220        | 11220           |
      | of the order total (132.00)                         | order_total   | €13.20 | €145.20 | €115.20 | 1320       | 14520        | 11520           |

  # The provider was chosen before the voucher was applied; the credit pays everything.
  # Requires 2027.1 (BC break, see branch 2027.x): credit vouchers are booked as payments, not as discounts
  @wip
  Scenario Outline: An order paid completely by a credit voucher: <case>
    Given the payment provider "Bankwire" is offered with a rule that has these conditions and actions:
      | kind   | type            | configuration                      |
      | action | additionPercent | {"percent": 10, "base": "<base>"} |
    And the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I see the summary of my cart
    And I apply the voucher code "CREDIT"
    And I open the checkout step "summary"
    Then I should be on the checkout step "summary"
    And the page should show the order totals "<totals>"
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have these values:
      | paymentProviderFee | <stored fee>   |
      | total              | <stored total> |
      | orderState         | confirmed      |
      | paymentState       | paid           |
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount         | state     |
      |          | CREDIT  | <stored total> | completed |
    And the stored voucher code "CREDIT" should have:
      | creditUsed | <stored total> |

    Examples:
      | case                                                    | base          | totals                                                                                                  | stored fee | stored total |
      | no fee when it is based on the amount paid with the provider | amount_to_pay | subtotal €120.00; shipping €12.00; total €132.00; voucher-payment CREDIT -€132.00; amount-to-pay €0.00                     | 0          | 13200        |
      | the voucher pays the fee when it is based on the order total | order_total   | subtotal €120.00; shipping €12.00; payment-fee €13.20; total €145.20; voucher-payment CREDIT -€145.20; amount-to-pay €0.00 | 1320       | 14520        |

  Scenario: Without a credit voucher both bases charge the fee of the order total
    Given the payment provider "Bankwire" is offered with a rule that has these conditions and actions:
      | kind   | type            | configuration                             |
      | action | additionPercent | {"percent": 10, "base": "amount_to_pay"} |
    And I add product "T-Shirt" to the cart
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals "subtotal €120.00; shipping €12.00; payment-fee €13.20; total €145.20"

  # Card is offered from an amount of 100.00: what the provider is paid (132.00 - 50.00 = 82.00) or the order total.
  Scenario Outline: An amount condition <case>
    Given the site has a payment provider "Card" using factory "offline"
    And the payment provider "Card" is offered with a rule that has these conditions and actions:
      | kind      | type   | configuration                                         |
      | condition | amount | {"minAmount": 100, "maxAmount": 0, "base": "<base>"} |
    And the voucher code "CREDIT" is a credit voucher with credit "5000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    When I go through the checkout up to the step "payment"
    Then the payment step should offer the payment providers "<offered>"

    Examples:
      | case                                                    | base          | offered        |
      | of the amount paid with the provider hides the provider | amount_to_pay | Bankwire       |
      | of the order total offers it                            | order_total   | Bankwire, Card |
