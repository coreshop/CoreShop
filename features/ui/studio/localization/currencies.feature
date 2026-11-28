@ui_studio @localization
Feature: Managing currencies in Pimcore Studio
    In order to sell in the currencies of my customers
    As an administrator
    I want to create, edit and delete currencies in Pimcore Studio

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a currency
        When I open the CoreShop currencies panel
        And I create "Euro" in the CoreShop currencies panel
        Then the CoreShop currencies panel should have "Euro" opened
        And the CoreShop currencies panel should list "Euro"
        And the "name" field should be "Euro"
        And there should be a stored currency "Euro"

    Scenario: A currency needs a name
        When I open the CoreShop currencies panel
        And I try to create an entry without a name in the CoreShop currencies panel
        Then the dialog should tell me "Name is required"

    Scenario: Seeing the data of an existing currency
        Given the site has a currency "Euro" with iso "EUR"
        When I open the CoreShop currencies panel
        And I open "Euro" in the CoreShop currencies panel
        Then the "name" field should be "Euro"
        And the "isoCode" field should be "EUR"

    Scenario: Editing a currency
        Given the site has a currency "Euro" with iso "EUR"
        When I open the CoreShop currencies panel
        And I open "Euro" in the CoreShop currencies panel
        And I set the "name" field to "Swiss Franc"
        And I set the "isoCode" field to "CHF"
        And I set the "numericIsoCode" field to "756"
        And I set the "symbol" field to "Fr."
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "Swiss Franc"
        And the "isoCode" field should be "CHF"
        And the "numericIsoCode" field should be "756"
        And the "symbol" field should be "Fr."
        And the CoreShop currencies panel should list "Swiss Franc"
        And the stored currency "Swiss Franc" should have:
            | isoCode        | CHF |
            | numericIsoCode | 756 |
            | symbol         | Fr. |

    Scenario: Deleting a currency
        Given the site has a currency "Euro" with iso "EUR"
        And the site has a currency "Swiss Franc" with iso "CHF"
        When I open the CoreShop currencies panel
        And I delete "Euro" in the CoreShop currencies panel
        Then the CoreShop currencies panel should not list "Euro"
        And the CoreShop currencies panel should list "Swiss Franc"
        And there should be no stored currency "Euro"
        And there should be a stored currency "Swiss Franc"
