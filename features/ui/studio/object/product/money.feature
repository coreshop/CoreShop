@ui_studio @object_product
Feature: Editing the money fields of a product in the object editor of Pimcore Studio
    In order to maintain the wholesale prices of a product
    As an administrator
    I want money to be shown and stored correctly: CoreShop stores money as an integer

    Background:
        Given the site operates on a store in "Austria"
        And the site has a currency "US Dollar" with iso "USD"
        And the site has a product "Shoe" priced at 10000 for store "Austria"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: A stored wholesale price is shown as a decimal value
        Given the product "Shoe" has a wholesale price of 38312
        When I open the product "Shoe" in the object editor
        Then the object field "wholesalePrice" should be "383.12"

    Scenario Outline: A wholesale price is stored as an integer with two decimals
        When I open the product "Shoe" in the object editor
        And I set the object field "wholesalePrice" to "<typed>"
        And I save and publish the object
        Then the stored product "Shoe" should have:
            | wholesalePrice | <stored> |
        When I reload the object
        Then the object field "wholesalePrice" should be "<shown>"

        Examples:
            | typed  | stored | shown  |
            | 383.12 | 38312  | 383.12 |
            | 0.01   | 1      | 0.01   |
            | 1000   | 100000 | 1000   |
            | 19.9   | 1990   | 19.9   |

    Scenario: Clearing the wholesale price
        Given the product "Shoe" has a wholesale price of 38312
        When I open the product "Shoe" in the object editor
        And I clear the object field "wholesalePrice"
        And I save and publish the object
        Then the stored product "Shoe" should have:
            | wholesalePrice | 0 |

    Scenario: A stored wholesale buying price is shown with its currency
        Given the product "Shoe" has a wholesale buying price of 2550 in currency "USD"
        When I open the product "Shoe" in the object editor
        Then "value" of the object field "wholesaleBuyingPrice" should be "25.50"
        And "currency" of the object field "wholesaleBuyingPrice" should be "US Dollar"

    Scenario: Setting the wholesale buying price and its currency
        When I open the product "Shoe" in the object editor
        And I set "value" of the object field "wholesaleBuyingPrice" to "383.12"
        And I set "currency" of the object field "wholesaleBuyingPrice" to "US Dollar"
        And I save and publish the object
        Then the stored product "Shoe" should have:
            | wholesaleBuyingPrice.value         | 38312     |
            | wholesaleBuyingPrice.currency.name | US Dollar |
        When I reload the object
        Then "value" of the object field "wholesaleBuyingPrice" should be "383.12"
        And "currency" of the object field "wholesaleBuyingPrice" should be "US Dollar"

    Scenario: Changing only the currency of the wholesale buying price
        Given the product "Shoe" has a wholesale buying price of 2550 in currency "USD"
        When I open the product "Shoe" in the object editor
        And I set "currency" of the object field "wholesaleBuyingPrice" to "EURO"
        And I save and publish the object
        Then the stored product "Shoe" should have:
            | wholesaleBuyingPrice.value         | 2550 |
            | wholesaleBuyingPrice.currency.name | EURO |
