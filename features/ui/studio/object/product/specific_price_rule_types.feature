@ui_studio @object_product
Feature: Every condition and action of a product specific price rule in Pimcore Studio
    In order to rely on the rule editor of a product
    As an administrator
    I want every condition and action type to be offered, added, saved and shown again

    # The types are the tagged services of the rule engine (coreshop.product_specific_price_rule.condition
    # and coreshop.product_specific_price_rule.action). The first scenario fails when a type is
    # registered that the scenarios below do not cover yet.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product "Shoe" priced at 10000 for store "Austria"
        And adding a product specific price rule to product "Shoe" named "Round Trip"
        And I am logged in to Pimcore Studio as an administrator
        And I open the product "Shoe" in the object editor
        And I open the price rule "Round Trip" of the object field "specificPriceRules"

    Scenario: The rule editor offers every registered condition and action
        Then the opened rule should offer exactly these conditions:
            | nested                                      |
            | timespan                                    |
            | customers                                   |
            | companies                                   |
            | customerGroups                              |
            | guest                                       |
            | countries                                   |
            | zones                                       |
            | stores                                      |
            | currencies                                  |
            | not_combinable_with_cart_price_voucher_rule |
        And the opened rule should offer exactly these actions:
            | price                           |
            | discountPrice                   |
            | discountAmount                  |
            | discountPercent                 |
            | notDiscountableCustomAttributes |

    Scenario: A nested condition offers the conditions of the rule
        When I add the condition "nested"
        Then condition 1 should offer exactly these conditions:
            | nested                                      |
            | timespan                                    |
            | customers                                   |
            | companies                                   |
            | customerGroups                              |
            | guest                                       |
            | countries                                   |
            | zones                                       |
            | stores                                      |
            | currencies                                  |
            | not_combinable_with_cart_price_voucher_rule |

    Scenario: Every condition and action survives saving and reloading
        When I add these conditions and actions:
            | kind      | type                                        | mandatory fields             |
            | condition | nested                                      |                              |
            | condition | timespan                                    |                              |
            | condition | customers                                   |                              |
            | condition | companies                                   |                              |
            | condition | customerGroups                              |                              |
            | condition | guest                                       |                              |
            | condition | countries                                   |                              |
            | condition | zones                                       |                              |
            | condition | stores                                      |                              |
            | condition | currencies                                  |                              |
            | condition | not_combinable_with_cart_price_voucher_rule |                              |
            | action    | price                                       | price = 10; currency = EURO  |
            | action    | discountPrice                               | price = 10; currency = EURO  |
            | action    | discountAmount                              | amount = 10; currency = EURO |
            | action    | discountPercent                             | percent = 10                 |
            | action    | notDiscountableCustomAttributes             |                              |
        And I save and publish the object
        And I reload the object
        And I open the price rule "Round Trip" of the object field "specificPriceRules"
        Then the opened rule should have these conditions and actions:
            | kind      | type                                        |
            | condition | nested                                      |
            | condition | timespan                                    |
            | condition | customers                                   |
            | condition | companies                                   |
            | condition | customerGroups                              |
            | condition | guest                                       |
            | condition | countries                                   |
            | condition | zones                                       |
            | condition | stores                                      |
            | condition | currencies                                  |
            | condition | not_combinable_with_cart_price_voucher_rule |
            | action    | price                                       |
            | action    | discountPrice                               |
            | action    | discountAmount                              |
            | action    | discountPercent                             |
            | action    | notDiscountableCustomAttributes             |
        And the stored product specific price rule "Round Trip" should have these conditions and actions:
            | kind      | type                                        |
            | condition | nested                                      |
            | condition | timespan                                    |
            | condition | customers                                   |
            | condition | companies                                   |
            | condition | customerGroups                              |
            | condition | guest                                       |
            | condition | countries                                   |
            | condition | zones                                       |
            | condition | stores                                      |
            | condition | currencies                                  |
            | condition | not_combinable_with_cart_price_voucher_rule |
            | action    | price                                       |
            | action    | discountPrice                               |
            | action    | discountAmount                              |
            | action    | discountPercent                             |
            | action    | notDiscountableCustomAttributes             |
