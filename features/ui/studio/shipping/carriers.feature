@ui_studio @shipping
Feature: Managing carriers in Pimcore Studio
    In order to ship orders
    As an administrator
    I want to create, edit and delete carriers in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a currency "Swiss Franc" with iso "CHF"
        And the site has a country "Germany" with currency "CHF"
        And the site has a store "Outlet" with country "Germany" and currency "CHF"
        And the site has a tax rule group "Standard"
        And the site has a tax rule group "Reduced"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a carrier
        When I open the CoreShop carriers panel
        And I create "post" in the CoreShop carriers panel
        Then the CoreShop carriers panel should have "post" opened
        And the CoreShop carriers panel should list "post"
        And the "identifier" field should be "post"
        And there should be a stored carrier "post"

    Scenario: A carrier needs an identifier
        When I open the CoreShop carriers panel
        And I try to create an entry without a name in the CoreShop carriers panel
        Then the dialog should tell me "Identifier is required"

    Scenario: Seeing the data of an existing carrier
        Given the site has a carrier "Post"
        And the carrier "Post" has tax rule group "Standard"
        When I open the CoreShop carriers panel
        And I open "Post" in the CoreShop carriers panel
        Then the "identifier" field should be "Post"
        And the "title" field should be "Post"
        And the "stores" field should be "Outlet"
        And the "taxRule" field should be "Standard"
        And the "taxCalculationStrategy" field should be "taxRule"
        And the "hideFromCheckout" field should be switched off

    Scenario: Editing a carrier
        Given the site has a carrier "Post"
        And the carrier "Post" has tax rule group "Standard"
        When I open the CoreShop carriers panel
        And I open "Post" in the CoreShop carriers panel
        And I set the "title" field to "Austrian Post"
        And I set the "description" field to "Delivery within 2 working days"
        And I set the "trackingUrl" field to "https://example.com/track/%s"
        And I switch on the "hideFromCheckout" field
        And I select "Reduced" in the "taxRule" field
        And I select "cartItems" in the "taxCalculationStrategy" field
        And I select "Austria" in the "stores" field
        And I save the opened entry
        And I reload the opened entry
        Then the "title" field should be "Austrian Post"
        And the "description" field should be "Delivery within 2 working days"
        And the "trackingUrl" field should be "https://example.com/track/%s"
        And the "hideFromCheckout" field should be switched on
        And the "taxRule" field should be "Reduced"
        And the "taxCalculationStrategy" field should be "cartItems"
        And the "stores" field should be "Austria, Outlet"
        And the stored carrier "Post" should have:
            | translations[en].title       | Austrian Post                  |
            | translations[en].description | Delivery within 2 working days |
            | trackingUrl                  | https://example.com/track/%s   |
            | hideFromCheckout             | true                           |
            | taxRule.name                 | Reduced                        |
            | taxCalculationStrategy       | cartItems                      |
            | stores                       | Austria, Outlet                |

    Scenario: Translating a carrier
        Given the site has a carrier "Post"
        And the carrier "Post" has tax rule group "Standard"
        When I open the CoreShop carriers panel
        And I open "Post" in the CoreShop carriers panel
        And I switch the editing language to "de"
        And I set the "title" field to "Österreichische Post"
        And I save the opened entry
        Then the stored carrier "Post" should have:
            | translations[en].title | Post                 |
            | translations[de].title | Österreichische Post |

    Scenario: Deleting a carrier
        Given the site has a carrier "Post"
        And the site has a carrier "Courier"
        When I open the CoreShop carriers panel
        And I delete "Post" in the CoreShop carriers panel
        Then the CoreShop carriers panel should not list "Post"
        And the CoreShop carriers panel should list "Courier"
        And there should be no stored carrier "Post"
        And there should be a stored carrier "Courier"
