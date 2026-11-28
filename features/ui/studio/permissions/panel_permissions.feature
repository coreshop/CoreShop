@ui_studio @permissions
Feature: CoreShop panels opened without the navigation follow the permissions
    In order to keep data away from users who must not see it
    As an administrator
    I want a panel to show nothing a user may not see, however it has been opened

    # "Without the navigation" is the way a link or a restored layout opens a widget: through
    # Studio's widget manager, which does not ask for permissions itself.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a zone "Europe"
        And the site has a product "T-Shirt" priced at 2000
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I add the product "T-Shirt" x 2 to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I create an order from my cart

    Scenario: The detail of an order shows an error instead of the order without the permission
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_list"
        And I am logged in to Pimcore Studio as "clerk"
        When I open the order "1" without the navigation
        Then Studio should show an error instead of the sale

    Scenario: The detail of an order shows the order with the permission
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_detail"
        And I am logged in to Pimcore Studio as "clerk"
        When I open the order "1" without the navigation
        Then the opened sale should be the order "1"

    # The entity list reads `coreshop/countries/list`, which needs the permission for countries
    # (see api_permissions.feature).
    Scenario: The countries panel lists nothing without the permission
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_zone"
        And I am logged in to Pimcore Studio as "clerk"
        When I open the CoreShop countries panel without the navigation
        Then the CoreShop countries panel should not list "Austria"

    Scenario: A panel the user may no longer see is not restored after a reload
        Given there is a Pimcore Studio user "clerk" with the permissions "coreshop_permission_country, coreshop_permission_zone"
        And I am logged in to Pimcore Studio as "clerk"
        When I open the CoreShop countries panel
        And I open the CoreShop zones panel
        And the Pimcore Studio user "clerk" no longer has the permission "coreshop_permission_country"
        And I reload Pimcore Studio
        Then Studio should show the tabs "Zones"
        And the CoreShop zones panel should list "Europe"
