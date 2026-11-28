@ui_studio @navigation
Feature: CoreShop in the Pimcore Studio main navigation
    In order to reach the CoreShop settings
    As an administrator
    I want CoreShop to be part of the Pimcore Studio main navigation

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: Opening the main navigation
        When I open the main navigation
        Then the main navigation should be open
        And the main navigation should have an entry "CoreShop"

    Scenario: Browsing the CoreShop navigation
        Then the "CoreShop" navigation entry should contain:
            | Settings           |
            | Price Rules        |
            | Localization       |
            | Order              |
            | Shipping           |
            | Product            |
            | Customer           |
            | Notification Rules |
            | Payment Providers  |
            | Stores             |

    Scenario: Browsing the localization navigation
        Then the "CoreShop > Localization" navigation entry should contain:
            | Countries      |
            | States         |
            | Currencies     |
            | Exchange Rates |
            | Zones          |
            | Taxes          |
            | Tax Rules      |

    # Every entry of the CoreShop navigation, exactly: a new entry fails here until it is added,
    # and it should get a feature of its own (or at least a line in smoke/panels.feature).
    Scenario: The CoreShop navigation has exactly these entries
        Then the "CoreShop" navigation entry should contain exactly:
            | Order by Number    |
            | Settings           |
            | Price Rules        |
            | Localization       |
            | Order              |
            | Shipping           |
            | Notification Rules |
            | Product            |
            | Customer           |
            | Payment Providers  |
            | Stores             |
            | Reports            |
            | Messenger          |
            | About CoreShop     |
        And the "CoreShop > Price Rules" navigation entry should contain exactly:
            | Cart Price Rules    |
            | Product Price Rules |
        And the "CoreShop > Localization" navigation entry should contain exactly:
            | Countries      |
            | States         |
            | Currencies     |
            | Exchange Rates |
            | Zones          |
            | Taxes          |
            | Tax Rules      |
        And the "CoreShop > Order" navigation entry should contain exactly:
            | Orders       |
            | Create Order |
            | Quotes       |
            | Create Quote |
            | Carts        |
            | Create Cart  |
        And the "CoreShop > Shipping" navigation entry should contain exactly:
            | Carriers       |
            | Shipping Rules |
        And the "CoreShop > Product" navigation entry should contain exactly:
            | Indices       |
            | Filter        |
            | Product Units |
        And the "CoreShop > Customer" navigation entry should contain exactly:
            | Customers                           |
            | Customer Groups                     |
            | Assign Customer to new Company      |
            | Assign Customer to existing Company |
        And the "CoreShop > Payment Providers" navigation entry should contain exactly:
            | Payment Providers      |
            | Payment Provider Rules |
