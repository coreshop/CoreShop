@domain @payment_provider
Feature: The base of percentage payment fees and amount conditions
  In order to charge payment fees only for what the payment provider is paid
  As a shop owner
  I want to choose whether a percentage fee and an amount condition refer to the amount paid with the payment
  provider (after credit vouchers, the default) or to the full order total

  # A credit voucher is a means of payment (decision 15): it pays the order, the order total stays. The setting "base"
  # of the actions additionPercent/discountPercent and of the condition amount: "amount_to_pay" (default, also for
  # configurations stored before the setting existed) = total - what credit vouchers pay (never below 0);
  # "order_total" = the full total. The fee itself is never part of the base. Shoe: 100.00, no tax.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a currency "Euro" with iso "EUR"
    And I am in country "Austria"
    And the site has a product "Shoe" priced at 10000
    And I add the product "Shoe" to my cart
    And There is a payment provider "Bankwire" using factory "Bankwire"
    And adding a cart price rule named "Gift Card"
    And the cart rule is active
    And the cart rule is a voucher rule with code "GIFT"
    And the cart rule has a action voucher credit
    And adding a payment-provider-rule named "fee"
    And the payment-provider-rule is active
    And the payment-provider-rule belongs to payment provider "Bankwire"

  # Requires 2027.1 (BC break, see branch 2027.x): credit vouchers are booked as payments, not as discounts
  @wip
  Scenario Outline: A percentage fee of the amount to pay and of the order total
    Given the payment-provider-rule has a action <action> of 10% based on "<base>"
    And the voucher code "GIFT" is a credit voucher with credit "<credit>" in currency "EUR"
    And I apply the voucher code "GIFT" to my cart
    When my cart uses payment provider "Bankwire"
    Then payment for my cart with payment provider "Bankwire" should be priced at "<fee>"
    And the cart payment fee should be "<fee>"
    And the cart total should be "<total>" including tax
    And the voucher "GIFT" should pay "<paid>" of the cart
    And the cart amount to pay should be "<to pay>"

    Examples:
      | action              | base          | credit | fee   | total | paid  | to pay |
      | additional-percent  | amount_to_pay | 4000   | 600   | 10600 | 4000  | 6600   |
      | additional-percent  | order_total   | 4000   | 1000  | 11000 | 4000  | 7000   |
      | additional-percent  | amount_to_pay | 20000  | 0     | 10000 | 10000 | 0      |
      | additional-percent  | order_total   | 20000  | 1000  | 11000 | 11000 | 0      |
      | discount-percent    | amount_to_pay | 4000   | -600  | 9400  | 4000  | 5400   |
      | discount-percent    | order_total   | 4000   | -1000 | 9000  | 4000  | 5000   |

  Scenario Outline: Without credit vouchers both bases are the order total
    Given the payment-provider-rule has a action additional-percent of 10% based on "<base>"
    When my cart uses payment provider "Bankwire"
    Then payment for my cart with payment provider "Bankwire" should be priced at "1000"
    And the cart payment fee should be "1000"
    And the cart total should be "11000" including tax

    Examples:
      | base          |
      | amount_to_pay |
      | order_total   |

  Scenario: A rule stored before the setting existed refers to the amount to pay
    Given the payment-provider-rule has a action additional-percent of 10% stored without a base
    And the voucher code "GIFT" is a credit voucher with credit "4000" in currency "EUR"
    And I apply the voucher code "GIFT" to my cart
    When my cart uses payment provider "Bankwire"
    Then the cart payment fee should be "600"

  Scenario: The fee is not part of its own base: recalculating the cart keeps the fee
    Given the payment-provider-rule has a action additional-percent of 10% based on "order_total"
    When my cart uses payment provider "Bankwire"
    And I refresh my cart
    Then the cart payment fee should be "1000"
    And payment for my cart with payment provider "Bankwire" should be priced at "1000"

  Scenario Outline: An amount condition compares the amount to pay or the order total
    Given the payment-provider-rule has a condition amount from "50" to "80" based on "<base>"
    And the voucher code "GIFT" is a credit voucher with credit "4000" in currency "EUR"
    And I apply the voucher code "GIFT" to my cart
    Then the payment-provider-rule should be <result> for my cart with payment provider "Bankwire"

    Examples:
      | base          | result  |
      | amount_to_pay | valid   |
      | order_total   | invalid |

  Scenario: An amount condition of the amount to pay does not match an order paid completely by vouchers
    Given the payment-provider-rule has a condition amount from "1" to "0" based on "amount_to_pay"
    And the voucher code "GIFT" is a credit voucher with credit "20000" in currency "EUR"
    And I apply the voucher code "GIFT" to my cart
    Then the payment-provider-rule should be invalid for my cart with payment provider "Bankwire"
