@ui_studio @localization
Feature: Managing states in Pimcore Studio
    In order to tax and ship by state
    As an administrator
    I want to create, edit and delete the states of a country in Pimcore Studio

    Background:
        Given the site has a currency "Euro" with iso "EUR"
        And the site has a country "Austria" with currency "EUR"
        And the site has a country "Germany" with currency "EUR"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a state
        When I open the CoreShop states panel
        And I create "Tyrol" in the CoreShop states panel
        Then the CoreShop states panel should have "Tyrol" opened
        And the CoreShop states panel should list "Tyrol"
        And the "name" field should be "Tyrol"
        And there should be a stored state "Tyrol"

    Scenario: A state needs a name
        When I open the CoreShop states panel
        And I try to create an entry without a name in the CoreShop states panel
        Then the dialog should tell me "Name is required"

    Scenario: Editing a state and assigning it to a country
        When I open the CoreShop states panel
        And I create "Tyrol" in the CoreShop states panel
        And I set the "isoCode" field to "AT-7"
        And I switch on the "active" field
        And I select "Austria" in the "country" field
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "Tyrol"
        And the "isoCode" field should be "AT-7"
        And the "active" field should be switched on
        And the "country" field should be "Austria"
        And the CoreShop states panel should list "Tyrol" in the group "Austria"
        And the stored state "Tyrol" should have:
            | isoCode      | AT-7    |
            | active       | true    |
            | country.name | Austria |

    Scenario: Moving a state to another country and translating it
        When I open the CoreShop states panel
        And I create "Bavaria" in the CoreShop states panel
        And I set the "isoCode" field to "DE-BY"
        And I select "Austria" in the "country" field
        And I save the opened entry
        And I select "Germany" in the "country" field
        And I switch the editing language to "de"
        And I set the "name" field to "Bayern"
        And I save the opened entry
        Then the CoreShop states panel should list "Bavaria" in the group "Germany"
        And the stored state "Bavaria" should have:
            | country.name          | Germany |
            | translations[en].name | Bavaria |
            | translations[de].name | Bayern  |

    Scenario: Deleting a state
        When I open the CoreShop states panel
        And I create "Tyrol" in the CoreShop states panel
        And I create "Salzburg" in the CoreShop states panel
        And I delete "Tyrol" in the CoreShop states panel
        Then the CoreShop states panel should not list "Tyrol"
        And the CoreShop states panel should not have "Tyrol" opened
        And the CoreShop states panel should list "Salzburg"
        And there should be no stored state "Tyrol"
        And there should be a stored state "Salzburg"
