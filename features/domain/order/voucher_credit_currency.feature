@domain @order
Feature: The credit of a voucher code is booked in its credit currency
  In order to spend a credit voucher in any currency the shop sells in
  As a shop owner
  I want the used credit of a code to be booked in the currency of the code, from the amounts stored with the order

  # T-Shirt: 100.00 net, 20% tax, 120.00 EUR gross = 240.00 CHF. 1 EUR = 2 CHF.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a currency "Swiss Franc" with iso "CHF"
    And the site has a country "Switzerland" with currency "CHF"
    And the country "Switzerland" is valid for store "Austria"
    And the currency "EUR" has a exchange-rate to currency "CHF" of "2"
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
    And the voucher code "CREDIT" should have used the credit "6000"

  Scenario: Cancelling an order gives back the credit in the currency of the order
    Given the voucher code "CREDIT" is a credit voucher with credit "6000" in currency "CHF" and credit used "1000"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "1000"

  Scenario: A credit in the store currency books the discount
    Given the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I apply the voucher code "CREDIT" to my cart
    When I create an order from my cart
    Then the order total should be "9000" including tax
    And the voucher code "CREDIT" should have used the credit "3000"
    When I apply transition "cancel" to my order
    Then the voucher code "CREDIT" should have used the credit "0"
