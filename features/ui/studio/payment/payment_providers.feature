@ui_studio @payment
Feature: Managing payment providers in Pimcore Studio
    In order to offer payment methods in my shop
    As an administrator
    I want to create, edit and delete payment providers in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a currency "Swiss Franc" with iso "CHF"
        And the site has a country "Germany" with currency "CHF"
        And the site has a store "Outlet" with country "Germany" and currency "CHF"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a payment provider
        When I open the CoreShop payment providers panel
        And I create "Bankwire" in the CoreShop payment providers panel
        Then the CoreShop payment providers panel should have "Bankwire" opened
        And the CoreShop payment providers panel should list "Bankwire"
        And the "identifier" field should be "Bankwire"
        And there should be a payment provider "Bankwire"

    Scenario: A payment provider needs an identifier
        When I open the CoreShop payment providers panel
        And I try to create an entry without a name in the CoreShop payment providers panel
        Then the dialog should tell me "Identifier is required"

    Scenario: Seeing the data of an existing payment provider
        Given the site has a payment provider "Bankwire" using factory "offline"
        When I open the CoreShop payment providers panel
        And I open "Bankwire" in the CoreShop payment providers panel
        Then the "identifier" field should be "Bankwire"
        And the "title" field should be "Bankwire"
        And the "active" field should be switched on
        And the "stores" field should be "Outlet"
        And the "gatewayConfig.factoryName" field should be "offline"
        And the "gatewayConfig.factoryName" field should be read-only
        And the "gatewayConfig.factoryName" field should be labelled "Type"
        And the "stores" field should be labelled "Stores"

    Scenario: Configuring the gateway of a payment provider
        Given the site has a payment provider "Paypal" using factory "paypal_express_checkout"
        When I open the CoreShop payment providers panel
        And I open "Paypal" in the CoreShop payment providers panel
        Then the "gatewayConfig.factoryName" field should be "paypal_express_checkout"
        And there should be a "gatewayConfig.username" field
        When I set the "gatewayConfig.username" field to "merchant"
        And I set the "gatewayConfig.password" field to "secret"
        And I set the "gatewayConfig.signature" field to "signature"
        And I switch on the "gatewayConfig.sandbox" field
        And I set the "position" field to "3"
        And I save the opened entry
        And I reload the opened entry
        Then the "position" field should be "3"
        And the "gatewayConfig.username" field should be "merchant"
        And the "gatewayConfig.password" field should be "secret"
        And the "gatewayConfig.signature" field should be "signature"
        And the "gatewayConfig.sandbox" field should be switched on
        And the stored payment provider "Paypal" should have:
            | position                        | 3                       |
            | gatewayConfig.factoryName       | paypal_express_checkout |
            | gatewayConfig.config[username]  | merchant                |
            | gatewayConfig.config[password]  | secret                  |
            | gatewayConfig.config[signature] | signature               |
            | gatewayConfig.config[sandbox]   | true                    |

    Scenario: A gateway that needs settings cannot be saved without them
        Given the site has a payment provider "Paypal" using factory "paypal_express_checkout"
        When I open the CoreShop payment providers panel
        And I open "Paypal" in the CoreShop payment providers panel
        And I set the "title" field to "PayPal Express"
        And I try to save the opened entry
        Then the opened entry should not have been saved
        And I should see the error "username: This value should not be blank."
        And the stored payment provider "Paypal" should have:
            | translations[en].title | Paypal |

    Scenario: Configuring a new payment provider in one go
        When I open the CoreShop payment providers panel
        And I create "Paypal" in the CoreShop payment providers panel
        And I set the "title" field to "PayPal Express"
        And I select "paypal_express_checkout" in the "gatewayConfig.factoryName" field
        And I set the "gatewayConfig.username" field to "merchant"
        And I set the "gatewayConfig.password" field to "secret"
        And I set the "gatewayConfig.signature" field to "signature"
        And I save the opened entry
        And I reload the opened entry
        Then the "gatewayConfig.factoryName" field should be "paypal_express_checkout"
        And the "gatewayConfig.username" field should be "merchant"
        And the stored payment provider "Paypal" should have:
            | gatewayConfig.factoryName      | paypal_express_checkout |
            | gatewayConfig.config[username] | merchant                |

    Scenario: Setting up a new payment provider
        When I open the CoreShop payment providers panel
        And I create "Bankwire" in the CoreShop payment providers panel
        And I set the "title" field to "Bank transfer"
        And I set the "description" field to "Pay in advance"
        And I set the "position" field to "3"
        And I switch on the "active" field
        And I select "Austria" in the "stores" field
        And I select "paypal_express_checkout" in the "gatewayConfig.factoryName" field
        Then there should be a "gatewayConfig.username" field
        When I select "offline" in the "gatewayConfig.factoryName" field
        Then the "gatewayConfig.factoryName" field should be "offline"
        And there should be no "gatewayConfig.username" field
        When I save the opened entry
        And I reload the opened entry
        Then the "title" field should be "Bank transfer"
        And the "description" field should be "Pay in advance"
        And the "position" field should be "3"
        And the "active" field should be switched on
        And the "stores" field should be "Austria"
        And the "gatewayConfig.factoryName" field should be "offline"
        And the "gatewayConfig.factoryName" field should be read-only
        And the stored payment provider "Bankwire" should have:
            | translations[en].title       | Bank transfer  |
            | translations[en].description | Pay in advance |
            | position                     | 3              |
            | active                       | true           |
            | stores                       | Austria        |
            | gatewayConfig.factoryName    | offline        |

    Scenario: Editing an existing payment provider
        Given the site has a payment provider "Bankwire" using factory "offline"
        When I open the CoreShop payment providers panel
        And I open "Bankwire" in the CoreShop payment providers panel
        And I set the "title" field to "Bank transfer"
        And I set the "instructions" field to "Please transfer the amount within 14 days."
        And I switch off the "active" field
        And I select "Austria" in the "stores" field
        And I save the opened entry
        And I reload the opened entry
        Then the "title" field should be "Bank transfer"
        And the "instructions" field should be "Please transfer the amount within 14 days."
        And the "active" field should be switched off
        And the "stores" field should be "Austria, Outlet"
        And the stored payment provider "Bankwire" should have:
            | translations[en].title        | Bank transfer                              |
            | translations[en].instructions | Please transfer the amount within 14 days. |
            | active                        | false                                      |
            | stores                        | Austria, Outlet                            |

    Scenario: Deleting a payment provider
        Given the site has a payment provider "Bankwire" using factory "offline"
        And the site has a payment provider "Invoice" using factory "offline"
        When I open the CoreShop payment providers panel
        And I delete "Bankwire" in the CoreShop payment providers panel
        Then the CoreShop payment providers panel should not list "Bankwire"
        And the CoreShop payment providers panel should list "Invoice"
        And there should be no stored payment provider "Bankwire"
        And there should be a stored payment provider "Invoice"
