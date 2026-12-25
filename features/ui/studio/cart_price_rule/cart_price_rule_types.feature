@ui_studio @cart_price_rule
Feature: Every condition and action of a cart price rule in Pimcore Studio
    In order to rely on the rule editor
    As an administrator
    I want every condition and action type to be offered, added, saved and shown again

    # The types are the tagged services of the rule engine (coreshop.cart_price_rule.condition and
    # coreshop.cart_price_rule.action). The first scenario fails when a type is registered that the
    # scenarios below do not cover yet.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And adding a cart price rule named "Round Trip"
        And I am logged in to Pimcore Studio as an administrator
        And I open the CoreShop cart price rules panel
        And I open "Round Trip" in the CoreShop cart price rules panel

    Scenario: The rule editor offers every registered condition and action
        Then the opened rule should offer exactly these conditions:
            | nested         |
            | timespan       |
            | voucher        |
            | not_combinable |
            | amount         |
            | categories     |
            | products       |
            | customers      |
            | customerGroups |
            | guest          |
            | countries      |
            | zones          |
            | stores         |
            | currencies     |
            | carriers       |
        And the opened rule should offer exactly these actions:
            | cartItemAction   |
            | freeShipping     |
            | giftProduct      |
            | discountAmount   |
            | voucherCredit    |
            | surchargeAmount  |
            | discountPercent  |
            | surchargePercent |

    Scenario: The rule editor names the conditions and actions instead of showing their identifiers
        When I add the condition "customerGroups"
        And I add the condition "not_combinable"
        And I add the action "discountPercent"
        Then condition 1 should be titled "Condition: Customer Groups"
        And condition 2 should be titled "Condition: Not combinable with"
        And action 1 should be titled "Action: Discount Percent"

    Scenario: A nested condition offers the conditions of the rule
        When I add the condition "nested"
        Then condition 1 should offer exactly these conditions:
            | nested         |
            | timespan       |
            | voucher        |
            | not_combinable |
            | amount         |
            | categories     |
            | products       |
            | customers      |
            | customerGroups |
            | guest          |
            | countries      |
            | zones          |
            | stores         |
            | currencies     |
            | carriers       |

    Scenario: Every condition and action survives saving and reloading
        When I add these conditions and actions:
            | kind      | type             | mandatory fields                |
            | condition | nested           |                                 |
            | condition | timespan         |                                 |
            | condition | voucher          |                                 |
            | condition | not_combinable   |                                 |
            | condition | amount           | minAmount = 10; maxAmount = 100 |
            | condition | categories       |                                 |
            | condition | products         |                                 |
            | condition | customers        |                                 |
            | condition | customerGroups   |                                 |
            | condition | guest            |                                 |
            | condition | countries        |                                 |
            | condition | zones            |                                 |
            | condition | stores           |                                 |
            | condition | currencies       |                                 |
            | condition | carriers         |                                 |
            | action    | cartItemAction   |                                 |
            | action    | freeShipping     |                                 |
            | action    | giftProduct      |                                 |
            | action    | discountAmount   | amount = 10; currency = EURO    |
            | action    | voucherCredit    |                                 |
            | action    | surchargeAmount  | amount = 10; currency = EURO    |
            | action    | discountPercent  | percent = 10                    |
            | action    | surchargePercent | percent = 10                    |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have these conditions and actions:
            | kind      | type             |
            | condition | nested           |
            | condition | timespan         |
            | condition | voucher          |
            | condition | not_combinable   |
            | condition | amount           |
            | condition | categories       |
            | condition | products         |
            | condition | customers        |
            | condition | customerGroups   |
            | condition | guest            |
            | condition | countries        |
            | condition | zones            |
            | condition | stores           |
            | condition | currencies       |
            | condition | carriers         |
            | action    | cartItemAction   |
            | action    | freeShipping     |
            | action    | giftProduct      |
            | action    | discountAmount   |
            | action    | voucherCredit    |
            | action    | surchargeAmount  |
            | action    | discountPercent  |
            | action    | surchargePercent |
        And the stored cart price rule "Round Trip" should have these conditions and actions:
            | kind      | type             |
            | condition | nested           |
            | condition | timespan         |
            | condition | voucher          |
            | condition | not_combinable   |
            | condition | amount           |
            | condition | categories       |
            | condition | products         |
            | condition | customers        |
            | condition | customerGroups   |
            | condition | guest            |
            | condition | countries        |
            | condition | zones            |
            | condition | stores           |
            | condition | currencies       |
            | condition | carriers         |
            | action    | cartItemAction   |
            | action    | freeShipping     |
            | action    | giftProduct      |
            | action    | discountAmount   |
            | action    | voucherCredit    |
            | action    | surchargeAmount  |
            | action    | discountPercent  |
            | action    | surchargePercent |

    # The conditions and actions of a cart item action are the tagged services
    # coreshop.cart_item_price_rule.condition and coreshop.cart_item_price_rule.action.

    Scenario: A cart item action offers every registered cart item condition and action
        When I add the action "cartItemAction"
        Then action 1 should offer exactly these conditions:
            | amount     |
            | products   |
            | categories |
        And action 1 should offer exactly these actions:
            | discountAmount  |
            | discountPercent |

    Scenario: Every cart item condition and action survives saving and reloading
        When I add the action "cartItemAction"
        And I add these conditions and actions to action 1:
            | kind      | type            | mandatory fields                |
            | condition | amount          | minAmount = 10; maxAmount = 100 |
            | condition | products        | include_variants = on           |
            | condition | categories      | recursive = on                  |
            | action    | discountAmount  | amount = 10; currency = EURO    |
            | action    | discountPercent | percent = 10                    |
        And I save the opened entry
        And I reload the opened entry
        Then action 1 should have these conditions and actions:
            | kind      | type            |
            | condition | amount          |
            | condition | products        |
            | condition | categories      |
            | action    | discountAmount  |
            | action    | discountPercent |
        And action 1 of the stored cart price rule "Round Trip" should have these conditions and actions:
            | kind      | type            |
            | condition | amount          |
            | condition | products        |
            | condition | categories      |
            | action    | discountAmount  |
            | action    | discountPercent |
