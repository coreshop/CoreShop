@ui_studio @drag_and_drop
Feature: Dropping entries onto the fields of another panel
    In order to fill a field without searching the option list
    As an administrator
    I want to drag an entry from one panel onto a field of another panel

    Background:
        Given the site has a currency "Euro" with iso "EUR"
        And the site has a currency "Swiss Franc" with iso "CHF"
        And the site has a zone "Europe"
        And the site has a zone "Asia"
        And the site has a country "Austria" with currency "EUR"
        And the country "Austria" is in zone "Europe"
        And the countries "Austria" address format is "{{ street }}"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Dropping a zone onto the zone of a country
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I open the CoreShop zones panel
        And I move the CoreShop zones panel to the right
        And I drag "Asia" from the CoreShop zones panel onto the "zone" field of the CoreShop countries panel
        Then the "zone" field should be "Asia"
        And the opened entry of the CoreShop countries panel should have unsaved changes
        When I save the opened entry of the CoreShop countries panel
        Then the stored country "Austria" should have:
            | zone.name | Asia |

    Scenario: Dropping a currency onto the currency of a country
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I open the CoreShop currencies panel
        And I move the CoreShop currencies panel to the right
        And I drag "Swiss Franc" from the CoreShop currencies panel onto the "currency" field of the CoreShop countries panel
        Then the "currency" field should be "Swiss Franc"
        When I save the opened entry of the CoreShop countries panel
        Then the stored country "Austria" should have:
            | currency.isoCode | CHF |
