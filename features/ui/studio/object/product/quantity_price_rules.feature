@ui_studio @object_product
Feature: Managing the quantity price rules of a product in the object editor of Pimcore Studio
    In order to grant discounts for larger quantities of a product
    As an administrator
    I want to manage the quantity price rules of a product in the data object editor

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a country "Germany" with currency "EUR"
        And the site has a product "Shoe" priced at 10000 for store "Austria"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: A product without quantity price rules
        When I open the product "Shoe" in the object editor
        Then the object editor should show no errors
        And the object field "quantityPriceRules" should list no price rules

    Scenario: A quantity price rule needs a name
        When I open the product "Shoe" in the object editor
        Then it should not be possible to add a price rule without a name to the object field "quantityPriceRules"
        And the object field "quantityPriceRules" should list no price rules

    Scenario: A new quantity price rule starts with one range
        When I open the product "Shoe" in the object editor
        And I add the price rule "Bulk" to the object field "quantityPriceRules"
        Then the "name" field should be "Bulk"
        And the "calculationBehaviour" field should be "Volume"
        And the "active" field should be switched on
        When I open the "ranges" tab of the form
        Then the "ranges" field should have 1 row
        And the "ranges[1].rangeStartingFrom" field should be "0"
        And the "ranges[1].pricingBehaviour" field should be "Percentage Decrease"

    Scenario: Adding a quantity price rule with ranges and a condition
        When I open the product "Shoe" in the object editor
        And I add the price rule "Bulk" to the object field "quantityPriceRules"
        And I set the "priority" field to "3"
        And I open the "ranges" tab of the form
        And I set the "ranges[1].rangeStartingFrom" field to "5"
        And I set the "ranges[1].percentage" field to "10"
        And I add a row to the "ranges" field
        And I set the "ranges[2].rangeStartingFrom" field to "20"
        And I select "Percentage Decrease" in the "ranges[2].pricingBehaviour" field
        And I set the "ranges[2].percentage" field to "25"
        And I switch on the "ranges[2].highlighted" field
        And I add the condition "countries"
        And I configure condition 1 with:
            | countries | Austria, Germany |
        And I save and publish the object
        Then the stored product "Shoe" should have the quantity price rules "Bulk"
        And the stored product quantity price rule "Bulk" should have:
            | active                      | true                |
            | priority                    | 3                   |
            | calculationBehaviour        | volume              |
            | ranges[0].rangeStartingFrom | 5                   |
            | ranges[0].pricingBehaviour  | percentage_decrease |
            | ranges[0].percentage        | 10                  |
            | ranges[0].highlighted       | false               |
            | ranges[1].rangeStartingFrom | 20                  |
            | ranges[1].pricingBehaviour  | percentage_decrease |
            | ranges[1].percentage        | 25                  |
            | ranges[1].highlighted       | true                |
        And the stored product quantity price rule "Bulk" should have the conditions "countries"
        And condition 1 of the stored product quantity price rule "Bulk" should be configured with:
            | countries | Austria, Germany |
        When I reload the object
        And I open the price rule "Bulk" of the object field "quantityPriceRules"
        Then the "priority" field should be "3"
        And the opened rule should have the conditions "countries"
        And condition 1 should be configured with:
            | countries | Austria, Germany |
        When I open the "ranges" tab of the form
        Then the "ranges" field should have 2 rows
        And the "ranges[1].rangeStartingFrom" field should be "5"
        And the "ranges[1].percentage" field should be "10"
        And the "ranges[2].rangeStartingFrom" field should be "20"
        And the "ranges[2].percentage" field should be "25"
        And the "ranges[2].highlighted" field should be switched on

    Scenario: Seeing the quantity price rules of a product
        Given adding a quantity price rule to product "Shoe" named "Bulk" and with calculation-behaviour "volume"
        And the quantity price rule is active
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        And the quantity price rule has a range starting from 10 with behaviour percentage-decrease of 20%
        And the quantity price rule has a condition countries with country "Austria"
        When I open the product "Shoe" in the object editor
        Then the object field "quantityPriceRules" should list the price rules "Bulk"
        And the price rule "Bulk" of the object field "quantityPriceRules" should be shown as active
        When I open the price rule "Bulk" of the object field "quantityPriceRules"
        Then the "name" field should be "Bulk"
        And the "calculationBehaviour" field should be "Volume"
        And the "active" field should be switched on
        And the opened rule should have the conditions "countries"
        And condition 1 should be configured with:
            | countries | Austria |
        When I open the "ranges" tab of the form
        Then the "ranges" field should have 2 rows
        And the "ranges[1].rangeStartingFrom" field should be "5"
        And the "ranges[1].pricingBehaviour" field should be "Percentage Decrease"
        And the "ranges[1].percentage" field should be "10"
        And the "ranges[2].rangeStartingFrom" field should be "10"
        And the "ranges[2].percentage" field should be "20"

    Scenario: Editing the settings of a quantity price rule
        Given adding a quantity price rule to product "Shoe" named "Bulk" and with calculation-behaviour "volume"
        And the quantity price rule is active
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        When I open the product "Shoe" in the object editor
        And I open the price rule "Bulk" of the object field "quantityPriceRules"
        And I set the "name" field to "Wholesale"
        And I set the "priority" field to "9"
        And I switch off the "active" field
        Then the object field "quantityPriceRules" should list the price rules "Wholesale"
        And the price rule "Wholesale" of the object field "quantityPriceRules" should be shown as inactive
        When I save and publish the object
        Then the stored product "Shoe" should have the quantity price rules "Wholesale"
        And the stored product quantity price rule "Wholesale" should have:
            | active   | false |
            | priority | 9     |
        When I reload the object
        And I open the price rule "Wholesale" of the object field "quantityPriceRules"
        Then the "active" field should be switched off
        And the "priority" field should be "9"

    Scenario: Changing and removing the ranges of a quantity price rule
        Given adding a quantity price rule to product "Shoe" named "Bulk" and with calculation-behaviour "volume"
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        And the quantity price rule has a range starting from 10 with behaviour percentage-decrease of 20%
        And the quantity price rule has a range starting from 50 with behaviour percentage-decrease of 30%
        When I open the product "Shoe" in the object editor
        And I open the price rule "Bulk" of the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        And I remove row 2 from the "ranges" field
        And I set the "ranges[2].percentage" field to "35"
        And I select "Percentage Increase" in the "ranges[1].pricingBehaviour" field
        And I save and publish the object
        Then the stored product quantity price rule "Bulk" should have:
            | ranges[0].rangeStartingFrom | 5                   |
            | ranges[0].pricingBehaviour  | percentage_increase |
            | ranges[0].percentage        | 10                  |
            | ranges[1].rangeStartingFrom | 50                  |
            | ranges[1].pricingBehaviour  | percentage_decrease |
            | ranges[1].percentage        | 35                  |
        When I reload the object
        And I open the price rule "Bulk" of the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then the "ranges" field should have 2 rows
        And the "ranges[1].pricingBehaviour" field should be "Percentage Increase"
        And the "ranges[2].rangeStartingFrom" field should be "50"
        And the "ranges[2].percentage" field should be "35"

    Scenario: A range with a new price takes an amount and a currency
        When I open the product "Shoe" in the object editor
        And I add the price rule "Fixed" to the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        And I set the "ranges[1].rangeStartingFrom" field to "10"
        And I select "New Price" in the "ranges[1].pricingBehaviour" field
        And I set the "ranges[1].amount" field to "80.5"
        And I select "EURO" in the "ranges[1].currency" field
        And I set the "ranges[1].pseudoPrice" field to "99.9"
        And I save and publish the object
        Then the stored product quantity price rule "Fixed" should have:
            | ranges[0].rangeStartingFrom | 10    |
            | ranges[0].pricingBehaviour  | fixed |
            | ranges[0].amount            | 8050  |
            | ranges[0].pseudoPrice       | 9990  |
            | ranges[0].currency.name     | EURO  |
        When I reload the object
        And I open the price rule "Fixed" of the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then the "ranges[1].pricingBehaviour" field should be "New Price"
        And the "ranges[1].currency" field should be "EURO"

    Scenario: The amount of a range is shown the way it has been entered
        Given adding a quantity price rule to product "Shoe" named "Fixed" and with calculation-behaviour "volume"
        And the quantity price rule has a range starting from 10 with behaviour fixed of 8050 in currency "EUR"
        When I open the product "Shoe" in the object editor
        And I open the price rule "Fixed" of the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then the "ranges[1].amount" field should be "80.50"

    Scenario: Saving a quantity price rule again does not change the new price of its ranges
        When I open the product "Shoe" in the object editor
        And I add the price rule "Fixed" to the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        And I set the "ranges[1].rangeStartingFrom" field to "10"
        And I select "New Price" in the "ranges[1].pricingBehaviour" field
        And I set the "ranges[1].amount" field to "150"
        And I select "EURO" in the "ranges[1].currency" field
        And I set the "ranges[1].pseudoPrice" field to "180"
        And I save and publish the object
        Then the stored product quantity price rule "Fixed" should have:
            | ranges[0].amount      | 15000 |
            | ranges[0].pseudoPrice | 18000 |
        When I reload the object
        And I open the price rule "Fixed" of the object field "quantityPriceRules"
        And I set the "priority" field to "2"
        And I save and publish the object
        Then the stored product quantity price rule "Fixed" should have:
            | priority              | 2     |
            | ranges[0].amount      | 15000 |
            | ranges[0].pseudoPrice | 18000 |
        When I reload the object
        And I open the price rule "Fixed" of the object field "quantityPriceRules"
        And I set the "priority" field to "3"
        And I save and publish the object
        Then the stored product quantity price rule "Fixed" should have:
            | priority              | 3     |
            | ranges[0].amount      | 15000 |
            | ranges[0].pseudoPrice | 18000 |
        When I reload the object
        And I open the price rule "Fixed" of the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then the "ranges[1].amount" field should be "150.00"
        And the "ranges[1].pseudoPrice" field should be "180.00"

    Scenario: Saving an existing quantity price rule does not change the amounts of its ranges
        Given adding a quantity price rule to product "Shoe" named "Fixed" and with calculation-behaviour "volume"
        And the quantity price rule has a range starting from 10 with behaviour fixed of 15000 in currency "EUR"
        And the quantity price rule has a range starting from 20 with behaviour amount-decrease of 500 in currency "EUR"
        When I open the product "Shoe" in the object editor
        And I open the price rule "Fixed" of the object field "quantityPriceRules"
        And I set the "priority" field to "2"
        And I open the "ranges" tab of the form
        Then the "ranges[1].amount" field should be "150.00"
        And the "ranges[2].amount" field should be "5.00"
        When I save and publish the object
        Then the stored product quantity price rule "Fixed" should have:
            | priority                   | 2               |
            | ranges[0].pricingBehaviour | fixed           |
            | ranges[0].amount           | 15000           |
            | ranges[1].pricingBehaviour | amount_decrease |
            | ranges[1].amount           | 500             |
        When I reload the object
        And I open the price rule "Fixed" of the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then the "ranges[1].amount" field should be "150.00"
        And the "ranges[2].amount" field should be "5.00"

    Scenario: The fields of a range depend on its behaviour
        When I open the product "Shoe" in the object editor
        And I add the price rule "Bulk" to the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then the "ranges[1].pricingBehaviour" field should be "Percentage Decrease"
        And the "ranges[1].amount" field should be "0.00"
        And the "ranges[1].currency" field should be "Empty"
        When I select "Amount Decrease" in the "ranges[1].pricingBehaviour" field
        And I set the "ranges[1].amount" field to "5"
        Then the "ranges[1].percentage" field should be "0%"
        When I select "Percentage Increase" in the "ranges[1].pricingBehaviour" field
        Then the "ranges[1].amount" field should be "0.00"

    Scenario: A range can be limited to a unit of the product
        Given the site has a product-unit "Piece"
        And the site has a product-unit "Carton"
        And the product "Shoe" has the default unit "Piece" with a precision of 0
        And the product "Shoe" has the additional unit "Carton" with a conversion rate of 12 and a precision of 0
        When I open the product "Shoe" in the object editor
        And I add the price rule "Cartons" to the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then the "ranges[1].unitDefinition" field should offer "Piece"
        And the "ranges[1].unitDefinition" field should offer "Carton"
        When I select "Carton" in the "ranges[1].unitDefinition" field
        And I set the "ranges[1].percentage" field to "5"
        And I save and publish the object
        Then the stored product quantity price rule "Cartons" should have:
            | ranges[0].unitDefinition.unit.name | Carton |
            | ranges[0].percentage               | 5      |
        When I reload the object
        And I open the price rule "Cartons" of the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then the "ranges[1].unitDefinition" field should be "Carton"

    Scenario: A product without units has no unit column in its ranges
        When I open the product "Shoe" in the object editor
        And I add the price rule "Bulk" to the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        Then there should be a "ranges[1].percentage" field
        And there should be no "ranges[1].unitDefinition" field

    Scenario: A quantity price rule cannot be saved without a range
        When I open the product "Shoe" in the object editor
        And I add the price rule "Empty" to the object field "quantityPriceRules"
        And I open the "ranges" tab of the form
        And I remove row 1 from the "ranges" field
        And I try to save and publish the object
        Then the object should not have been saved
        And the stored product "Shoe" should have no quantity price rules

    Scenario: Deleting a quantity price rule
        Given adding a quantity price rule to product "Shoe" named "Bulk" and with calculation-behaviour "volume"
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        And adding a quantity price rule to product "Shoe" named "Pallets" and with calculation-behaviour "volume"
        And the quantity price rule has a range starting from 100 with behaviour percentage-decrease of 30%
        When I open the product "Shoe" in the object editor
        And I delete the price rule "Bulk" of the object field "quantityPriceRules"
        Then the object field "quantityPriceRules" should list the price rules "Pallets"
        When I save and publish the object
        Then the stored product "Shoe" should have the quantity price rules "Pallets"
        And there should be no stored product quantity price rule "Bulk"

    Scenario: The rule editor offers every registered condition
        # The tagged services coreshop.product_quantity_price_rules.condition.
        When I open the product "Shoe" in the object editor
        And I add the price rule "Bulk" to the object field "quantityPriceRules"
        Then the opened rule should offer exactly these conditions:
            | nested         |
            | customers      |
            | customerGroups |
            | guest          |
            | countries      |
            | zones          |
            | stores         |
            | currencies     |
            | timespan       |

    Scenario Outline: The condition "<type>" survives saving and reloading
        Given adding a quantity price rule to product "Shoe" named "Round Trip" and with calculation-behaviour "volume"
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        When I open the product "Shoe" in the object editor
        And I open the price rule "Round Trip" of the object field "quantityPriceRules"
        And I add the condition "<type>"
        And I save and publish the object
        And I reload the object
        And I open the price rule "Round Trip" of the object field "quantityPriceRules"
        Then the opened rule should have the conditions "<type>"
        And the stored product quantity price rule "Round Trip" should have the conditions "<type>"

        Examples:
            | type           |
            | nested         |
            | customers      |
            | customerGroups |
            | guest          |
            | countries      |
            | zones          |
            | stores         |
            | currencies     |
            | timespan       |
