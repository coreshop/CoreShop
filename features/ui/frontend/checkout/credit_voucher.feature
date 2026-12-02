# Requires 2027.1 (BC break, see branch 2027.x): credit vouchers are booked as payments, not as discounts
@ui @checkout @wip
Feature: A credit voucher pays the order like a payment
  In order to spend a gift card
  As a customer
  I want its credit to pay my order (items, shipping, payment fee) up to its value and pay the rest with a payment method

  # A credit voucher is a multi-purpose voucher (EU VAT): a means of payment, not a discount. The prices and taxes of
  # the order stay as they are; below the total the page shows what the voucher pays and the amount left to pay.
  # Placing the order books the voucher as a completed payment without payment provider.
  #
  # Store with net prices: T-Shirt 100.00 + 20% tax = 120.00, the carrier Post 10.00 + 20% tax = 12.00, Bankwire
  # with an untaxed fee of 5.00 (an order with Bankwire: 137.00, tax 22.00), Card (factory behat_status) without fee.
  # The voucher code CREDIT of the rule "Gift Card" (action voucherCredit) holds the credit of the example.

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
    And the payment provider "Bankwire" is offered with a rule that has these conditions and actions:
      | kind   | type  | configuration                              |
      | action | price | {"price": 5, "currency": "{currency:EUR}"} |
    And the site has a payment provider "Card" using factory "behat_status"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And adding a cart price rule named "Gift Card"
    And the cart rule is active
    And the cart rule is a voucher rule with code "CREDIT"
    And the cart rule has these conditions and actions:
      | kind   | type          | configuration |
      | action | voucherCredit |               |

  Scenario: A credit pays a part of the order, the payment provider the rest; prices and taxes stay
    Given the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals:
      | subtotal               | €120.00  |
      | subtotal-excl          | €100.00  |
      | shipping               | €12.00   |
      | shipping-excl          | €10.00   |
      | tax AT                 | €22.00   |
      | payment-fee            | €5.00    |
      | total-tax              | €22.00   |
      | total                  | €137.00  |
      | voucher-payment CREDIT | -€30.00  |
      | amount-to-pay          | €107.00  |
    And the page should show the order price rules:
      | rule      | discount |
      | Gift Card |          |
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the page should show the order totals "subtotal €120.00; shipping €12.00; tax AT €22.00; payment-fee €5.00; total €137.00; voucher-payment CREDIT -€30.00; amount-to-pay €107.00"
    And the stored order of "john@example.com" should have these values:
      | subtotal           | 12000            |
      | shipping           | 1200             |
      | totalTax           | 2200             |
      | paymentProviderFee | 500              |
      | total              | 13700            |
      | paymentTotal       | 13700            |
      | discount           | 0                |
      | orderState         | confirmed        |
      | paymentState       | awaiting_payment |
    And the stored order of "john@example.com" should have the taxes:
      | rate | amount |
      | 20   | 2200   |
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 3000   | completed |
      | Bankwire |         | 10700  | new       |
    And the stored order of "john@example.com" should have the adjustments:
      | type           | label       | amount |
      | shipping       |             | 1200   |
      | payment        | Payment fee | 500    |
      | voucher_credit | CREDIT      | -3000  |
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 3000 |
      | uses       | 1    |

  Scenario: A credit larger than the order pays everything: no payment step, the order is paid, the rest stays
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    When I open the checkout step "address"
    And I submit the address step
    And I submit the shipping step
    Then I should be on the checkout step "summary"
    And the checkout progress should show:
      | step     | state   |
      | cart     | done    |
      | customer | done    |
      | address  | done    |
      | shipping | done    |
      | summary  | current |
    And the page should show the order totals "subtotal €120.00; shipping €12.00; tax AT €22.00; total €132.00; voucher-payment CREDIT -€132.00; amount-to-pay €0.00"
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the page should show the order totals "subtotal €120.00; shipping €12.00; total €132.00; voucher-payment CREDIT -€132.00; amount-to-pay €0.00"
    And the stored order of "john@example.com" should have these values:
      | total           | 13200     |
      | totalTax        | 2200      |
      | paymentTotal    | 13200     |
      | orderState      | confirmed |
      | paymentState    | paid      |
      | paymentProvider |           |
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 13200  | completed |
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 13200 |
      | uses       | 1     |
    And the checkout should have dispatched the events "do.pre, payment.pre, do.post"

  # The payment provider chosen before the voucher was applied stays; the credit pays its fee too.
  Scenario: A credit pays the shipping and the payment fee as well: nothing is left to pay
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I see the summary of my cart
    And I apply the voucher code "CREDIT"
    And I open the checkout step "summary"
    Then I should be on the checkout step "summary"
    And the page should show the order totals "subtotal €120.00; shipping €12.00; tax AT €22.00; payment-fee €5.00; total €137.00; voucher-payment CREDIT -€137.00; amount-to-pay €0.00"
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have these values:
      | total                      | 13700     |
      | paymentProviderFee         | 500       |
      | paymentProvider.identifier | Bankwire  |
      | orderState                 | confirmed |
      | paymentState               | paid      |
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 13700  | completed |
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 13700 |

  # Without a payment provider the credit pays the cart (132.00) completely and the checkout skips the payment step;
  # the fee of the payment provider chosen before is paid as far as the credit reaches.
  Scenario: The credit pays the payment fee as far as it reaches
    Given the voucher code "CREDIT" is a credit voucher with credit "13400" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I see the summary of my cart
    And I apply the voucher code "CREDIT"
    And I open the checkout step "summary"
    Then the page should show the order totals "subtotal €120.00; shipping €12.00; payment-fee €5.00; total €137.00; voucher-payment CREDIT -€134.00; amount-to-pay €3.00"
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 13400  | completed |
      | Bankwire |         | 300    | new       |
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 13400 |

  Scenario: Two orders spend the same code until its credit is used up
    Given the voucher code "CREDIT" is a credit voucher with credit "20000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    And I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 13200 |
      | uses       | 1     |
    When I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals "shipping €12.00; payment-fee €5.00; total €137.00; voucher-payment CREDIT -€68.00; amount-to-pay €69.00"
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "2"
    And the latest stored order should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 6800   | completed |
      | Bankwire |         | 6900   | new       |
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 20000 |
      | uses       | 2     |
    When I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    Then I should see the error message "This voucher is invalid"

  Scenario: Cancelling the order on the revise page gives the credit back
    Given the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    And I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "failed"
    And I submit the payment step
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the revise page of the order "1"
    And the page should show the order totals "shipping €12.00; total €132.00; voucher-payment CREDIT -€30.00; amount-to-pay €102.00"
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 3000 |
    When I submit the storefront form "coreshop" with the button "cancel"
    Then I should be on the cart summary page
    And the stored order of "john@example.com" should have these values:
      | orderState   | cancelled |
      | paymentState | cancelled |
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state    |
      |          | CREDIT  | 3000   | refunded |
      | Card     |         | 10200  | failed   |
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 0 |
      | uses       | 0 |

  Scenario: After a failed payment the rest is paid on the revise page
    Given the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    And I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "failed"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    And I should see the revise page of the order "1"
    When I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "captured"
    And I submit the storefront form "coreshop" with the button "submitPayment"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have these values:
      | orderState   | confirmed |
      | paymentState | paid      |
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 3000   | completed |
      | Card     |         | 10200  | failed    |
      | Card     |         | 10200  | completed |

  Scenario: A credit in another currency pays its value in the currency of the store
    Given the site has a currency "Dollar" with iso "USD"
    And the currency "EUR" has a exchange-rate to currency "USD" of "2"
    And the voucher code "CREDIT" is a credit voucher with credit "10000" in currency "USD"
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals "shipping €12.00; payment-fee €5.00; total €137.00; voucher-payment CREDIT -€50.00; amount-to-pay €87.00"
    When I accept the checkout terms of service
    And I submit the order
    Then the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 5000   | completed |
      | Bankwire |         | 8700   | new       |
    And the stored voucher code "CREDIT" should have:
      | creditUsed | 10000 |
