@ui @account
Feature: The order history of the account
  In order to know what I ordered
  As a customer
  I want to see my orders, newest first, and each order with its items, totals, payments and addresses

  # The history lists the orders of the customer (sale state "order"; carts and quotes are not listed), the detail
  # page renders Common/order_detail like the thank-you page. Invoices, shipments and documents are not shown in the
  # storefront. An order keeps copies of its addresses: deleting the address from the address book changes no order.
  #
  # Store with net prices: T-Shirt 100.00 + 20% tax = 120.00, the carrier Post 10.00 + 20% tax = 12.00, Bankwire
  # without fee; the voucher code CREDIT (rule "Gift Card", voucherCredit) pays 30.00.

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
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |
    And I am logged in as "john@example.com"

  Scenario: The history lists the orders of the customer only, newest first
    Given there is an order of customer "john@example.com" with the product "T-Shirt"
    And the order was placed on "2026-03-01"
    And there is an order of customer "john@example.com" with the product "T-Shirt" x 2
    And the order was placed on "2026-04-15"
    And there is a quote of customer "john@example.com" with the product "T-Shirt"
    And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
    And the customer "jane@example.com" has an address with country "Austria", "1010", "Wien", "Ring", "1"
    And there is an order of customer "jane@example.com" with the product "T-Shirt"
    When I open the storefront route "coreshop_customer_orders"
    Then my order history should list:
      | number | date       |
      | 2      | 15.04.2026 |
      | 1      | 01.03.2026 |
    And there should be 2 stored orders of "john@example.com"

  # Requires 2027.1 (BC break, see branch 2027.x): credit vouchers are booked as payments, not as discounts
  @wip
  Scenario: The detail of an order placed in the shop: items, totals, voucher payment and addresses
    Given adding a cart price rule named "Gift Card"
    And the cart rule is active
    And the cart rule is a voucher rule with code "CREDIT"
    And the cart rule has these conditions and actions:
      | kind   | type          | configuration |
      | action | voucherCredit |               |
    And the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I add product "T-Shirt" to the cart
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "CREDIT"
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    When I open the storefront route "coreshop_customer_orders"
    Then my order history should list:
      | number | total   |
      | 1      | €252.00 |
    When I open the order "1" from my order history
    Then I should be on the storefront route "coreshop_customer_order_detail"
    And the storefront page should show "order-detail=1"
    And the page should show the order items:
      | name    | quantity | unitPrice | total   |
      | T-Shirt | 2        | €120.00   | €240.00 |
    And the page should show the order totals "subtotal €240.00; shipping €12.00; tax AT €42.00; total €252.00; voucher-payment CREDIT -€30.00; amount-to-pay €222.00"
    And the page should show the order price rules:
      | rule      |
      | Gift Card |
    And the page should show the invoice address "John Doe / Freiung / 4600 / Austria"
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 3000   | completed |
      | Bankwire |         | 22200  | new       |

  Scenario: Deleting an address of the address book keeps the address of the order
    Given I add product "T-Shirt" to the cart
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    When I delete the address "Freiung" from my address book
    Then the stored customer "john@example.com" should have no addresses
    When I open the order "1" from my order history
    Then the page should show the invoice address "John Doe / Freiung / 4600 / Austria"
    And the stored order of "john@example.com" should have these values:
      | invoiceAddress.street | Freiung |

  Scenario: The history shows the state of an order after the shop completed it
    Given there is an order of customer "john@example.com" with the product "T-Shirt"
    And the order was placed on "2026-03-01"
    And there is an order of customer "john@example.com" with the product "T-Shirt"
    And the order was placed on "2026-04-15"
    And the order is complete
    Then my order history should list:
      | number | state            |
      | 2      | Complete         |
      | 1      | Awaiting Payment |
