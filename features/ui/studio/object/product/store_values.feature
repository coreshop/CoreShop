@ui_studio @object_product
Feature: Editing the prices of a product per store in the object editor of Pimcore Studio
    In order to sell a product for the right price in every store
    As an administrator
    I want to edit the store values of a product in the data object editor

    Background:
        Given the site operates on a store in "Austria"
        And the site has a currency "US Dollar" with iso "USD"
        And the currency "USD" has the symbol "$"
        And the site has a country "USA" with currency "USD"
        And the site has a store "USA" with country "USA" and currency "USD" and gross values
        And the site has a product "Shoe" priced at 38312 for store "Austria"
        And the product "Shoe" has a price of 9900 for store "USA"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The store values list every store with its price
        When I open the product "Shoe" in the object editor
        Then the object editor should show no errors
        And the store values should have the stores "Austria, USA"
        And the price of the store "Austria" should be "383.12"
        And the price of the store "USA" should be "99.00"

    Scenario: The price of a store is shown in the currency of the store
        When I open the product "Shoe" in the object editor
        Then the price of the store "Austria" should be shown in "€"
        And the price of the store "USA" should be shown in "$"

    Scenario: Changing the price of one store
        When I open the product "Shoe" in the object editor
        And I set the price of the store "Austria" to "419.99"
        And I save and publish the object
        Then the stored product "Shoe" should have the price 41999 in the store "Austria"
        And the stored product "Shoe" should have the price 9900 in the store "USA"
        When I reload the object
        Then the price of the store "Austria" should be "419.99"
        And the price of the store "USA" should be "99.00"

    Scenario: Changing the prices of two stores at once
        When I open the product "Shoe" in the object editor
        And I set the price of the store "Austria" to "10"
        And I set the price of the store "USA" to "12.5"
        And I save and publish the object
        Then the stored product "Shoe" should have the price 1000 in the store "Austria"
        And the stored product "Shoe" should have the price 1250 in the store "USA"
        When I reload the object
        Then the price of the store "Austria" should be "10.00"
        And the price of the store "USA" should be "12.50"

    Scenario Outline: A price is stored as an integer with two decimals
        When I open the product "Shoe" in the object editor
        And I type "<typed>" as the price of the store "Austria"
        Then the price of the store "Austria" should be "<shown>"
        When I save and publish the object
        Then the stored product "Shoe" should have the price <stored> in the store "Austria"
        When I reload the object
        Then the price of the store "Austria" should be "<shown>"

        Examples:
            | typed    | shown   | stored |
            | 383.12   | 383.12  | 38312  |
            | 0.01     | 0.01    | 1      |
            | 19.999   | 20.00   | 2000   |
            | 19.994   | 19.99   | 1999   |
            | 1234567  | 1234567.00 | 123456700 |
            | 0        | 0.00    | 0      |

    Scenario: A product without a price for a store shows the store with an empty price
        Given the site has a product "Hat" priced at 1500 for store "Austria"
        When I open the product "Hat" in the object editor
        Then the store values should have the stores "Austria, USA"
        And the price of the store "Austria" should be "15.00"
        And the price of the store "USA" should be "0.00"
        When I set the price of the store "USA" to "17.5"
        And I save and publish the object
        Then the stored product "Hat" should have the price 1750 in the store "USA"
        And the stored product "Hat" should have the price 1500 in the store "Austria"

    Scenario: Clearing the price of a store
        When I open the product "Shoe" in the object editor
        And I set the price of the store "USA" to ""
        And I save and publish the object
        Then the stored product "Shoe" should have the price 0 in the store "USA"
        And the stored product "Shoe" should have the price 38312 in the store "Austria"
