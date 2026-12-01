@ui_studio @object_product
Feature: Editing the units of a product in the object editor of Pimcore Studio
    In order to sell a product by the piece and by the carton
    As an administrator
    I want to define the units of a product and their prices in the data object editor

    Background:
        Given the site operates on a store in "Austria"
        And the site has a product-unit "Piece"
        And the site has a product-unit "Carton"
        And the site has a product-unit "Palette"
        And the site has a product "Shoe" priced at 1000 for store "Austria"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: A product without units offers every unit as the default unit
        When I open the product "Shoe" in the object editor
        Then "defaultUnit" of the object field "unitDefinitions" should be ""
        And "defaultUnit" of the object field "unitDefinitions" should offer "Piece"
        And "defaultUnit" of the object field "unitDefinitions" should offer "Carton"
        And "defaultUnit" of the object field "unitDefinitions" should offer "Palette"
        And "additionalUnits" of the object field "unitDefinitions" should have 0 rows
        And the store "Austria" should list no unit prices

    Scenario: Choosing the default unit
        When I open the product "Shoe" in the object editor
        And I set "defaultUnit" of the object field "unitDefinitions" to "Piece"
        And I set "defaultUnitPrecision" of the object field "unitDefinitions" to "2"
        And I save and publish the object
        Then the stored product "Shoe" should have the default unit "Piece" with a precision of 2
        And the stored product "Shoe" should have no additional units
        When I reload the object
        Then "defaultUnit" of the object field "unitDefinitions" should be "Piece"
        And "defaultUnitPrecision" of the object field "unitDefinitions" should be "2"

    Scenario: The default unit cannot be changed once it has been saved
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        When I open the product "Shoe" in the object editor
        Then "defaultUnit" of the object field "unitDefinitions" should be "Piece"
        And "defaultUnit" of the object field "unitDefinitions" should be read-only

    Scenario: The stored units of a product are shown
        Given the product "Shoe" has the default unit "Piece" with a precision of 1
        And the product "Shoe" has the additional unit "Carton" with a conversion rate of 12 and a precision of 2
        And the product "Shoe" has the additional unit "Palette" with a conversion rate of 480.5 and a precision of 0
        When I open the product "Shoe" in the object editor
        Then "defaultUnit" of the object field "unitDefinitions" should be "Piece"
        And "defaultUnitPrecision" of the object field "unitDefinitions" should be "1"
        And "additionalUnits" of the object field "unitDefinitions" should have 2 rows
        And "additionalUnits[1].unit" of the object field "unitDefinitions" should be "Carton"
        And "additionalUnits[1].conversionRate" of the object field "unitDefinitions" should be "12"
        And "additionalUnits[1].precision" of the object field "unitDefinitions" should be "2"
        And "additionalUnits[1].unit" of the object field "unitDefinitions" should be read-only
        And "additionalUnits[2].unit" of the object field "unitDefinitions" should be "Palette"
        And "additionalUnits[2].conversionRate" of the object field "unitDefinitions" should be "480.5"
        And "additionalUnits[2].precision" of the object field "unitDefinitions" should be "0"

    Scenario: Adding an additional unit
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        When I open the product "Shoe" in the object editor
        And I add a row to "additionalUnits" of the object field "unitDefinitions"
        And I set "additionalUnits[1].unit" of the object field "unitDefinitions" to "Carton"
        And I set "additionalUnits[1].conversionRate" of the object field "unitDefinitions" to "12"
        And I set "additionalUnits[1].precision" of the object field "unitDefinitions" to "2"
        And I save and publish the object
        Then the stored product "Shoe" should have the default unit "Piece" with a precision of 0
        And the stored product "Shoe" should have the additional unit "Carton" with a conversion rate of "12" and a precision of 2
        When I reload the object
        Then "additionalUnits" of the object field "unitDefinitions" should have 1 row
        And "additionalUnits[1].unit" of the object field "unitDefinitions" should be "Carton"
        And "additionalUnits[1].conversionRate" of the object field "unitDefinitions" should be "12"
        And "additionalUnits[1].precision" of the object field "unitDefinitions" should be "2"

    Scenario: Choosing the default unit and an additional unit in one go
        When I open the product "Shoe" in the object editor
        And I set "defaultUnit" of the object field "unitDefinitions" to "Piece"
        And I add a row to "additionalUnits" of the object field "unitDefinitions"
        And I set "additionalUnits[1].unit" of the object field "unitDefinitions" to "Palette"
        And I set "additionalUnits[1].conversionRate" of the object field "unitDefinitions" to "100.25"
        And I save and publish the object
        Then the stored product "Shoe" should have the default unit "Piece" with a precision of 0
        And the stored product "Shoe" should have the additional unit "Palette" with a conversion rate of "100.25" and a precision of 0

    Scenario: A unit can only be used once
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        And the product "Shoe" has the additional unit "Carton" with a conversion rate of 12 and a precision of 0
        When I open the product "Shoe" in the object editor
        And I add a row to "additionalUnits" of the object field "unitDefinitions"
        Then "additionalUnits[2].unit" of the object field "unitDefinitions" should offer "Palette"
        And "additionalUnits[2].unit" of the object field "unitDefinitions" should not offer "Piece"
        And "additionalUnits[2].unit" of the object field "unitDefinitions" should not offer "Carton"

    Scenario: Changing the conversion rate and the precision of an additional unit
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        And the product "Shoe" has the additional unit "Carton" with a conversion rate of 12 and a precision of 0
        When I open the product "Shoe" in the object editor
        And I set "additionalUnits[1].conversionRate" of the object field "unitDefinitions" to "24"
        And I set "additionalUnits[1].precision" of the object field "unitDefinitions" to "3"
        And I save and publish the object
        Then the stored product "Shoe" should have the additional unit "Carton" with a conversion rate of "24" and a precision of 3
        When I reload the object
        Then "additionalUnits[1].conversionRate" of the object field "unitDefinitions" should be "24"
        And "additionalUnits[1].precision" of the object field "unitDefinitions" should be "3"

    Scenario: Removing an additional unit
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        And the product "Shoe" has the additional unit "Carton" with a conversion rate of 12 and a precision of 0
        And the product "Shoe" has the additional unit "Palette" with a conversion rate of 480 and a precision of 0
        When I open the product "Shoe" in the object editor
        And I remove row 1 from "additionalUnits" of the object field "unitDefinitions"
        Then "additionalUnits" of the object field "unitDefinitions" should have 1 row
        When I save and publish the object
        Then the stored product "Shoe" should have the additional units "Palette"
        When I reload the object
        Then "additionalUnits" of the object field "unitDefinitions" should have 1 row
        And "additionalUnits[1].unit" of the object field "unitDefinitions" should be "Palette"

    Scenario: The store values list a price for every additional unit
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        And the product "Shoe" has the additional unit "Carton" with a conversion rate of 12 and a precision of 0 priced at 11000 for store "Austria"
        And the product "Shoe" has the additional unit "Palette" with a conversion rate of 480 and a precision of 0
        When I open the product "Shoe" in the object editor
        Then the store "Austria" should list prices for the units "Carton, Palette"
        And the unit "Carton" in the store "Austria" should have the conversion rate "12"
        And the price of the unit "Carton" in the store "Austria" should be "110.00"
        And the price of the unit "Palette" in the store "Austria" should be ""

    Scenario: Setting the price of an additional unit for a store
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        And the product "Shoe" has the additional unit "Carton" with a conversion rate of 12 and a precision of 0
        When I open the product "Shoe" in the object editor
        And I set the price of the unit "Carton" in the store "Austria" to "110.5"
        And I save and publish the object
        Then the stored product "Shoe" should have the price 11050 for the unit "Carton" in the store "Austria"
        And the stored product "Shoe" should have the price 1000 in the store "Austria"
        When I reload the object
        Then the price of the unit "Carton" in the store "Austria" should be "110.50"
        And the price of the store "Austria" should be "10.00"

    Scenario: Changing the price of an additional unit for a store
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        And the product "Shoe" has the additional unit "Carton" with a conversion rate of 12 and a precision of 0 priced at 11000 for store "Austria"
        When I open the product "Shoe" in the object editor
        And I set the price of the unit "Carton" in the store "Austria" to "99.99"
        And I save and publish the object
        Then the stored product "Shoe" should have the price 9999 for the unit "Carton" in the store "Austria"

    Scenario: A unit added in the editor gets its price field after saving
        Given the product "Shoe" has the default unit "Piece" with a precision of 0
        When I open the product "Shoe" in the object editor
        And I add a row to "additionalUnits" of the object field "unitDefinitions"
        And I set "additionalUnits[1].unit" of the object field "unitDefinitions" to "Carton"
        Then the store "Austria" should list prices for the units "Carton"
        When I save and publish the object
        And I reload the object
        And I set the price of the unit "Carton" in the store "Austria" to "50"
        And I save and publish the object
        Then the stored product "Shoe" should have the price 5000 for the unit "Carton" in the store "Austria"
