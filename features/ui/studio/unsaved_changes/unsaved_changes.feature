@ui_studio @unsaved_changes
Feature: Unsaved changes are not lost by accident
    In order not to lose my work
    As an administrator
    I want Studio to keep unsaved changes until I decide to throw them away

    Background:
        Given the site operates on a store in "Austria"
        And the site has a country "Germany" with currency "EUR"
        And the site has a product "Shoe" with key "shoe"
        And the product is priced at 2000 for store "Austria"
        And adding a cart price rule named "Summer Sale"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Closing an entry with unsaved changes asks first, and keeping them keeps the edit
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "isoCode" field to "XX"
        Then the opened entry should have unsaved changes
        When I try to close "Austria" in the CoreShop countries panel
        Then I should be asked whether to discard the changes
        When I keep the changes
        Then the CoreShop countries panel should have "Austria" opened
        And the "isoCode" field should be "XX"
        And the opened entry should have unsaved changes

    Scenario: Discarding the changes closes the entry without saving
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "isoCode" field to "XX"
        And I try to close "Austria" in the CoreShop countries panel
        And I discard the changes
        Then the CoreShop countries panel should not have "Austria" opened
        And the stored country "Austria" should have:
            | isoCode | AT |
        When I open "Austria" in the CoreShop countries panel
        Then the "isoCode" field should be "AT"
        And the opened entry should have no unsaved changes

    Scenario: Closing an entry without changes does not ask
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I try to close "Austria" in the CoreShop countries panel
        Then the CoreShop countries panel should not have "Austria" opened

    Scenario: Reloading an entry with unsaved changes asks first
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "isoCode" field to "XX"
        And I try to reload the opened entry
        Then I should be asked whether to discard the changes
        When I keep the changes
        Then the "isoCode" field should be "XX"
        And the opened entry should have unsaved changes
        When I try to reload the opened entry
        And I discard the changes
        Then the "isoCode" field should be "AT"
        And the opened entry should have no unsaved changes

    Scenario: Switching between opened entries keeps their unsaved changes
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "isoCode" field to "XX"
        And I open "Germany" in the CoreShop countries panel
        And I set the "isoCode" field to "YY"
        And I switch to "Austria" in the CoreShop countries panel
        Then the "isoCode" field should be "XX"
        And the opened entry should have unsaved changes
        When I switch to "Germany" in the CoreShop countries panel
        Then the "isoCode" field should be "YY"
        And the opened entry should have unsaved changes
        And the stored country "Austria" should have:
            | isoCode | AT |
        And the stored country "Germany" should have:
            | isoCode | Ge |

    Scenario: Changing the layout keeps the unsaved changes of a panel
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "isoCode" field to "XX"
        And I open the CoreShop zones panel
        And I move the CoreShop zones panel to the right
        And I try to close the tab "Zones"
        Then the CoreShop countries panel should have "Austria" opened
        And the "isoCode" field should be "XX"
        And the opened entry should have unsaved changes

    Scenario: A rule with unsaved conditions asks before it is closed
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "amount"
        Then the opened entry should have unsaved changes
        When I try to close "Summer Sale" in the CoreShop cart price rules panel
        Then I should be asked whether to discard the changes
        When I keep the changes
        Then the opened rule should have the conditions "amount"
        When I try to close "Summer Sale" in the CoreShop cart price rules panel
        And I discard the changes
        Then the CoreShop cart price rules panel should not have "Summer Sale" opened
        And the stored cart price rule "Summer Sale" should have no conditions

    Scenario: Closing a panel with unsaved changes asks first
        When I open the CoreShop countries panel
        And I open "Austria" in the CoreShop countries panel
        And I set the "isoCode" field to "XX"
        Then the tab "Countries" should be marked as modified
        When I try to close the tab "Countries"
        Then Studio should ask whether to close the tab
        When I cancel closing the tab
        Then the "isoCode" field should be "XX"

    Scenario: Changing a CoreShop field marks the object as modified, and closing it asks first
        When I open the product "Shoe" in the object editor
        And I set the price of the store "Austria" to "30"
        Then the tab "shoe" should be marked as modified
        When I try to close the tab "shoe"
        Then Studio should ask whether to close the tab
        When I cancel closing the tab
        Then the price of the store "Austria" should be "30.00"
        When I try to close the tab "shoe"
        And I confirm closing the tab
        Then Studio should show the tabs ""
        And the stored product "Shoe" should have the price 2000 in the store "Austria"

    Scenario: An object without changes is closed without asking
        When I open the product "Shoe" in the object editor
        Then the tab "shoe" should not be marked as modified
        When I try to close the tab "shoe"
        Then Studio should have closed the tab "shoe" without asking
