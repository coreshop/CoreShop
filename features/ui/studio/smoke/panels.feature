@ui_studio @smoke
Feature: Opening the CoreShop panels in Pimcore Studio
    In order to manage my shop
    As an administrator
    I want every CoreShop panel to open from the main navigation and load without errors

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario Outline: Opening the <panel> panel
        When I open the CoreShop <panel> panel
        Then the CoreShop <panel> panel should be open
        And the CoreShop <panel> panel should load without errors

        Examples:
            | panel                  |
            | settings               |
            | cart price rules       |
            | product price rules    |
            | countries              |
            | states                 |
            | zones                  |
            | currencies             |
            | exchange rates         |
            | tax rates              |
            | tax rule groups        |
            | orders                 |
            | quotes                 |
            | carts                  |
            | carriers               |
            | shipping rules         |
            | notification rules     |
            | indices                |
            | filters                |
            | product units          |
            | customers              |
            | customer groups        |
            | payment providers      |
            | payment provider rules |
            | stores                 |
            | messenger              |
