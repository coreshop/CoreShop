@ui_studio @payment_provider_rule
Feature: Every condition and action of a payment provider rule in Pimcore Studio
    In order to rely on the rule editor
    As an administrator
    I want every condition and action type to be offered, added, saved and shown again

    # The types are the tagged services of the rule engine (coreshop.payment_provider_rule.condition and
    # coreshop.payment_provider_rule.action). The first scenario fails when a type is registered that the
    # scenarios below do not cover yet.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And adding a payment-provider-rule named "Other Rule"
        And adding a payment-provider-rule named "Round Trip"
        And I am logged in to Pimcore Studio as an administrator
        And I open the CoreShop payment provider rules panel
        And I open "Round Trip" in the CoreShop payment provider rules panel

    Scenario: The rule editor offers every registered condition and action
        Then the opened rule should offer exactly these conditions:
            | amount              |
            | paymentProviderRule |
            | nested              |
            | categories          |
            | products            |
            | countries           |
            | zones               |
            | customers           |
            | customerGroups      |
            | guest               |
            | stores              |
            | currencies          |
            | carriers            |
        And the opened rule should offer exactly these actions:
            | additionPercent     |
            | discountPercent     |
            | paymentProviderRule |
            | price               |
            | additionAmount      |
            | discountAmount      |

    Scenario: A nested condition offers the conditions of the rule
        When I add the condition "nested"
        Then condition 1 should offer exactly these conditions:
            | amount              |
            | paymentProviderRule |
            | nested              |
            | categories          |
            | products            |
            | countries           |
            | zones               |
            | customers           |
            | customerGroups      |
            | guest               |
            | stores              |
            | currencies          |
            | carriers            |

    Scenario: Every condition and action survives saving and reloading
        When I add these conditions and actions:
            | kind      | type                | mandatory fields                 |
            | condition | amount              | minAmount = 10; maxAmount = 100  |
            | condition | paymentProviderRule | paymentProviderRule = Other Rule |
            | condition | nested              |                                  |
            | condition | categories          |                                  |
            | condition | products            |                                  |
            | condition | countries           |                                  |
            | condition | zones               |                                  |
            | condition | customers           |                                  |
            | condition | customerGroups      |                                  |
            | condition | guest               |                                  |
            | condition | stores              |                                  |
            | condition | currencies          |                                  |
            | condition | carriers            |                                  |
            | action    | additionPercent     | percent = 10                     |
            | action    | discountPercent     | percent = 10                     |
            | action    | paymentProviderRule | paymentProviderRule = Other Rule |
            | action    | price               | price = 10; currency = EURO      |
            | action    | additionAmount      | amount = 10; currency = EURO     |
            | action    | discountAmount      | amount = 10; currency = EURO     |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have these conditions and actions:
            | kind      | type                |
            | condition | amount              |
            | condition | paymentProviderRule |
            | condition | nested              |
            | condition | categories          |
            | condition | products            |
            | condition | countries           |
            | condition | zones               |
            | condition | customers           |
            | condition | customerGroups      |
            | condition | guest               |
            | condition | stores              |
            | condition | currencies          |
            | condition | carriers            |
            | action    | additionPercent     |
            | action    | discountPercent     |
            | action    | paymentProviderRule |
            | action    | price               |
            | action    | additionAmount      |
            | action    | discountAmount      |
        And the stored payment provider rule "Round Trip" should have these conditions and actions:
            | kind      | type                |
            | condition | amount              |
            | condition | paymentProviderRule |
            | condition | nested              |
            | condition | categories          |
            | condition | products            |
            | condition | countries           |
            | condition | zones               |
            | condition | customers           |
            | condition | customerGroups      |
            | condition | guest               |
            | condition | stores              |
            | condition | currencies          |
            | condition | carriers            |
            | action    | additionPercent     |
            | action    | discountPercent     |
            | action    | paymentProviderRule |
            | action    | price               |
            | action    | additionAmount      |
            | action    | discountAmount      |
