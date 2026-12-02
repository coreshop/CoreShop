@ui_studio @reports
Feature: Sales and carts in the CoreShop reports
    In order to know how much my shop sells and how many carts become orders
    As an administrator
    I want to see the sales, carts and abandoned carts reports for a period and a store

    # Prices are net, the tax is 20 %: a T-Shirt costs 24,00 gross, a hat 12,00, shipping 12,00.
    # The sales report sums the gross totals of the completed orders (with shipping). The reports
    # format amounts in the language of the user (English).

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the carrier has the tax rule group "AT"
        And the site has a product "T-Shirt" priced at 2000
        And the product has the tax rule group "AT"
        And the site has a product "Hat" priced at 1000
        And the product has the tax rule group "AT"
        And the site has a country "Germany" with currency "EUR"
        And the site has a store "Germany" with country "Germany" and currency "EUR"
        And the product "T-Shirt" is also priced at 3000 for store "Germany"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
        And the customer "jane@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The sales report sums the completed orders of the day
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "T-Shirt"
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "Hat"
        And there is a quote of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop reports
        And I open the "sales" report
        Then the report should show a chart
        # 2 x 24,00 + 12,00 = 60,00 and 24,00 + 12,00 = 36,00; the open order and the quote do not count
        And the report should list:
            | datetext           | salesFormatted |
            | {date:d-m-Y:today} | €96.00         |
        And the report should show no errors

    Scenario: Grouping the sales by day, month and year
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And the order was placed on "15 January noon"
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "Hat"
        And the order was placed on "20 January noon"
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "T-Shirt"
        And the order was placed on "15 February noon"
        And the order is complete
        When I open the CoreShop reports
        Then the report should list:
            | datetext                      | salesFormatted |
            | {date:d-m-Y:15 January}       | €60.00         |
            | {date:d-m-Y:20 January}       | €24.00         |
            | {date:d-m-Y:15 February}      | €36.00         |
        When I filter the report with:
            | groupBy | Month |
        Then the report should list:
            | datetext                | salesFormatted |
            | {date:F Y:15 January}   | €84.00         |
            | {date:F Y:15 February}  | €36.00         |
        When I filter the report with:
            | groupBy | Year |
        Then the report should list:
            | datetext          | salesFormatted |
            | {date:Y:today}    | €120.00        |

    Scenario: The same month of two years is not one group
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And the order was placed on "15 January last year noon"
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "Hat"
        And the order was placed on "15 January noon"
        And the order is complete
        When I open the CoreShop reports
        And I filter the report with:
            | from    | {date:Y-m-d:1 January last year} |
            | groupBy | Month                            |
        Then the report should list:
            | datetext                         | salesFormatted |
            | {date:F Y:15 January last year}  | €60.00         |
            | {date:F Y:15 January}            | €24.00         |

    Scenario: Choosing the period of the sales report
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And the order was placed on "-1 year"
        And the order is complete
        And there is an order of customer "jane@example.com" with the product "Hat"
        And the order is complete
        When I open the CoreShop reports
        Then the report should list:
            | datetext           | salesFormatted |
            | {date:d-m-Y:today} | €24.00         |
        When I choose the period "last year" of the report
        And I filter the report
        Then the report should list:
            | datetext             | salesFormatted |
            | {date:d-m-Y:-1 year} | €60.00         |
        When I filter the report with:
            | from | {date:Y-m-d:-1 year -1 day} |
            | to   | {date:Y-m-d:+2 days}        |
        Then the report should list:
            | datetext             | salesFormatted |
            | {date:d-m-Y:-1 year} | €60.00         |
            | {date:d-m-Y:today}   | €24.00         |

    Scenario: The sales report shows one store at a time
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And the order is complete
        And I am in store "Germany"
        And there is an order of customer "jane@example.com" with the product "T-Shirt"
        And the order is complete
        When I open the CoreShop reports
        Then the "store" field should be "Austria"
        And the report should list:
            | datetext           | salesFormatted |
            | {date:d-m-Y:today} | €60.00         |
        # The T-Shirt costs 30,00 in Germany. No carrier is enabled for the store Germany and the tax
        # rule only covers Austria: 30,00 is the whole total.
        When I filter the report with:
            | store | Germany |
        Then the report should list:
            | datetext           | salesFormatted |
            | {date:d-m-Y:today} | €30.00         |

    Scenario: Exporting the sales report
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And the order is complete
        When I open the CoreShop reports
        And I export the report
        Then the exported report should list:
            | salesFormatted |
            | €60.00         |

    Scenario: The carts report compares new carts and orders per day
        Given there is an order of customer "john@example.com" with the product "T-Shirt"
        And there is an order of customer "jane@example.com" with the product "Hat"
        And there is a cart of customer "jane@example.com" with the product "T-Shirt"
        And there is a cart of customer "john@example.com" with the product "Hat"
        And the cart was created on "-3 days"
        And there is a quote of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop reports
        And I open the "carts" report
        Then the report should show a chart
        And the report should list:
            | datetext               | carts | orders |
            | {date:Y-m-d:-3 days}   | 1     | 0      |
            | {date:Y-m-d:today}     | 1     | 2      |

    Scenario: The abandoned carts report lists the carts older than two days
        Given there is a cart of customer "john@example.com" with the product "Hat"
        And the cart was created on "-60 hours"
        And there is a cart of customer "jane@example.com" with the product "T-Shirt"
        And the cart was created on "-5 days"
        And there is a cart of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop reports
        And I open the "abandoned carts" report
        Then the report should list:
            | userName | email            | selectedPayment | itemsInCart | creationDate                              |
            | John Doe | john@example.com | --              | 1           | /^{local:Y-m-d:-60 hours} \d{2}:\d{2}$/   |
            | Jane Roe | jane@example.com | --              | 1           | /^{local:Y-m-d:-5 days} \d{2}:\d{2}$/     |
