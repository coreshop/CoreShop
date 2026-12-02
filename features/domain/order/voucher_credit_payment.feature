# Requires 2027.1 (BC break, see branch 2027.x): credit vouchers are booked as payments, not as discounts
@domain @order @wip
Feature: A credit voucher is booked as a payment of the order
  In order to account for gift cards as a means of payment (multi-purpose vouchers)
  As a shop owner
  I want the credit a voucher pays to be a completed payment of the order that cancelling the order refunds

  # T-Shirt: 100.00 net, 20% tax, 120.00 gross. Payment amounts are in minor units of 100.

  Background:
    Given the site operates on a store in "Austria"
    And the site operates on locale "en"
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a product "T-Shirt" priced at 10000
    And the product has the tax rule group "AT"
    And the site has a customer "some-customer@something.com"
    And the customer "some-customer@something.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
    And the cart belongs to customer "some-customer@something.com"
    And adding a cart price rule named "Gift Card"
    And the cart rule is active
    And the cart rule is a voucher rule with code "CREDIT"
    And the cart rule has a action voucher credit
    And I add the product "T-Shirt" to my cart
    And the cart ships to customer "some-customer@something.com" address with postcode "4600"
    And the cart invoices to customer "some-customer@something.com" address with postcode "4600"

  Scenario: A credit that pays a part of the order is a completed payment, the rest is open
    Given the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "12000" including tax
    And the order total tax should be "2000"
    And the order should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 3000   | completed |
    And the order amount to pay should be "9000"
    And the order payment state should be "awaiting_payment"
    And the order state should be "new"
    And the voucher code "CREDIT" should have used the credit "3000"

  Scenario: A credit that pays the whole order makes it paid and keeps its rest
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "EUR"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "12000" including tax
    And the order total tax should be "2000"
    And the order should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 12000  | completed |
    And the order amount to pay should be "0"
    And the order payment state should be "paid"
    And the order state should be "confirmed"
    And the voucher code "CREDIT" should have used the credit "12000"

  Scenario: Cancelling an order refunds its voucher payment and gives the credit back
    Given the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    When I apply transition "cancel" to my order
    Then the order should have the payments:
      | voucher | amount | state    |
      | CREDIT  | 3000   | refunded |
    And the order state should be "cancelled"
    And the order payment state should be "cancelled"
    And the voucher code "CREDIT" should have used the credit "0"

  Scenario: Cancelling an order the voucher paid completely refunds it
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "EUR"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    When I apply transition "cancel" to my order
    Then the order should have the payments:
      | voucher | amount | state    |
      | CREDIT  | 12000  | refunded |
    And the order state should be "cancelled"
    And the order payment state should be "refunded"
    And the voucher code "CREDIT" should have used the credit "0"

  Scenario: Refunding the voucher payment gives the credit back
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "EUR" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    When I apply payment transition "refund" to the voucher payment "CREDIT" of my order
    Then the order payment state should be "refunded"
    And the voucher code "CREDIT" should have used the credit "1000"

  Scenario: A credit in another currency takes its own currency from the code
    Given the site has a currency "Dollar" with iso "USD"
    And the currency "EUR" has a exchange-rate to currency "USD" of "2"
    And the voucher code "CREDIT" is a credit voucher with credit "10000" in currency "USD"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order should have the payments:
      | voucher | amount | state     |
      | CREDIT  | 5000   | completed |
    And the order amount to pay should be "7000"
    And the voucher code "CREDIT" should have used the credit "10000"
