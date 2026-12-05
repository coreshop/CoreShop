@ui_studio @object_product
Feature: Managing the specific price rules of a product in the object editor of Pimcore Studio
    In order to give a single product its own prices and discounts
    As an administrator
    I want to manage the product specific price rules in the data object editor

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a country "Germany" with currency "EUR"
        And the site has a product "Shoe" priced at 10000 for store "Austria"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: A product without specific price rules
        When I open the product "Shoe" in the object editor
        Then the object editor should show no errors
        And the object field "specificPriceRules" should list no price rules

    Scenario: Adding a specific price rule with a condition and an action
        When I open the product "Shoe" in the object editor
        And I add the price rule "Summer Sale" to the object field "specificPriceRules"
        And I set the "priority" field to "5"
        And I add the condition "countries"
        And I configure condition 1 with:
            | countries | Austria, Germany |
        And I add the action "discountPercent"
        And I configure action 1 with:
            | percent | 10 |
        And I save and publish the object
        Then the stored product "Shoe" should have the specific price rules "Summer Sale"
        And the stored product specific price rule "Summer Sale" should have:
            | active   | true |
            | priority | 5    |
        And the stored product specific price rule "Summer Sale" should have the conditions "countries"
        And condition 1 of the stored product specific price rule "Summer Sale" should be configured with:
            | countries | Austria, Germany |
        And the stored product specific price rule "Summer Sale" should have the actions "discountPercent"
        And action 1 of the stored product specific price rule "Summer Sale" should be configured with:
            | percent | 10 |
        When I reload the object
        And I open the price rule "Summer Sale" of the object field "specificPriceRules"
        Then the "priority" field should be "5"
        And the opened rule should have the conditions "countries"
        And condition 1 should be configured with:
            | countries | Austria, Germany |
        And the opened rule should have the actions "discountPercent"
        And action 1 should be configured with:
            | percent | 10 |

    Scenario: A specific price rule needs a name
        When I open the product "Shoe" in the object editor
        Then it should not be possible to add a price rule without a name to the object field "specificPriceRules"
        And the object field "specificPriceRules" should list no price rules

    Scenario: Seeing the specific price rules of a product
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule is active
        And the specific price rule has a condition countries with country "Austria"
        And the specific price rule has a action discount-percent with 15% discount
        And adding a product specific price rule to product "Shoe" named "Clearance"
        And the specific price rule is inactive
        And the specific price rule has a condition guest
        When I open the product "Shoe" in the object editor
        Then the object field "specificPriceRules" should list the price rules "VIP, Clearance"
        And the price rule "VIP" of the object field "specificPriceRules" should be shown as active
        And the price rule "Clearance" of the object field "specificPriceRules" should be shown as inactive
        When I open the price rule "VIP" of the object field "specificPriceRules"
        Then the "name" field should be "VIP"
        And the "active" field should be switched on
        And the opened rule should have the conditions "countries"
        And condition 1 should be configured with:
            | countries | Austria |
        And the opened rule should have the actions "discountPercent"
        And action 1 should be configured with:
            | percent | 15 |
        When I open the price rule "Clearance" of the object field "specificPriceRules"
        Then the "active" field should be switched off
        And the opened rule should have the conditions "guest"
        And the opened rule should have no actions

    Scenario: Editing the settings of a specific price rule
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule is active
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I switch off the "active" field
        And I switch on the "inherit" field
        And I switch on the "stopPropagation" field
        And I set the "priority" field to "7"
        Then the price rule "VIP" of the object field "specificPriceRules" should be shown as inactive
        When I save and publish the object
        Then the stored product specific price rule "VIP" should have:
            | active          | false |
            | inherit         | true  |
            | stopPropagation | true  |
            | priority        | 7     |
        When I reload the object
        And I open the price rule "VIP" of the object field "specificPriceRules"
        Then the "active" field should be switched off
        And the "inherit" field should be switched on
        And the "stopPropagation" field should be switched on
        And the "priority" field should be "7"

    Scenario: Changing one setting of a specific price rule after another keeps the others
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule is active
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I set the "label" field to "VIP price"
        And I switch off the "active" field
        And I set the "priority" field to "4"
        And I set the "name" field to "Gold Members"
        And I switch on the "inherit" field
        Then the "label" field should be "VIP price"
        And the "active" field should be switched off
        And the "priority" field should be "4"
        And the "name" field should be "Gold Members"
        And the "inherit" field should be switched on
        When I set the "label" field to "Gold price"
        Then the "name" field should be "Gold Members"
        And the "active" field should be switched off
        And the "priority" field should be "4"
        When I save and publish the object
        Then the stored product "Shoe" should have the specific price rules "Gold Members"
        And the stored product specific price rule "Gold Members" should have:
            | active                 | false      |
            | inherit                | true       |
            | priority               | 4          |
            | translations[en].label | Gold price |
        When I reload the object
        And I open the price rule "Gold Members" of the object field "specificPriceRules"
        Then the "name" field should be "Gold Members"
        And the "label" field should be "Gold price"
        And the "active" field should be switched off
        And the "inherit" field should be switched on
        And the "priority" field should be "4"

    Scenario: Changing the settings of a new specific price rule one after another keeps the others
        When I open the product "Shoe" in the object editor
        And I add the price rule "Summer Sale" to the object field "specificPriceRules"
        And I set the "priority" field to "6"
        And I switch off the "active" field
        And I set the "label" field to "Summer price"
        And I set the "name" field to "Summer Deals"
        And I switch on the "stopPropagation" field
        Then the "priority" field should be "6"
        And the "active" field should be switched off
        And the "label" field should be "Summer price"
        And the "name" field should be "Summer Deals"
        When I save and publish the object
        Then the stored product "Shoe" should have the specific price rules "Summer Deals"
        And the stored product specific price rule "Summer Deals" should have:
            | active                 | false        |
            | stopPropagation        | true         |
            | priority               | 6            |
            | translations[en].label | Summer price |
        When I reload the object
        And I open the price rule "Summer Deals" of the object field "specificPriceRules"
        Then the "name" field should be "Summer Deals"
        And the "label" field should be "Summer price"
        And the "active" field should be switched off
        And the "stopPropagation" field should be switched on
        And the "priority" field should be "6"

    Scenario: Editing the label of a specific price rule in every language
        Given adding a product specific price rule to product "Shoe" named "VIP"
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I set the "label" field to "VIP price"
        And I switch the editing language of the object field "specificPriceRules" to "de"
        Then the "label" field should be empty
        When I set the "label" field to "VIP-Preis"
        And I switch the editing language of the object field "specificPriceRules" to "en"
        Then the "label" field should be "VIP price"
        When I save and publish the object
        Then the stored product specific price rule "VIP" should have:
            | translations[en].label | VIP price |
            | translations[de].label | VIP-Preis |
        When I reload the object
        And I open the price rule "VIP" of the object field "specificPriceRules"
        Then the "label" field should be "VIP price"
        When I switch the editing language of the object field "specificPriceRules" to "de"
        Then the "label" field should be "VIP-Preis"

    Scenario: Changing the label of a specific price rule in one language keeps the others
        Given adding a product specific price rule to product "Shoe" named "VIP"
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I switch the editing language of the object field "specificPriceRules" to "de"
        And I set the "label" field to "VIP-Preis"
        And I save and publish the object
        And I reload the object
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I set the "label" field to "VIP price"
        And I save and publish the object
        Then the stored product specific price rule "VIP" should have:
            | translations[en].label | VIP price |
            | translations[de].label | VIP-Preis |

    Scenario: Renaming a specific price rule
        Given adding a product specific price rule to product "Shoe" named "VIP"
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I set the "name" field to "Gold Members"
        Then the object field "specificPriceRules" should list the price rules "Gold Members"
        When I save and publish the object
        Then the stored product "Shoe" should have the specific price rules "Gold Members"

    Scenario: Changing the conditions and actions of an existing specific price rule
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule is active
        And the specific price rule has a condition countries with country "Austria"
        And the specific price rule has a action discount-percent with 15% discount
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I configure condition 1 with:
            | countries | Germany |
        And I add the condition "guest"
        And I set the "percent" field of action 1 to "25"
        And I save and publish the object
        Then the stored product specific price rule "VIP" should have the conditions "countries, guest"
        And condition 1 of the stored product specific price rule "VIP" should be configured with:
            | countries | Germany |
        And action 1 of the stored product specific price rule "VIP" should be configured with:
            | percent | 25 |

    Scenario: Removing a condition from a specific price rule
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule has a condition guest
        And the specific price rule has a condition countries with country "Austria"
        And the specific price rule has a action discount-percent with 15% discount
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I remove condition 1
        And I save and publish the object
        Then the stored product specific price rule "VIP" should have the conditions "countries"
        And the stored product specific price rule "VIP" should have the actions "discountPercent"
        When I reload the object
        And I open the price rule "VIP" of the object field "specificPriceRules"
        Then the opened rule should have the conditions "countries"

    Scenario: Removing an action from a specific price rule
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule has a condition guest
        And the specific price rule has a action discount-percent with 15% discount
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I remove action 1
        And I save and publish the object
        Then the stored product specific price rule "VIP" should have the conditions "guest"
        And the stored product specific price rule "VIP" should have no actions

    Scenario: Removing a condition and an action from a specific price rule
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule has a condition guest
        And the specific price rule has a condition countries with country "Austria"
        And the specific price rule has a action discount-percent with 15% discount
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I remove condition 1
        And I remove action 1
        And I save and publish the object
        Then the stored product specific price rule "VIP" should have the conditions "countries"
        And the stored product specific price rule "VIP" should have no actions

    Scenario: Changes to a specific price rule are not stored before the object is saved
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule has a condition guest
        And the specific price rule has a action discount-percent with 15% discount
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I remove action 1
        Then the object should have been saved automatically
        And the stored product specific price rule "VIP" should have the actions "discountPercent"

    Scenario: A draft of a rule that is still being configured is saved automatically
        When I open the product "Shoe" in the object editor
        And I add the price rule "Summer Sale" to the object field "specificPriceRules"
        And I add the action "discountPercent"
        Then the object should have been saved automatically

    Scenario: Combining conditions of a specific price rule in a nested condition
        When I open the product "Shoe" in the object editor
        And I add the price rule "Regional" to the object field "specificPriceRules"
        And I add the condition "nested"
        And I add the condition "countries" to condition 1
        And I configure condition 1 of condition 1 with:
            | countries | Austria |
        And I add the condition "guest" to condition 1
        And I save and publish the object
        Then the stored product specific price rule "Regional" should have the conditions "nested"
        And condition 1 of the stored product specific price rule "Regional" should have the conditions "countries, guest"
        When I reload the object
        And I open the price rule "Regional" of the object field "specificPriceRules"
        Then the opened rule should have the conditions "nested"
        And condition 1 should have the conditions "countries, guest"

    Scenario: Two specific price rules of one product keep their own configuration
        When I open the product "Shoe" in the object editor
        And I add the price rule "First" to the object field "specificPriceRules"
        And I add the condition "guest"
        And I add the price rule "Second" to the object field "specificPriceRules"
        And I add the action "discountPercent"
        And I configure action 1 with:
            | percent | 20 |
        And I save and publish the object
        Then the stored product "Shoe" should have the specific price rules "First, Second"
        And the stored product specific price rule "First" should have the conditions "guest"
        And the stored product specific price rule "First" should have no actions
        And the stored product specific price rule "Second" should have no conditions
        And the stored product specific price rule "Second" should have the actions "discountPercent"
        When I reload the object
        Then the object field "specificPriceRules" should list the price rules "First, Second"
        When I open the price rule "Second" of the object field "specificPriceRules"
        Then the opened rule should have no conditions
        And the opened rule should have the actions "discountPercent"
        When I open the price rule "First" of the object field "specificPriceRules"
        Then the opened rule should have the conditions "guest"
        And the opened rule should have no actions

    Scenario: Deleting a specific price rule
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And adding a product specific price rule to product "Shoe" named "Clearance"
        When I open the product "Shoe" in the object editor
        And I delete the price rule "VIP" of the object field "specificPriceRules"
        Then the object field "specificPriceRules" should list the price rules "Clearance"
        When I save and publish the object
        Then the stored product "Shoe" should have the specific price rules "Clearance"
        And there should be no stored product specific price rule "VIP"
        When I reload the object
        Then the object field "specificPriceRules" should list the price rules "Clearance"

    Scenario: The specific price rules of a product do not show up on another product
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the site has a product "Hat" priced at 2000 for store "Austria"
        When I open the product "Hat" in the object editor
        Then the object field "specificPriceRules" should list no price rules

    Scenario: A discount amount is stored in the smallest unit of the currency
        When I open the product "Shoe" in the object editor
        And I add the price rule "Ten off" to the object field "specificPriceRules"
        And I add the action "discountAmount"
        And I configure action 1 with:
            | amount   | 10   |
            | currency | EURO |
        And I save and publish the object
        Then action 1 of the stored product specific price rule "Ten off" should be configured with:
            | amount   | 1000 |
            | currency | EURO |

    Scenario: A discount amount is shown the way it has been entered
        When I open the product "Shoe" in the object editor
        And I add the price rule "Ten off" to the object field "specificPriceRules"
        And I add the action "discountAmount"
        And I configure action 1 with:
            | amount   | 10   |
            | currency | EURO |
        And I save and publish the object
        And I reload the object
        And I open the price rule "Ten off" of the object field "specificPriceRules"
        Then the "amount" field of action 1 should be "10"

    Scenario: Saving a specific price rule again does not change its amounts
        Given adding a product specific price rule to product "Shoe" named "VIP"
        And the specific price rule has a action price of 150 in currency "EUR"
        And the specific price rule has a action discount with 10 in currency "EUR" off
        Then action 1 of the stored product specific price rule "VIP" should be configured with:
            | price | 15000 |
        And action 2 of the stored product specific price rule "VIP" should be configured with:
            | amount | 1000 |
        When I open the product "Shoe" in the object editor
        And I open the price rule "VIP" of the object field "specificPriceRules"
        Then the "price" field of action 1 should be "150"
        And the "amount" field of action 2 should be "10"
        When I open the "settings" tab of the form
        And I set the "priority" field to "2"
        And I save and publish the object
        Then action 1 of the stored product specific price rule "VIP" should be configured with:
            | price    | 15000 |
            | currency | EURO  |
        And action 2 of the stored product specific price rule "VIP" should be configured with:
            | amount   | 1000 |
            | currency | EURO |
        When I reload the object
        And I open the price rule "VIP" of the object field "specificPriceRules"
        And I open the "settings" tab of the form
        And I set the "priority" field to "3"
        And I save and publish the object
        Then action 1 of the stored product specific price rule "VIP" should be configured with:
            | price | 15000 |
        And action 2 of the stored product specific price rule "VIP" should be configured with:
            | amount | 1000 |
        When I reload the object
        And I open the price rule "VIP" of the object field "specificPriceRules"
        Then the "price" field of action 1 should be "150"
        And the "amount" field of action 2 should be "10"
