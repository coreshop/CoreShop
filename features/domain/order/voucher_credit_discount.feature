@domain @order
Feature: The discount of a credit code is booked in its credit currency
  In order to keep the credit right for orders that took it as a discount
  As a shop owner
  I want a discount given with a credit code to be booked in the currency of the code, from the amounts stored with the order

  # The core action "voucherCredit" is a payment since 2027.1. Orders placed before and custom actions discount the cart
  # with a credit code instead; a percent discount on a credit code stands for them here.
  # The store sells in EUR (the base currency of the order), the cart is in CHF (the currency of the order).
  # T-Shirt: 100.00 net, 20% tax, 120.00 EUR gross = 240.00 CHF. 1 EUR = 2 CHF = 1.50 USD.
  # The discount is 25%: 25.00 net, 30.00 EUR gross = 60.00 CHF = 45.00 USD.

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
    And adding a cart price rule named "Credit Discount"
    And the cart rule is active
    And the cart rule is a voucher rule with code "CREDIT"
    And the cart rule has a action discount-percent with 25% discount
    And I add the product "T-Shirt" to my cart
    And the cart ships to customer "some-customer@something.com" address with postcode "4600"
    And the cart invoices to customer "some-customer@something.com" address with postcode "4600"

  Scenario Outline: Placing the order books the discount, cancelling it gives it back
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "<currency>" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "9000" including tax
    And the latest stored order should have the price rules:
      | rule            | voucherCode | discount | discountNet | convertedDiscount | convertedDiscountNet |
      | Credit Discount | CREDIT      | -3000    | -2500       | -6000             | -5000                |
    And the order amount to pay should be "9000"
    And the voucher code "CREDIT" should have used the credit "<creditUsed>"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"

    Examples:
      | currency | creditUsed |
      | EUR      | 4000       |
      | CHF      | 7000       |
      | USD      | 5500       |

  Scenario Outline: Cancelling gives back exactly the booked discount, even after the exchange rate changed
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "<currency>" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    And the voucher code "CREDIT" should have used the credit "<creditUsed>"
    And the exchange-rate of currency "EUR" to currency "CHF" changes to "3"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"

    Examples:
      | currency | creditUsed |
      | EUR      | 4000       |
      | CHF      | 7000       |

  Scenario: An order placed before the converted discount was stored gives back the credit at the rate of the order
    Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "CHF" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    And the voucher code "CREDIT" should have used the credit "7000"
    And the price rule items of my order have no converted discount
    And the exchange-rate of currency "EUR" to currency "CHF" changes to "3"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"
