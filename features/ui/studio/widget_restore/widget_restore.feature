@ui_studio @widget_restore
Feature: Studio restores the CoreShop widgets after a reload
    In order to continue where I stopped
    As an administrator
    I want Studio to bring back my open CoreShop widgets after the page has been loaded again

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a zone "Europe"
        And the site has a product "Shoe" with key "shoe"
        And the product is priced at 2000 for store "Austria"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I add the product "Shoe" x 2 to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I create an order from my cart
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The detail of an order and a product are restored and work
        When I open the order "1" without the navigation
        And I open the product "Shoe" in the object editor
        When I reload Pimcore Studio
        Then Studio should show the tabs "Order 1, shoe"
        When I switch to the tab "Order 1"
        Then the opened sale should be the order "1"
        When I switch to the tab "shoe"
        Then the price of the store "Austria" should be "20.00"

    Scenario: The CoreShop panels are restored and work
        When I open the CoreShop zones panel
        And I open the CoreShop countries panel
        And I open the CoreShop settings panel
        And I open the product "Shoe" in the object editor
        And I reload Pimcore Studio
        Then Studio should show the tabs "Zones, Countries, Settings, shoe"
        When I switch to the tab "Zones"
        Then the CoreShop zones panel should list "Europe"
        When I switch to the tab "Countries"
        Then the CoreShop countries panel should list "Austria"
        When I switch to the tab "Settings"
        Then the settings should list the stores "Austria"

    # The stored layout holds only a tab that cannot be restored any more (its product is gone),
    # and Studio is loaded with the deep link of another object: the tab of the deep link stays.
    Scenario: The tab of a deep link stays when no stored tab can be restored
        Given the site has a product "Shirt" with key "shirt"
        And the site has a product "Pants" with key "pants"
        When I open the product "Pants" in the object editor
        And the product "Pants" has been deleted
        And I reload Pimcore Studio with the deep link of the object "/shirt"
        Then Studio should show the tabs "shirt"
