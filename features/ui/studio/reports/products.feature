@ui_studio @reports
Feature: Products, categories and manufacturers in the CoreShop reports
    In order to know what sells and what it earns
    As an administrator
    I want to see the ordered quantities, sales and profit per product, category and manufacturer

    # Prices are net, the tax is 20 %: a T-Shirt costs 20,00 net and 24,00 gross, a hat 10,00 net
    # and 12,00 gross. The T-Shirt is bought for 12,00. These reports count the orders in any state,
    # but no quotes and carts; sales are gross, profit is (net price - buying price) x quantity.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the carrier has the tax rule group "AT"
        And the site has a category "Shirts"
        And the site has a category "Hats"
        And the site has a manufacturer "ACME"
        And the site has a product "T-Shirt" priced at 2000
        And the product has the tax rule group "AT"
        And the product "T-Shirt" has a wholesale buying price of 1200 in currency "EUR"
        And the product "T-Shirt" is in category "Shirts"
        And the product "T-Shirt" has manufacturer "ACME"
        And the site has a product "Hat" priced at 1000
        And the product has the tax rule group "AT"
        And the product "Hat" is in category "Hats"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
        And the customer "jane@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "T-Shirt"
        And there is an order of customer "jane@example.com" with the product "Hat"
        And there is a quote of customer "jane@example.com" with the product "T-Shirt" x 5
        And there is a cart of customer "john@example.com" with the product "Hat" x 3
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The products report lists the ordered products
        When I open the CoreShop reports
        And I open the "products" report
        # T-Shirt: 3 x 24,00 sales, 3 x (20,00 - 12,00) profit; hat: 12,00 sales, 10,00 profit
        Then the report should list:
            | productName | orderCount | quantityCount | salesFormatted | profitFormatted |
            | T-Shirt     | 2          | 3             | €72.00         | €24.00          |
            | Hat         | 1          | 1             | €12.00         | €10.00          |
        And the report should show no errors

    Scenario: Sorting the products report
        When I open the CoreShop reports
        And I open the "products" report
        And I sort the report by "productName"
        Then the report should list:
            | productName |
            | Hat         |
            | T-Shirt     |
        When I sort the report by "quantityCount" descending
        Then the report should list:
            | productName | quantityCount |
            | T-Shirt     | 3             |
            | Hat         | 1             |

    Scenario: Exporting the products report
        When I open the CoreShop reports
        And I open the "products" report
        And I export the report
        Then the exported report should list:
            | productName | orderCount | salesFormatted | profitFormatted |
            | T-Shirt     | 2          | €72.00         | €24.00          |
            | Hat         | 1          | €12.00         | €10.00          |

    Scenario: The categories report sums the products of every category
        When I open the CoreShop reports
        And I open the "categories" report
        Then the report should list:
            | name                    | orderCount | quantityCount | salesFormatted | profitFormatted |
            | /^Shirts \(Id: \d+\)$/  | 2          | 3             | €72.00         | €24.00          |
            | /^Hats \(Id: \d+\)$/    | 1          | 1             | €12.00         | €10.00          |

    Scenario: The manufacturers report sums the products of every manufacturer
        When I open the CoreShop reports
        And I open the "manufacturers" report
        Then the report should list:
            | name                 | orderCount | quantityCount | salesFormatted | profitFormatted |
            | /^ACME \(Id: \d+\)$/ | 2          | 3             | €72.00         | €24.00          |

    Scenario: The product reports only count the orders of the period
        When I open the CoreShop reports
        And I open the "products" report
        And I choose the period "last year" of the report
        And I filter the report
        Then the report should say that there is no data
        When I open the "categories" report
        And I choose the period "last month" of the report
        And I filter the report with:
            | to | {date:Y-m-d:yesterday} |
        Then the report should say that there is no data
