@domain @order
Feature: The credit of a voucher code is booked in its credit currency
  In order to spend a credit voucher in any currency the shop sells in
  As a shop owner
  I want the used credit of a code to be booked in the currency of the code, from the amounts stored with the order

  # The store sells in EUR (the base currency of the order), the cart is in CHF (the currency of the order).
  # T-Shirt: 100.00 net, 20% tax, 120.00 EUR gross = 240.00 CHF. 1 EUR = 2 CHF = 1.50 USD.
  # The discount of a credit voucher is its remaining credit converted into EUR, at most the cart total.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a currency "Swiss Franc" with iso "CHF"
    And the site has a currency "US Dollar" with iso "USD"
    And the site has a country "Switzerland" with currency "CHF"
    And the country "Switzerland" is valid for store "Austria"
    And the currency "EUR" has a exchange-rate to currency "CHF" of "2"
    And the currency "EUR" has a exchange-rate to currency "USD" of "1.5"
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a product "T-Shirt" priced at 10000
    And the product has the tax rule group "AT"
    And the site has a customer "some-customer@something.com"
    And the customer "some-customer@something.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
    And the cart belongs to customer "some-customer@something.com"
    And my cart uses currency "CHF"
    And adding a cart price rule named "Gift Card"
    And the cart rule is active
    And the cart rule is a voucher rule with code "CREDIT"
    And the cart rule has a action voucher credit
    And I add the product "T-Shirt" to my cart
    And the cart ships to customer "some-customer@something.com" address with postcode "4600"
    And the cart invoices to customer "some-customer@something.com" address with postcode "4600"

  Scenario: A credit in the currency of the order books the converted discount
    Given the voucher code "CREDIT" is a credit voucher with credit "6000" in currency "CHF" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "9500" including tax
    And the latest stored order should have the price rules:
      | rule      | voucherCode | discount | discountNet | convertedDiscount | convertedDiscountNet |
      | Gift Card | CREDIT      | -2500    | -2083       | -5000             | -4166                |
    And the voucher code "CREDIT" should have used the credit "6000"
    And the voucher code "CREDIT" should have been used 1 time

  Scenario: Cancelling an order gives back the credit in the currency of the order
    Given the voucher code "CREDIT" is a credit voucher with credit "6000" in currency "CHF" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"
    And the voucher code "CREDIT" should have been used 0 times

  Scenario: A credit in the store currency books the discount
    Given the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "9000" including tax
    And the latest stored order should have the price rules:
      | rule      | voucherCode | discount | convertedDiscount |
      | Gift Card | CREDIT      | -3000    | -6000             |
    And the voucher code "CREDIT" should have used the credit "3000"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "0"

  Scenario: A credit in a third currency books the discount converted from the store currency
    Given the voucher code "CREDIT" is a credit voucher with credit "9000" in currency "USD"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "6000" including tax
    And the latest stored order should have the price rules:
      | rule      | voucherCode | discount | convertedDiscount |
      | Gift Card | CREDIT      | -6000    | -12000            |
    And the voucher code "CREDIT" should have used the credit "9000"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "0"

  Scenario Outline: The discount of a credit is at most the cart total, whatever the credit currency
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "<currency>"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "0" including tax
    And the latest stored order should have the price rules:
      | rule      | voucherCode | discount | convertedDiscount |
      | Gift Card | CREDIT      | -12000   | -24000            |
    And the voucher code "CREDIT" should have used the credit "<creditUsed>"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "0"

    Examples:
      | currency | creditUsed |
      | EUR      | 12000      |
      | CHF      | 24000      |
      | USD      | 18000      |

  Scenario Outline: Cancelling gives back exactly the booked credit, even after the exchange rate changed
    Given the voucher code "CREDIT" is a credit voucher with credit "6000" in currency "<currency>" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    And the voucher code "CREDIT" should have used the credit "6000"
    And the exchange-rate of currency "EUR" to currency "CHF" changes to "3"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"

    Examples:
      | currency |
      | EUR      |
      | CHF      |

  Scenario: An order placed before the converted discount was stored gives back the credit at the rate of the order
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "CHF" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    And the order total should be "0" including tax
    And the voucher code "CREDIT" should have used the credit "25000"
    And the price rule items of my order have no converted discount
    And the exchange-rate of currency "EUR" to currency "CHF" changes to "3"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"
