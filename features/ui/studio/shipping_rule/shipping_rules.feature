@ui_studio @shipping_rule
Feature: Managing shipping rules in Pimcore Studio
    In order to calculate shipping costs
    As an administrator
    I want to create, edit and delete shipping rules in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a shipping rule
        When I open the CoreShop shipping rules panel
        And I create "Parcel" in the CoreShop shipping rules panel
        Then the CoreShop shipping rules panel should have "Parcel" opened
        And the CoreShop shipping rules panel should list "Parcel"
        And the "name" field should be "Parcel"
        And the opened rule should have no conditions
        And the opened rule should have no actions
        And there should be a stored shipping rule "Parcel"

    Scenario: A shipping rule needs a name
        When I open the CoreShop shipping rules panel
        And I try to create an entry without a name in the CoreShop shipping rules panel
        Then the dialog should tell me "Name is required"

    Scenario: Editing the settings of a shipping rule
        Given adding a shipping rule named "Parcel"
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        And I set the "name" field to "Heavy Parcel"
        And I switch on the "active" field
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "Heavy Parcel"
        And the "active" field should be switched on
        And the CoreShop shipping rules panel should list "Heavy Parcel"
        And the stored shipping rule "Heavy Parcel" should have:
            | active | true |

    Scenario: Seeing the configuration of an existing shipping rule
        Given the site has a zone "Europe"
        And adding a shipping rule named "Parcel"
        And the shipping rule is active
        And the shipping rule has a condition postcode with "4600,4020"
        And the shipping rule has a condition weight from "1" to "30"
        And the shipping rule has a condition dimension with 10x20x30
        And the shipping rule has a condition zones with zone "Europe"
        And the shipping rule has a action additional-percent of 10%
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        Then the "active" field should be switched on
        And the opened rule should have the conditions "postcodes, weight, dimension, zones"
        And condition 1 should be configured with:
            | postcodes | 4600,4020 |
            | exclusion | off       |
        And condition 2 should be configured with:
            | minWeight | 1  |
            | maxWeight | 30 |
        And condition 3 should be configured with:
            | width  | 10 |
            | height | 20 |
            | depth  | 30 |
        And condition 4 should be configured with:
            | zones | Europe |
        And the opened rule should have the actions "additionPercent"
        And action 1 should be configured with:
            | percent | 10 |

    Scenario: Adding conditions and actions to a shipping rule
        Given the site has a currency "Swiss Franc" with iso "CHF"
        And the site has a country "Switzerland" with currency "CHF"
        And adding a shipping rule named "Parcel"
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        And I add the condition "postcodes"
        And I configure condition 1 with:
            | postcodes | 80*,81* |
            | exclusion | on      |
        And I add the condition "weight"
        And I configure condition 2 with:
            | minWeight | 0.5 |
            | maxWeight | 31  |
        And I add the condition "dimension"
        And I configure condition 3 with:
            | height | 40 |
            | width  | 50 |
            | depth  | 60 |
        And I add the condition "countries"
        And I configure condition 4 with:
            | countries | Austria, Switzerland |
        And I add the action "additionPercent"
        And I configure action 1 with:
            | percent | 12 |
        And I add the action "discountPercent"
        And I configure action 2 with:
            | percent | 3 |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "postcodes, weight, dimension, countries"
        And condition 1 should be configured with:
            | postcodes | 80*,81* |
            | exclusion | on      |
        And condition 2 should be configured with:
            | minWeight | 0.5 |
            | maxWeight | 31  |
        And condition 3 should be configured with:
            | height | 40 |
            | width  | 50 |
            | depth  | 60 |
        And condition 4 should be configured with:
            | countries | Austria, Switzerland |
        And the opened rule should have the actions "additionPercent, discountPercent"
        And action 1 should be configured with:
            | percent | 12 |
        And action 2 should be configured with:
            | percent | 3 |
        And condition 1 of the stored shipping rule "Parcel" should be configured with:
            | postcodes | 80*,81* |
            | exclusion | true    |
        And condition 2 of the stored shipping rule "Parcel" should be configured with:
            | minWeight | 0.5 |
            | maxWeight | 31  |
        And condition 3 of the stored shipping rule "Parcel" should be configured with:
            | height | 40 |
            | width  | 50 |
            | depth  | 60 |
        And condition 4 of the stored shipping rule "Parcel" should be configured with:
            | countries | Austria, Switzerland |
        And action 1 of the stored shipping rule "Parcel" should be configured with:
            | percent | 12 |
        And action 2 of the stored shipping rule "Parcel" should be configured with:
            | percent | 3 |

    Scenario: Building a shipping rule on another shipping rule
        Given adding a shipping rule named "Base Rule"
        And adding a shipping rule named "Parcel"
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        And I add the condition "shippingRule"
        And I configure condition 1 with:
            | shippingRule | Base Rule |
        And I add the action "shippingRule"
        And I configure action 1 with:
            | shippingRule | Base Rule |
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | shippingRule | Base Rule |
        And action 1 should be configured with:
            | shippingRule | Base Rule |
        And condition 1 of the stored shipping rule "Parcel" should be configured with:
            | shippingRule | Base Rule |
        And action 1 of the stored shipping rule "Parcel" should be configured with:
            | shippingRule | Base Rule |

    Scenario: Combining conditions of a shipping rule in a nested condition
        Given the site has a zone "Europe"
        And adding a shipping rule named "Parcel"
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        And I add the condition "nested"
        And I configure condition 1 with:
            | operator | OR - At least one condition must match |
        And I add the condition "zones" to condition 1
        And I configure condition 1 of condition 1 with:
            | zones | Europe |
        And I add the condition "guest" to condition 1
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | operator | OR - At least one condition must match |
        And condition 1 should have the conditions "zones, guest"
        And condition 1 of condition 1 should be configured with:
            | zones | Europe |
        And condition 1 of the stored shipping rule "Parcel" should be configured with:
            | operator | or |
        And condition 1 of the stored shipping rule "Parcel" should have the conditions "zones, guest"
        And condition 1 of condition 1 of the stored shipping rule "Parcel" should be configured with:
            | zones | Europe |

    Scenario: Shipping prices are stored in the smallest unit of the currency
        Given adding a shipping rule named "Parcel"
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        And I add the condition "amount"
        And I configure condition 1 with:
            | minAmount | 50  |
            | maxAmount | 200 |
            | gross     | on  |
            | useTotal  | on  |
        And I add the action "price"
        And I configure action 1 with:
            | price    | 4.9  |
            | currency | EURO |
        And I add the action "additionAmount"
        And I configure action 2 with:
            | amount   | 2    |
            | currency | EURO |
        And I add the action "discountAmount"
        And I configure action 3 with:
            | amount   | 1    |
            | currency | EURO |
        And I save the opened entry
        Then condition 1 of the stored shipping rule "Parcel" should be configured with:
            | minAmount | 5000  |
            | maxAmount | 20000 |
            | gross     | true  |
            | useTotal  | true  |
        And action 1 of the stored shipping rule "Parcel" should be configured with:
            | price    | 490  |
            | currency | EURO |
        And action 2 of the stored shipping rule "Parcel" should be configured with:
            | amount   | 200  |
            | currency | EURO |
        And action 3 of the stored shipping rule "Parcel" should be configured with:
            | amount   | 100  |
            | currency | EURO |

    Scenario: Shipping prices are shown the way they have been entered
        Given adding a shipping rule named "Parcel"
        And the shipping rule has a action price of 5 in currency "EUR"
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        Then action 1 should be configured with:
            | price    | 5    |
            | currency | EURO |

    Scenario: Saving a shipping rule again does not change its amounts
        Given adding a shipping rule named "Parcel"
        And the shipping rule has a condition amount from "150" to "1000"
        And the shipping rule has a action price of 150 in currency "EUR"
        Then condition 1 of the stored shipping rule "Parcel" should be configured with:
            | minAmount | 15000  |
            | maxAmount | 100000 |
        And action 1 of the stored shipping rule "Parcel" should be configured with:
            | price | 15000 |
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        Then condition 1 should be configured with:
            | minAmount | 150  |
            | maxAmount | 1000 |
        And action 1 should be configured with:
            | price    | 150  |
            | currency | EURO |
        When I open the "settings" tab of the form
        And I set the "name" field to "Big Parcel"
        And I save the opened entry
        Then condition 1 of the stored shipping rule "Big Parcel" should be configured with:
            | minAmount | 15000  |
            | maxAmount | 100000 |
        And action 1 of the stored shipping rule "Big Parcel" should be configured with:
            | price    | 15000 |
            | currency | EURO  |
        When I reload the opened entry
        And I open the "settings" tab of the form
        And I set the "name" field to "Huge Parcel"
        And I save the opened entry
        Then condition 1 of the stored shipping rule "Huge Parcel" should be configured with:
            | minAmount | 15000  |
            | maxAmount | 100000 |
        And action 1 of the stored shipping rule "Huge Parcel" should be configured with:
            | price | 15000 |
        When I reload the opened entry
        Then condition 1 should be configured with:
            | minAmount | 150  |
            | maxAmount | 1000 |
        And action 1 should be configured with:
            | price | 150 |

    Scenario: Deleting a shipping rule
        Given adding a shipping rule named "Parcel"
        When I open the CoreShop shipping rules panel
        And I open "Parcel" in the CoreShop shipping rules panel
        And I delete "Parcel" in the CoreShop shipping rules panel
        Then the CoreShop shipping rules panel should not list "Parcel"
        And the CoreShop shipping rules panel should not have "Parcel" opened
        And there should be no stored shipping rule "Parcel"
