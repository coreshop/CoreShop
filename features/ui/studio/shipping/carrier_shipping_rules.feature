@ui_studio @shipping
Feature: Assigning shipping rules to carriers in Pimcore Studio
    In order to calculate what a carrier charges
    As an administrator
    I want to assign shipping rules to a carrier in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a carrier "Post"
        And adding a shipping rule named "Parcel"
        And adding a shipping rule named "Heavy Parcel"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Assigning shipping rules to a carrier
        When I open the CoreShop carriers panel
        And I open "Post" in the CoreShop carriers panel
        And I open the "rules" tab of the form
        Then the "shippingRules" field should have 0 rows
        When I add a row to the "shippingRules" field
        And I select "Parcel" in the "shippingRules[1].shippingRule" field
        And I set the "shippingRules[1].priority" field to "10"
        And I add a row to the "shippingRules" field
        And I select "Heavy Parcel" in the "shippingRules[2].shippingRule" field
        And I set the "shippingRules[2].priority" field to "20"
        And I switch on the "shippingRules[2].stopPropagation" field
        And I save the opened entry
        And I reload the opened entry
        And I open the "rules" tab of the form
        Then the "shippingRules" field should have 2 rows
        And the "shippingRules[1].shippingRule" field should be "Parcel"
        And the "shippingRules[1].priority" field should be "10"
        And the "shippingRules[1].stopPropagation" field should be switched off
        And the "shippingRules[2].shippingRule" field should be "Heavy Parcel"
        And the "shippingRules[2].priority" field should be "20"
        And the "shippingRules[2].stopPropagation" field should be switched on
        And the stored carrier "Post" should have:
            | shippingRules[0].shippingRule.name | Parcel       |
            | shippingRules[0].priority          | 10           |
            | shippingRules[0].stopPropagation   | false        |
            | shippingRules[1].shippingRule.name | Heavy Parcel |
            | shippingRules[1].priority          | 20           |
            | shippingRules[1].stopPropagation   | true         |

    Scenario: Only one shipping rule of a carrier can stop the propagation
        When I open the CoreShop carriers panel
        And I open "Post" in the CoreShop carriers panel
        And I open the "rules" tab of the form
        And I add a row to the "shippingRules" field
        And I select "Parcel" in the "shippingRules[1].shippingRule" field
        And I switch on the "shippingRules[1].stopPropagation" field
        And I add a row to the "shippingRules" field
        And I select "Heavy Parcel" in the "shippingRules[2].shippingRule" field
        And I switch on the "shippingRules[2].stopPropagation" field
        Then the "shippingRules[1].stopPropagation" field should be switched off
        And the "shippingRules[2].stopPropagation" field should be switched on

    Scenario: Seeing and removing the shipping rules of a carrier
        Given the shipping rule "Parcel" belongs to carrier "Post"
        And the shipping rule "Heavy Parcel" belongs to carrier "Post"
        When I open the CoreShop carriers panel
        And I open "Post" in the CoreShop carriers panel
        And I open the "rules" tab of the form
        Then the "shippingRules" field should have 2 rows
        And the "shippingRules[1].shippingRule" field should be "Parcel"
        And the "shippingRules[2].shippingRule" field should be "Heavy Parcel"
        When I remove row 1 from the "shippingRules" field
        And I save the opened entry
        And I reload the opened entry
        And I open the "rules" tab of the form
        Then the "shippingRules" field should have 1 row
        And the "shippingRules[1].shippingRule" field should be "Heavy Parcel"
        And the stored carrier "Post" should have:
            | shippingRules[0].shippingRule.name | Heavy Parcel |
