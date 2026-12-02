@ui_studio @filter
Feature: Managing product filters in Pimcore Studio
    In order to let my customers narrow down product lists
    As an administrator
    I want to create, configure and delete product filters in Pimcore Studio

    Background:
        Given the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
        And the index has following fields:
            | key  | name | type   | getter | interpreter | columnType |
            | sku  | sku  | object |        |             | STRING     |
            | ean  | ean  | object |        |             | STRING     |
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a filter
        When I open the CoreShop filters panel
        And I create "Shoes" in the CoreShop filters panel
        Then the CoreShop filters panel should have "Shoes" opened
        And the CoreShop filters panel should list "Shoes"
        And the "name" field should be "Shoes"
        And there should be a stored filter "Shoes"

    Scenario: A filter needs a name
        When I open the CoreShop filters panel
        And I try to create an entry without a name in the CoreShop filters panel
        Then the dialog should tell me "Name is required"

    Scenario: Configuring the settings of a filter
        Given the site has a index "outlet" for class "CoreShopProduct" with type "mysql"
        When I open the CoreShop filters panel
        And I create "Shoes" in the CoreShop filters panel
        Then the "index" field should offer exactly "catalog, outlet"
        And the "orderDirection" field should offer exactly "ASC, DESC"
        When I fill in the form with:
            | index          | catalog |
            | resultsPerPage | 24      |
            | orderKey       | sku     |
            | orderDirection | DESC    |
        And I save the opened entry
        And I reload the opened entry
        Then the form should show:
            | name           | Shoes   |
            | index          | catalog |
            | resultsPerPage | 24      |
            | orderKey       | sku     |
            | orderDirection | DESC    |
        And the stored filter "Shoes" should have:
            | index.name     | catalog |
            | resultsPerPage | 24      |
            | orderKey       | sku     |
            | orderDirection | desc    |

    Scenario: Renaming a filter
        Given the site has a filter "Shoes" for index "catalog"
        When I open the CoreShop filters panel
        And I open "Shoes" in the CoreShop filters panel
        And I set the "name" field to "Boots"
        And I save the opened entry
        And I reload the list of the CoreShop filters panel
        Then the CoreShop filters panel should list "Boots"
        And the CoreShop filters panel should not list "Shoes"
        And there should be a stored filter "Boots"

    Scenario: Deleting a filter
        Given the site has a filter "Shoes" for index "catalog"
        When I open the CoreShop filters panel
        And I delete "Shoes" in the CoreShop filters panel
        Then the CoreShop filters panel should not list "Shoes"
        And there should be no stored filter "Shoes"
