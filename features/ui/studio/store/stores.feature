@ui_studio @store
Feature: Managing stores in Pimcore Studio
    In order to run several shops on one installation
    As an administrator
    I want to create, edit and delete stores in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the site has a currency "Swiss Franc" with iso "CHF"
        And the site has a country "Germany" with currency "CHF"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a store
        When I open the CoreShop stores panel
        And I create "Outlet" in the CoreShop stores panel
        Then the CoreShop stores panel should have "Outlet" opened
        And the CoreShop stores panel should list "Outlet"
        And the "name" field should be "Outlet"
        And there should be a stored store "Outlet"

    Scenario: A store needs a name
        When I open the CoreShop stores panel
        And I try to create an entry without a name in the CoreShop stores panel
        Then the dialog should tell me "Name is required"

    Scenario: Seeing the data of an existing store
        When I open the CoreShop stores panel
        And I open "Austria" in the CoreShop stores panel
        Then the "name" field should be "Austria"
        And the "currency" field should be "EURO"
        And the "baseCountry" field should be "Austria"
        And the "countries" field should be "Austria"
        And the "useGrossPrice" field should be switched off

    Scenario: The fields of a store are labelled instead of showing their names
        When I open the CoreShop stores panel
        And I open "Austria" in the CoreShop stores panel
        Then the "template" field should be labelled "Template"
        And the "currency" field should be labelled "Currency"
        And the "baseCountry" field should be labelled "Base Country"
        And the "countries" field should be labelled "Countries"
        And the "useGrossPrice" field should be labelled "Store Prices with VAT."

    Scenario: Editing a store
        When I open the CoreShop stores panel
        And I open "Austria" in the CoreShop stores panel
        And I set the "name" field to "DACH"
        And I set the "template" field to "dach"
        And I select "Swiss Franc" in the "currency" field
        And I select "Germany" in the "baseCountry" field
        And I select "Germany" in the "countries" field
        And I switch on the "useGrossPrice" field
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "DACH"
        And the "template" field should be "dach"
        And the "currency" field should be "Swiss Franc"
        And the "baseCountry" field should be "Germany"
        And the "countries" field should be "Austria, Germany"
        And the "useGrossPrice" field should be switched on
        And the CoreShop stores panel should list "DACH"
        And the CoreShop stores panel should not list "Austria"
        And the stored store "DACH" should have:
            | template         | dach             |
            | currency.isoCode | CHF              |
            | baseCountry.name | Germany          |
            | countries        | Austria, Germany |
            | useGrossPrice    | true             |

    Scenario: Removing a country from a store
        Given the site has a store "Outlet" with country "Germany" and currency "CHF"
        And the country "Austria" is valid for store "Outlet"
        When I open the CoreShop stores panel
        And I open "Outlet" in the CoreShop stores panel
        Then the "countries" field should be "Austria, Germany"
        When I deselect "Austria" in the "countries" field
        And I save the opened entry
        And I reload the opened entry
        Then the "countries" field should be "Germany"
        And the stored store "Outlet" should have:
            | countries | Germany |

    Scenario: Deleting a store
        Given the site has a store "Outlet" with country "Germany" and currency "CHF"
        When I open the CoreShop stores panel
        And I delete "Outlet" in the CoreShop stores panel
        Then the CoreShop stores panel should not list "Outlet"
        And the CoreShop stores panel should list "Austria"
        And there should be no stored store "Outlet"
        And there should be a stored store "Austria"
