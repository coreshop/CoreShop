@domain @order
Feature: A credit voucher pays an order in any currency and is booked in its credit currency
  In order to spend a credit voucher in any currency the shop sells in
  As a shop owner
  I want the credit to pay its value in the currency of the store and to be taken from the code in the currency of the code

  # The store sells in EUR (the base currency of the order), the cart is in CHF (the currency of the order).
  # T-Shirt: 100.00 net, 20% tax, 120.00 EUR gross = 240.00 CHF. 1 EUR = 2 CHF = 1.50 USD.
  # A credit voucher pays its remaining credit converted into EUR, at most the order total. It is a payment: the order
  # keeps its total and the price rule item has no discount.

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

  Scenario Outline: The credit pays its value in the store currency and is taken in its own currency
    Given the voucher code "CREDIT" is a credit voucher with credit "<credit>" in currency "<currency>" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "12000" including tax
    And the latest stored order should have the price rules:
      | rule      | voucherCode | discount | discountNet | convertedDiscount | convertedDiscountNet |
      | Gift Card | CREDIT      | 0        | 0           | 0                 | 0                    |
    And the order should have the payments:
      | voucher | amount | state     |
      | CREDIT  | <paid> | completed |
    And the order amount to pay should be "<open>"
    And the voucher code "CREDIT" should have used the credit "<credit>"
    And the voucher code "CREDIT" should have been used 1 time
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"
    And the voucher code "CREDIT" should have been used 0 times

    Examples:
      | currency | credit | paid | open |
      | EUR      | 4000   | 3000 | 9000 |
      | CHF      | 6000   | 2500 | 9500 |
      | USD      | 10000  | 6000 | 6000 |

  Scenario Outline: The credit pays at most the order total, whatever the credit currency
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "<currency>"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "12000" including tax
    And the order should have the payments:
      | voucher | amount | state     |
      | CREDIT  | 12000  | completed |
    And the order amount to pay should be "0"
    And the order payment state should be "paid"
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
    And the exchange-rate of currency "EUR" to currency "<rate>" changes to "3"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"

    Examples:
      | currency | rate |
      | EUR      | CHF  |
      | CHF      | CHF  |
      | USD      | USD  |
