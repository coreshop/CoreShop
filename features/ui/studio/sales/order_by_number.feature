@ui_studio @order
Feature: Opening an order by its number in Pimcore Studio
    In order to find an order a customer is asking about
    As an administrator
    I want to open it by its number

    Background:
        Given the site operates on a store in "Austria"
        And the site operates on locale "en"
        And the site has a product "T-Shirt" priced at 2000
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And there is an order of customer "john@example.com" with the product "T-Shirt"
        And there is an order of customer "john@example.com" with the product "T-Shirt" x 3
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Opening an order by its number
        When I open "CoreShop > Order by Number" in the main navigation
        And I look up the order number "2"
        Then the opened sale should be the order "2"
        And the opened sale should show:
            | products | 1 |
            | total    | 60,00 € |

    Scenario: Looking up a number no order has
        When I open "CoreShop > Order by Number" in the main navigation
        And I look up the order number "4711"
        Then the order number should not have been found
        And Studio should have told me "No order has this number"
