@ui_studio @reports
Feature: Customers, carriers, payment providers and vouchers in the CoreShop reports
    In order to know who buys and how orders are shipped, paid and discounted
    As an administrator
    I want to see the reports about customers, carriers, payment providers and vouchers

    # Prices are net, the tax is 20 %: a T-Shirt costs 20,00 net, a hat 10,00 net, shipping 10,00 net.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the carrier has the tax rule group "AT"
        And the site has a carrier "DHL" and ships for 20 in currency "EUR"
        And the carrier has the tax rule group "AT"
        And the site has a product "T-Shirt" priced at 2000
        And the product has the tax rule group "AT"
        And the site has a product "Hat" priced at 1000
        And the product has the tax rule group "AT"
        And the site has a payment provider "Bankwire" using factory "Bankwire"
        And the site has a payment provider "Cash" using factory "Bankwire"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
        And the customer "jane@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The customers report sums the completed orders of every customer
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And the order is complete
        And there is an order of customer "john@example.com" with the product "Hat"
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "T-Shirt"
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop reports
        And I open the "customers" report
        # Net totals with shipping: John 50,00 + 20,00, Jane 30,00 (her open order does not count)
        Then the report should list:
            | name     | emailAddress     | orderCount | salesFormatted |
            | John Doe | john@example.com | 2          | €70.00         |
            | Jane Roe | jane@example.com | 1          | €30.00         |

    Scenario: The carriers report shows the share of the orders per carrier
        Given there is an order of customer "john@example.com" with the product "T-Shirt"
        And the order was shipped with the carrier "Post"
        And there is an order of customer "john@example.com" with the product "Hat"
        And the order was shipped with the carrier "DHL"
        And there is an order of customer "jane@example.com" with the product "Hat"
        And the order was shipped with the carrier "Post"
        And there is a cart of customer "jane@example.com" with the product "T-Shirt"
        And there is a quote of customer "jane@example.com" with the product "T-Shirt"
        When I open the CoreShop reports
        And I open the "carriers" report
        Then the report should show a chart
        And the report should list, in any order:
            | carrier | count | data    |
            | Post    | 2     | 66.67 % |
            | DHL     | 1     | 33.33 % |

    Scenario: The payment providers report shows the share of the orders per payment provider
        Given there is an order of customer "john@example.com" with the product "T-Shirt"
        And the order was paid with the payment provider "Bankwire"
        And there is an order of customer "john@example.com" with the product "Hat"
        And the order was paid with the payment provider "Cash"
        And there is an order of customer "jane@example.com" with the product "Hat"
        And there is a cart of customer "jane@example.com" with the product "T-Shirt"
        When I open the CoreShop reports
        And I open the "payment providers" report
        Then the report should show a chart
        And the report should list, in any order:
            | provider | count | data    |
            | Bankwire | 1     | 33.33 % |
            | Cash     | 1     | 33.33 % |
            | unknown  | 1     | 33.33 % |

    Scenario: The vouchers report lists the vouchers used in completed orders
        Given adding a cart price rule named "Summer"
        And the cart rule is active
        And the cart rule is a voucher rule with code "SUMMER"
        And the cart rule has a action discount with 5 in currency "EUR" off
        And I add the product "T-Shirt" to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I apply the voucher code "SUMMER" to my cart
        And I create an order from my cart
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "Hat"
        And the order is complete
        When I open the CoreShop reports
        And I open the "vouchers" report
        # 5,00 net off is 6,00 gross
        Then the report should list:
            | code   | discount | rule   | usedDate                              |
            | SUMMER | -€6.00   | Summer | /^{local:Y-m-d:today} \d{2}:\d{2}$/   |
