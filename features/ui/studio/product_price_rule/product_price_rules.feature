@ui_studio @product_price_rule
Feature: Managing product price rules in Pimcore Studio
    In order to change the prices of products for certain customers
    As an administrator
    I want to create, edit and delete product price rules in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a product price rule
        When I open the CoreShop product price rules panel
        And I create "Member Prices" in the CoreShop product price rules panel
        Then the CoreShop product price rules panel should have "Member Prices" opened
        And the CoreShop product price rules panel should list "Member Prices"
        And the "name" field should be "Member Prices"
        And the opened rule should have no conditions
        And the opened rule should have no actions
        And there should be a stored product price rule "Member Prices"

    Scenario: A product price rule needs a name
        When I open the CoreShop product price rules panel
        And I try to create an entry without a name in the CoreShop product price rules panel
        Then the dialog should tell me "Name is required"

    Scenario: Editing the settings of a product price rule
        Given adding a product price rule named "Member Prices"
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        And I set the "name" field to "VIP Prices"
        And I set the "label" field to "VIP price"
        And I set the "priority" field to "3"
        And I switch on the "active" field
        And I switch on the "stopPropagation" field
        And I switch the editing language to "de"
        And I set the "label" field to "VIP-Preis"
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "VIP Prices"
        And the "label" field should be "VIP-Preis"
        And the "priority" field should be "3"
        And the "active" field should be switched on
        And the "stopPropagation" field should be switched on
        And the CoreShop product price rules panel should list "VIP Prices"
        And the stored product price rule "VIP Prices" should have:
            | active                 | true      |
            | stopPropagation        | true      |
            | priority               | 3         |
            | translations[en].label | VIP price |
            | translations[de].label | VIP-Preis |

    Scenario: Seeing the configuration of an existing product price rule
        Given the site has a customer-group "VIP"
        And adding a product price rule named "Member Prices"
        And the price rule is active
        And the price rule has priority "5"
        And the price rule is stop propagation
        And the price rule has a condition countries with country "Austria"
        And the price rule has a condition quantity with min 2 and max 10
        And the price rule has a condition nested with operator "or" with customer-group "VIP" and country "Austria"
        And the price rule has a action discount-percent with 15% discount
        And the price rule has a action not-discountable
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        Then the "priority" field should be "5"
        And the "active" field should be switched on
        And the "stopPropagation" field should be switched on
        And the opened rule should have the conditions "countries, quantity, nested"
        And condition 1 should be configured with:
            | countries | Austria |
        And condition 2 should be configured with:
            | minQuantity | 2  |
            | maxQuantity | 10 |
        And condition 3 should be configured with:
            | operator | OR - At least one condition must match |
        And condition 3 should have the conditions "customerGroups, countries"
        And condition 1 of condition 3 should be configured with:
            | customerGroups | /vip |
        And condition 2 of condition 3 should be configured with:
            | countries | Austria |
        And the opened rule should have the actions "discountPercent, notDiscountableCustomAttributes"
        And action 1 should be configured with:
            | percent | 15 |

    Scenario: Adding conditions and actions to a product price rule
        Given the site has a product "Shoe" with key "shoe"
        And the site has a category "Clothes"
        And adding a product price rule named "Member Prices"
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        And I add the condition "quantity"
        And I configure condition 1 with:
            | minQuantity | 5  |
            | maxQuantity | 50 |
        And I add the condition "products"
        And I configure condition 2 with:
            | products | /shoe |
        And I add the condition "categories"
        And I configure condition 3 with:
            | categories | /clothes |
            | recursive  | on       |
        And I add the action "discountPercent"
        And I configure action 1 with:
            | percent | 7.5 |
        And I add the action "notDiscountableCustomAttributes"
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "quantity, products, categories"
        And condition 1 should be configured with:
            | minQuantity | 5  |
            | maxQuantity | 50 |
        And condition 2 should be configured with:
            | products | /shoe |
        And condition 3 should be configured with:
            | categories | /clothes |
            | recursive  | on       |
        And the opened rule should have the actions "discountPercent, notDiscountableCustomAttributes"
        And action 1 should be configured with:
            | percent | 7.5 |
        And condition 1 of the stored product price rule "Member Prices" should be configured with:
            | minQuantity | 5  |
            | maxQuantity | 50 |
        And condition 2 of the stored product price rule "Member Prices" should be configured with:
            | products | Shoe |
        And condition 3 of the stored product price rule "Member Prices" should be configured with:
            | categories | Clothes |
            | recursive  | true    |
        And the stored product price rule "Member Prices" should have the actions "discountPercent, notDiscountableCustomAttributes"
        And action 1 of the stored product price rule "Member Prices" should be configured with:
            | percent | 7.5 |

    Scenario: Restricting a product price rule to customers, companies and customer groups
        Given the site has a customer "jane@example.com"
        And the site has a customer-group "VIP"
        And adding a product price rule named "Member Prices"
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        And I add the condition "customers"
        And I configure condition 1 with:
            | customers | /jane-example.com |
        And I add the condition "customerGroups"
        And I configure condition 2 with:
            | customerGroups | /vip |
        And I add the condition "stores"
        And I configure condition 3 with:
            | stores | Austria |
        And I add the condition "currencies"
        And I configure condition 4 with:
            | currencies | EURO |
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | customers | /jane-example.com |
        And condition 2 should be configured with:
            | customerGroups | /vip |
        And condition 3 should be configured with:
            | stores | Austria |
        And condition 4 should be configured with:
            | currencies | EURO |
        And condition 1 of the stored product price rule "Member Prices" should be configured with:
            | customers | jane@example.com |
        And condition 2 of the stored product price rule "Member Prices" should be configured with:
            | customerGroups | VIP |
        And condition 3 of the stored product price rule "Member Prices" should be configured with:
            | stores | Austria |
        And condition 4 of the stored product price rule "Member Prices" should be configured with:
            | currencies | EURO |

    Scenario: Combining conditions of a product price rule in a nested condition
        Given the site has a zone "Europe"
        And adding a product price rule named "Member Prices"
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        And I add the condition "nested"
        And I configure condition 1 with:
            | operator | NOT - None of the conditions must match |
        And I add the condition "zones" to condition 1
        And I configure condition 1 of condition 1 with:
            | zones | Europe |
        And I add the condition "guest" to condition 1
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | operator | NOT - None of the conditions must match |
        And condition 1 should have the conditions "zones, guest"
        And condition 1 of condition 1 should be configured with:
            | zones | Europe |
        And condition 1 of the stored product price rule "Member Prices" should be configured with:
            | operator | not |
        And condition 1 of the stored product price rule "Member Prices" should have the conditions "zones, guest"
        And condition 1 of condition 1 of the stored product price rule "Member Prices" should be configured with:
            | zones | Europe |

    Scenario: Prices and discounts are stored in the smallest unit of the currency
        Given adding a product price rule named "Member Prices"
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        And I add the action "price"
        And I configure action 1 with:
            | price    | 19.99 |
            | currency | EURO  |
        And I add the action "discountPrice"
        And I configure action 2 with:
            | price    | 15   |
            | currency | EURO |
        And I add the action "discountAmount"
        And I configure action 3 with:
            | amount   | 5    |
            | currency | EURO |
        And I save the opened entry
        Then the stored product price rule "Member Prices" should have the actions "price, discountPrice, discountAmount"
        And action 1 of the stored product price rule "Member Prices" should be configured with:
            | price    | 1999 |
            | currency | EURO |
        And action 2 of the stored product price rule "Member Prices" should be configured with:
            | price    | 1500 |
            | currency | EURO |
        And action 3 of the stored product price rule "Member Prices" should be configured with:
            | amount   | 500  |
            | currency | EURO |

    Scenario: Prices are shown the way they have been entered
        Given adding a product price rule named "Member Prices"
        And the price rule has a action price of 20 in currency "EUR"
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        Then action 1 should be configured with:
            | price    | 20   |
            | currency | EURO |

    Scenario: Saving a product price rule again does not change its prices
        Given adding a product price rule named "Member Prices"
        And the price rule has a action price of 150 in currency "EUR"
        Then action 1 of the stored product price rule "Member Prices" should be configured with:
            | price | 15000 |
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        Then action 1 should be configured with:
            | price    | 150  |
            | currency | EURO |
        When I open the "settings" tab of the form
        And I set the "priority" field to "2"
        And I save the opened entry
        Then action 1 of the stored product price rule "Member Prices" should be configured with:
            | price    | 15000 |
            | currency | EURO  |
        When I reload the opened entry
        And I open the "settings" tab of the form
        And I set the "priority" field to "3"
        And I save the opened entry
        Then action 1 of the stored product price rule "Member Prices" should be configured with:
            | price | 15000 |
        When I reload the opened entry
        Then action 1 should be configured with:
            | price | 150 |

    Scenario: Deleting a product price rule
        Given adding a product price rule named "Member Prices"
        When I open the CoreShop product price rules panel
        And I open "Member Prices" in the CoreShop product price rules panel
        And I delete "Member Prices" in the CoreShop product price rules panel
        Then the CoreShop product price rules panel should not list "Member Prices"
        And the CoreShop product price rules panel should not have "Member Prices" opened
        And there should be no stored product price rule "Member Prices"
