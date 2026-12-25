@domain @order
Feature: The used credit of a credit voucher code adds up over orders
  In order to let a customer spend the credit of a voucher code over several orders
  As a shop owner
  I want every order to add what the credit pays to the used credit of the code and a cancelled order to give it back

  # T-Shirt: 100.00 net, 20% tax, 120.00 gross. The voucher code CREDIT has a credit of 200.00.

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
    And adding a cart price rule named "Gift Card"
    And the cart rule is active
    And the cart rule is a voucher rule with code "CREDIT"
    And the cart rule has a action voucher credit
    And the voucher code "CREDIT" is a credit voucher with credit "20000" in currency "EUR"
    And I add the product "T-Shirt" to my cart
    And the cart belongs to customer "some-customer@something.com"
    And the cart ships to customer "some-customer@something.com" address with postcode "4600"
    And the cart invoices to customer "some-customer@something.com" address with postcode "4600"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart

  Scenario: Every order adds what the credit pays to the used credit until the credit is spent
    Then the order total should be "12000" including tax
    And the order amount to pay should be "0"
    And the voucher code "CREDIT" should have used the credit "12000"
    When I start a new cart
    And I add the product "T-Shirt" to my cart
    And the cart belongs to customer "some-customer@something.com"
    And the cart ships to customer "some-customer@something.com" address with postcode "4600"
    And the cart invoices to customer "some-customer@something.com" address with postcode "4600"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    Then the order total should be "12000" including tax
    And the order amount to pay should be "4000"
    And the voucher code "CREDIT" should have used the credit "20000"
    When I start a new cart
    And I add the product "T-Shirt" to my cart
    And the cart belongs to customer "some-customer@something.com"
    And the cart ships to customer "some-customer@something.com" address with postcode "4600"
    And the cart invoices to customer "some-customer@something.com" address with postcode "4600"
    Then the voucher code "CREDIT" should not apply to my cart
    When I create an order from my cart
    Then the order total should be "12000" including tax
    And the order amount to pay should be "12000"
    And the voucher code "CREDIT" should have used the credit "20000"

  Scenario: Cancelling an order gives its credit back to the code
    Given I start a new cart
    And I add the product "T-Shirt" to my cart
    And the cart belongs to customer "some-customer@something.com"
    And the cart ships to customer "some-customer@something.com" address with postcode "4600"
    And the cart invoices to customer "some-customer@something.com" address with postcode "4600"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    When I apply transition "cancel" to my order
    Then the order state should be "cancelled"
    And the voucher code "CREDIT" should have used the credit "12000"
    When I start a new cart
    And I add the product "T-Shirt" to my cart
    And the cart belongs to customer "some-customer@something.com"
    And the cart ships to customer "some-customer@something.com" address with postcode "4600"
    And the cart invoices to customer "some-customer@something.com" address with postcode "4600"
    And I apply the voucher code "CREDIT" to my cart
    And I create an order from my cart
    Then the order total should be "12000" including tax
    And the order amount to pay should be "4000"
    And the voucher code "CREDIT" should have used the credit "20000"
