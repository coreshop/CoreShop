@ui_studio @localization
Feature: Managing zones in Pimcore Studio
    In order to group the countries I ship to
    As an administrator
    I want to create, edit and delete zones in Pimcore Studio

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a zone
        When I open the CoreShop zones panel
        And I create "Europe" in the CoreShop zones panel
        Then the CoreShop zones panel should have "Europe" opened
        And the CoreShop zones panel should list "Europe"
        And the "name" field should be "Europe"
        And the "active" field should be switched off
        And the stored zone "Europe" should have:
            | active | false |

    Scenario: A zone needs a name
        When I open the CoreShop zones panel
        And I try to create an entry without a name in the CoreShop zones panel
        Then the dialog should tell me "Name is required"

    Scenario: Editing a zone
        Given the site has a zone "Europe"
        When I open the CoreShop zones panel
        And I open "Europe" in the CoreShop zones panel
        Then the "name" field should be "Europe"
        When I set the "name" field to "European Union"
        And I switch on the "active" field
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "European Union"
        And the "active" field should be switched on
        And the CoreShop zones panel should list "European Union"
        And the CoreShop zones panel should not list "Europe"
        And there should be no stored zone "Europe"
        And the stored zone "European Union" should have:
            | active | true |

    Scenario: A zone cannot be saved without a name
        Given the site has a zone "Europe"
        When I open the CoreShop zones panel
        And I open "Europe" in the CoreShop zones panel
        And I clear the "name" field
        Then the "name" field should show the error "Please enter Name"
        When I try to save the opened entry
        Then the opened entry should not have been saved
        And I should see the error "name: This value should not be blank."
        And there should be a stored zone "Europe"

    Scenario: Closing a zone with unsaved changes discards them
        Given the site has a zone "Europe"
        When I open the CoreShop zones panel
        And I open "Europe" in the CoreShop zones panel
        And I set the "name" field to "Asia"
        And I close "Europe" in the CoreShop zones panel
        Then the CoreShop zones panel should not have "Europe" opened
        When I open "Europe" in the CoreShop zones panel
        Then the "name" field should be "Europe"
        And there should be a stored zone "Europe"
        And there should be no stored zone "Asia"

    Scenario: Deleting a zone
        Given the site has a zone "Europe"
        And the site has a zone "Asia"
        When I open the CoreShop zones panel
        And I delete "Europe" in the CoreShop zones panel
        Then the CoreShop zones panel should not list "Europe"
        And the CoreShop zones panel should list "Asia"
        And there should be no stored zone "Europe"
        And there should be a stored zone "Asia"
