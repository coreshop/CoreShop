@ui_studio @localization
Feature: Managing countries in Pimcore Studio
    In order to sell into the countries I ship to
    As an administrator
    I want to create, edit and delete countries in Pimcore Studio

    Background:
        Given the site has a currency "Euro" with iso "EUR"
        And the site has a currency "Swiss Franc" with iso "CHF"
        And the site has a zone "Europe"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a country
        When I open the CoreShop countries panel
        And I create "Atlantis" in the CoreShop countries panel
        Then the CoreShop countries panel should have "Atlantis" opened
        And the CoreShop countries panel should list "Atlantis"
        And the "name" field should be "Atlantis"
        And the "active" field should be switched off
        And there should be a country "Atlantis"

    Scenario: A country needs a name
        When I open the CoreShop countries panel
        And I try to create an entry without a name in the CoreShop countries panel
        Then the dialog should tell me "Name is required"
        When I cancel the dialog
        Then the CoreShop countries panel should not list "Atlantis"

    Scenario: Seeing the data of an existing country
        Given the site has a country "Austria" with currency "EUR"
        And the country "Austria" is in zone "Europe"
        When I open the CoreShop countries panel
        Then the CoreShop countries panel should list "Austria" in the group "Europe"
        When I open "Austria" in the CoreShop countries panel
        Then the CoreShop countries panel should have "Austria" opened
        And the "name" field should be "Austria"
        And the "active" field should be switched on
        And the "zone" field should be "Europe"
        And the "zone" field should offer "Europe"
        And the "zone" field should not offer "Asia"
        And the "currency" field should be "Euro"
        And the "currency" field should offer "Swiss Franc"

    Scenario: Editing a country
        Given the site has a country "Austria" with currency "EUR"
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "isoCode" field to "AT"
        And I switch off the "active" field
        And I select "Europe" in the "zone" field
        And I select "Swiss Franc" in the "currency" field
        And I set the "addressFormat" field to "{{ street }} {{ postcode }}"
        And I add the tag "Mr" to the "salutations" field
        And I add the tag "Mrs" to the "salutations" field
        Then the opened entry should have unsaved changes
        When I save the opened entry
        And I reload the opened entry
        Then the "isoCode" field should be "AT"
        And the "active" field should be switched off
        And the "zone" field should be "Europe"
        And the "currency" field should be "Swiss Franc"
        And the "addressFormat" field should be "{{ street }} {{ postcode }}"
        And the "salutations" field should be "Mr, Mrs"
        And the CoreShop countries panel should list "Austria" in the group "Europe"
        And the stored country "Austria" should have:
            | isoCode          | AT                          |
            | active           | false                       |
            | zone.name        | Europe                      |
            | currency.isoCode | CHF                         |
            | addressFormat    | {{ street }} {{ postcode }} |
            | salutations      | Mr, Mrs                     |

    Scenario: Translating the name of a country
        Given the site has a country "Austria" with currency "EUR"
        And the country "Austria" is in zone "Europe"
        And the countries "Austria" address format is "{{ street }}"
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I switch the editing language to "de"
        And I set the "name" field to "Österreich"
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "Österreich"
        When I switch the editing language to "en"
        Then the "name" field should be "Austria"
        And the stored country "Austria" should have:
            | translations[en].name | Austria    |
            | translations[de].name | Österreich |

    Scenario: Renaming a country
        Given the site has a country "Austria" with currency "EUR"
        And the country "Austria" is in zone "Europe"
        And the countries "Austria" address format is "{{ street }}"
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "name" field to "Republic of Austria"
        And I save the opened entry
        Then the CoreShop countries panel should list "Republic of Austria"
        And the CoreShop countries panel should not list "Austria"
        And there should be a stored country "Republic of Austria"
        And there should be no stored country "Austria"

    Scenario: A country cannot be saved without an address format
        Given the site has a country "Austria" with currency "EUR"
        And the country "Austria" is in zone "Europe"
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "isoCode" field to "AT"
        And I try to save the opened entry
        Then the opened entry should not have been saved
        And I should see the error "addressFormat: This value should not be blank."
        And the stored country "Austria" should have:
            | isoCode | Au |

    Scenario: A zone created in the meantime can be assigned to a country
        Given the site has a country "Austria" with currency "EUR"
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        Then the "zone" field should offer "Europe"
        When I open the CoreShop zones panel
        And I create "Asia" in the CoreShop zones panel
        And I open the CoreShop countries panel
        And I reload the opened entry
        Then the "zone" field should offer "Asia"

    Scenario: Deleting a country
        Given the site has a country "Austria" with currency "EUR"
        And the site has a country "Germany" with currency "EUR"
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I delete "Austria" in the CoreShop countries panel
        Then the CoreShop countries panel should not list "Austria"
        And the CoreShop countries panel should not have "Austria" opened
        And the CoreShop countries panel should list "Germany"
        And there should be no stored country "Austria"
        And there should be a stored country "Germany"
