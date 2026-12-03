@ui @checkout
Feature: Placing an order through every step of the checkout
  In order to buy what is in my cart
  As a customer
  I go through the steps of the checkout and get an order with exactly what the steps showed me

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a tax rate "AT10" with "10%" rate
    And the site has a tax rule group "AT10"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT10"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the product has the tax rule group "AT"
    And the site has a product "Book" priced at 5000
    And the product is active and published and available for store "Austria"
    And the product has the tax rule group "AT10"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the carrier "Post" has tax rule group "AT"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |
    And I am logged in as "john@example.com"

  Scenario: The summary, the thank-you page and the stored order show the same items, taxes per rate and totals
    Given I add product "T-Shirt" to the cart
    And I add product "Book" to the cart
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the invoice address "John Doe / Freiung / 4600 / Austria"
    And the page should show the shipping address "John Doe / Freiung / 4600 / Austria"
    And the page should show the order items:
      | name    | unitPrice | total   | removable |
      | T-Shirt | €120.00   | €120.00 | yes       |
      | Book    | €55.00    | €55.00  | yes       |
    And the page should show the order totals:
      | subtotal      | €175.00 |
      | subtotal-excl | €150.00 |
      | shipping      | €12.00  |
      | shipping-excl | €10.00  |
      | tax AT        | €22.00  |
      | tax AT10      | €5.00   |
      | total-tax     | €27.00  |
      | total         | €187.00 |
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the page should show the invoice address "John Doe / Freiung / 4600 / Austria"
    And the page should show the order items:
      | name    | unitPrice | total   | removable |
      | T-Shirt | €120.00   | €120.00 | no        |
      | Book    | €55.00    | €55.00  | no        |
    And the page should show the order totals "subtotal €175.00; shipping €12.00; tax AT €22.00; tax AT10 €5.00; total €187.00"
    And there should be 1 stored order of "john@example.com"
    And the stored order of "john@example.com" should have these values:
      | orderNumber                | 1                |
      | orderState                 | confirmed        |
      | paymentState               | awaiting_payment |
      | shippingState              | new              |
      | invoiceState               | new              |
      | carrier.identifier         | Post             |
      | paymentProvider.identifier | Bankwire         |
      | invoiceAddress.street      | Freiung          |
      | shippingAddress.street     | Freiung          |
      | currency.isoCode           | EUR              |
      | subtotal                   | 17500            |
      | shipping                   | 1200             |
      | totalTax                   | 2700             |
      | total                      | 18700            |
      | paymentTotal               | 18700            |
    And the stored order of "john@example.com" should have the items:
      | product | quantity | itemPrice | total | totalNet |
      | T-Shirt | 1        | 12000     | 12000 | 10000    |
      | Book    | 1        | 5500      | 5500  | 5000     |
    And the stored order of "john@example.com" should have the taxes:
      | name | rate | amount |
      | AT   | 20   | 2200   |
      | AT10 | 10   | 500    |
    And the stored order of "john@example.com" should have the adjustments:
      | type     | amount | amountNet |
      | shipping | 1200   | 1000      |
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state |
      | Bankwire | 18700  | new   |
    And the checkout should have dispatched the events "do.pre, payment.pre, do.post"
    And there should be 0 stored carts of "john@example.com"
