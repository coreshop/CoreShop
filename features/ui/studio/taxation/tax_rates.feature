@ui_studio @taxation
Feature: Managing tax rates in Pimcore Studio
    In order to charge the right taxes
    As an administrator
    I want to create, edit and delete tax rates in Pimcore Studio

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a tax rate
        When I open the CoreShop tax rates panel
        And I create "VAT 20" in the CoreShop tax rates panel
        Then the CoreShop tax rates panel should have "VAT 20" opened
        And the CoreShop tax rates panel should list "VAT 20"
        And the "name" field should be "VAT 20"
        And there should be a stored tax rate "VAT 20"

    Scenario: A tax rate needs a name
        When I open the CoreShop tax rates panel
        And I try to create an entry without a name in the CoreShop tax rates panel
        Then the dialog should tell me "Name is required"

    Scenario: Seeing the data of an existing tax rate
        Given the site has a tax rate "VAT 20" with "20%" rate
        And the tax rate "VAT 20" is active
        When I open the CoreShop tax rates panel
        And I open "VAT 20" in the CoreShop tax rates panel
        Then the "name" field should be "VAT 20"
        And the "rate" field should be "20"
        And the "active" field should be switched on

    Scenario: Editing a tax rate
        Given the site has a tax rate "VAT 20" with "20%" rate
        When I open the CoreShop tax rates panel
        And I open "VAT 20" in the CoreShop tax rates panel
        And I set the "name" field to "VAT 13"
        And I set the "rate" field to "13.5"
        And I switch on the "active" field
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "VAT 13"
        And the "rate" field should be "13.5"
        And the "active" field should be switched on
        And the CoreShop tax rates panel should list "VAT 13"
        And the CoreShop tax rates panel should not list "VAT 20"
        And there should be a tax rate "VAT 13" with "13.5%" rate
        And the stored tax rate "VAT 13" should have:
            | rate   | 13.5 |
            | active | true |

    Scenario: Translating the name of a tax rate
        Given the site has a tax rate "VAT 20" with "20%" rate
        When I open the CoreShop tax rates panel
        And I open "VAT 20" in the CoreShop tax rates panel
        And I switch the editing language to "de"
        And I set the "name" field to "USt 20"
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "USt 20"
        When I switch the editing language to "en"
        Then the "name" field should be "VAT 20"
        And the stored tax rate "VAT 20" should have:
            | translations[en].name | VAT 20 |
            | translations[de].name | USt 20 |

    Scenario: Deleting a tax rate
        Given the site has a tax rate "VAT 20" with "20%" rate
        And the site has a tax rate "VAT 10" with "10%" rate
        When I open the CoreShop tax rates panel
        And I delete "VAT 20" in the CoreShop tax rates panel
        Then the CoreShop tax rates panel should not list "VAT 20"
        And the CoreShop tax rates panel should list "VAT 10"
        And there should be no stored tax rate "VAT 20"
        And there should be a stored tax rate "VAT 10"
