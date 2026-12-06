@ui_studio @order
Feature: Listing orders, quotes and carts in Pimcore Studio
    In order to find the sales of my shop
    As an administrator
    I want to browse orders, quotes and carts and open them

    Background:
        Given the site operates on a store in "Austria"
        And the site operates on locale "en"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a product "T-Shirt" priced at 2000
        And the product has the tax rule group "AT"
        And the site has a product "Hat" priced at 1000
        And the product has the tax rule group "AT"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
        And the customer "jane@example.com" has an address with country "Austria", "1010", "Wien", "Graben", "1"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The orders panel lists the orders, sorted and filtered
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And there is an order of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop orders panel
        Then the CoreShop orders panel should list the sales "1, 2"
        And there should be 1 stored order of "john@example.com"
        And there should be 1 stored order of "jane@example.com"
        When I sort the CoreShop orders panel by "id" descending
        Then the CoreShop orders panel should list the sales "2, 1"
        When I filter the CoreShop orders panel by "Created Last Year"
        Then the CoreShop orders panel should list no sales
        When I filter the CoreShop orders panel by "Created Today"
        Then the CoreShop orders panel should list the sales "2, 1"

    Scenario: Opening an order from the orders panel
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        Then the opened sale should be the order "1"
        And the opened sale should have the states:
            | order    | new              |
            | payment  | awaiting_payment |
            | shipping | new              |
            | invoice  | new              |
        And the opened sale should show the states:
            | order    | New              |
            | payment  | Awaiting Payment |
            | shipping | New              |
            | invoice  | New              |
        And the opened sale should show:
            | total    | 48,00 €  |
            | products | 1        |
            | store    | Austria  |
            | date     | /^\d{2}\.\d{2}\.\d{4}, \d{2}:\d{2}$/ |

    Scenario: A double click on a row of the orders panel opens the order of that row
        # While the listing reloads, its rows are placeholders whose row id is their index: a
        # double click on one of them must not open "Order #0".
        Given there is an order of customer "john@example.com" with the product "T-Shirt" x 2
        And there is an order of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop orders panel
        And I double-click sale 1 of the CoreShop orders panel while it reloads
        Then no sale should have been opened
        And the CoreShop orders panel should list the sales "1, 2"
        When I open sale 2 of the CoreShop orders panel
        Then the opened sale should be the order "2"

    Scenario: The quotes panel lists the quotes
        Given there is a quote of customer "john@example.com" with the product "T-Shirt"
        And there is an order of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop quotes panel
        Then the CoreShop quotes panel should list the sales "1"
        When I open the sale "1" from the CoreShop quotes panel
        Then the opened sale should be the quote "1"
        And there should be 1 stored quote of "john@example.com"

    Scenario: The carts panel lists the carts
        Given there is a cart of customer "john@example.com" with the product "T-Shirt"
        And there is an order of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop carts panel
        Then the CoreShop carts panel should list 1 sale
        When I open sale 1 of the CoreShop carts panel
        Then the opened sale should be a cart
        And the opened sale should show:
            | total    | 24,00 € |
            | products | 1       |
        And the opened sale should show the customer "John Doe" with the email "john@example.com"
        And there should be 1 stored cart of "john@example.com"

    Scenario: The header of a quote shows the state of the quote
        Given there is a quote of customer "john@example.com" with the product "T-Shirt"
        When I open the CoreShop quotes panel
        And I open the sale "1" from the CoreShop quotes panel
        Then the opened sale should have the states:
            | quote | new |
