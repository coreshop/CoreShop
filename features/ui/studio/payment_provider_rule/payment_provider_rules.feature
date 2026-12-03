@ui_studio @payment_provider_rule
Feature: Managing payment provider rules in Pimcore Studio
    In order to charge for payment methods
    As an administrator
    I want to create, edit and delete payment provider rules in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a payment provider rule
        When I open the CoreShop payment provider rules panel
        And I create "Card Fee" in the CoreShop payment provider rules panel
        Then the CoreShop payment provider rules panel should have "Card Fee" opened
        And the CoreShop payment provider rules panel should list "Card Fee"
        And the "name" field should be "Card Fee"
        And the opened rule should have no conditions
        And the opened rule should have no actions
        And there should be a stored payment provider rule "Card Fee"

    Scenario: A payment provider rule needs a name
        When I open the CoreShop payment provider rules panel
        And I try to create an entry without a name in the CoreShop payment provider rules panel
        Then the dialog should tell me "Name is required"

    Scenario: Editing the settings of a payment provider rule
        Given adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I set the "name" field to "Credit Card Fee"
        And I set the "label" field to "Fee for credit cards"
        And I switch on the "active" field
        And I switch the editing language to "de"
        And I set the "label" field to "Kreditkartengebühr"
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "Credit Card Fee"
        And the "label" field should be "Kreditkartengebühr"
        And the "active" field should be switched on
        And the CoreShop payment provider rules panel should list "Credit Card Fee"
        And the stored payment provider rule "Credit Card Fee" should have:
            | active                 | true                 |
            | translations[en].label | Fee for credit cards |
            | translations[de].label | Kreditkartengebühr   |

    Scenario: Saving a payment provider rule without a label
        Given adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I switch on the "active" field
        And I save the opened entry
        Then the stored payment provider rule "Card Fee" should have:
            | active | true |

    Scenario: Seeing the configuration of an existing payment provider rule
        Given the site has a carrier "Post"
        And adding a payment-provider-rule named "Card Fee"
        And the payment-provider-rule is active
        And the payment-provider-rule has a condition countries with country "Austria"
        And the payment-provider-rule has a condition carriers with carrier "Post"
        And the payment-provider-rule has a condition guest
        And the payment-provider-rule has a action additional-percent of 2%
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        Then the "active" field should be switched on
        And the opened rule should have the conditions "countries, carriers, guest"
        And condition 1 should be configured with:
            | countries | Austria |
        And condition 2 should be configured with:
            | carriers | Post |
        And the opened rule should have the actions "additionPercent"
        And action 1 should be configured with:
            | percent | 2 |

    Scenario: Adding conditions and actions to a payment provider rule
        Given the site has a zone "Europe"
        And the site has a carrier "Post"
        And the site has a product "Shoe" with key "shoe"
        And adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I add the condition "zones"
        And I configure condition 1 with:
            | zones | Europe |
        And I add the condition "carriers"
        And I configure condition 2 with:
            | carriers | Post |
        And I add the condition "products"
        And I configure condition 3 with:
            | products | /shoe |
        And I add the action "additionPercent"
        And I configure action 1 with:
            | percent | 1.5 |
        And I add the action "discountPercent"
        And I configure action 2 with:
            | percent | 2 |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "zones, carriers, products"
        And condition 1 should be configured with:
            | zones | Europe |
        And condition 2 should be configured with:
            | carriers | Post |
        And condition 3 should be configured with:
            | products | /shoe |
        And the opened rule should have the actions "additionPercent, discountPercent"
        And action 1 should be configured with:
            | percent | 1.5 |
        And action 2 should be configured with:
            | percent | 2 |
        And condition 1 of the stored payment provider rule "Card Fee" should be configured with:
            | zones | Europe |
        And condition 2 of the stored payment provider rule "Card Fee" should be configured with:
            | carriers | Post |
        And condition 3 of the stored payment provider rule "Card Fee" should be configured with:
            | products | Shoe |
        And action 1 of the stored payment provider rule "Card Fee" should be configured with:
            | percent | 1.5 |
        And action 2 of the stored payment provider rule "Card Fee" should be configured with:
            | percent | 2 |

    Scenario: Building a payment provider rule on another payment provider rule
        Given adding a payment-provider-rule named "Base Rule"
        And adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I add the condition "paymentProviderRule"
        And I configure condition 1 with:
            | paymentProviderRule | Base Rule |
        And I add the action "paymentProviderRule"
        And I configure action 1 with:
            | paymentProviderRule | Base Rule |
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | paymentProviderRule | Base Rule |
        And action 1 should be configured with:
            | paymentProviderRule | Base Rule |
        And condition 1 of the stored payment provider rule "Card Fee" should be configured with:
            | paymentProviderRule | Base Rule |
        And action 1 of the stored payment provider rule "Card Fee" should be configured with:
            | paymentProviderRule | Base Rule |

    Scenario: Combining conditions of a payment provider rule in a nested condition
        Given the site has a zone "Europe"
        And adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I add the condition "nested"
        And I configure condition 1 with:
            | operator | AND - All conditions must match |
        And I add the condition "zones" to condition 1
        And I configure condition 1 of condition 1 with:
            | zones | Europe |
        And I add the condition "guest" to condition 1
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | operator | AND - All conditions must match |
        And condition 1 should have the conditions "zones, guest"
        And condition 1 of condition 1 should be configured with:
            | zones | Europe |
        And condition 1 of the stored payment provider rule "Card Fee" should be configured with:
            | operator | and |
        And condition 1 of the stored payment provider rule "Card Fee" should have the conditions "zones, guest"
        And condition 1 of condition 1 of the stored payment provider rule "Card Fee" should be configured with:
            | zones | Europe |

    Scenario: Payment fees are stored in the smallest unit of the currency
        Given adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I add the condition "amount"
        And I configure condition 1 with:
            | minAmount | 0   |
            | maxAmount | 100 |
            | gross     | on  |
            | useTotal  | off |
        And I add the action "price"
        And I configure action 1 with:
            | price    | 1.5  |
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
        Then condition 1 of the stored payment provider rule "Card Fee" should be configured with:
            | minAmount | 0     |
            | maxAmount | 10000 |
            | gross     | true  |
            | useTotal  | false |
        And action 1 of the stored payment provider rule "Card Fee" should be configured with:
            | price    | 150  |
            | currency | EURO |
        And action 2 of the stored payment provider rule "Card Fee" should be configured with:
            | amount   | 200  |
            | currency | EURO |
        And action 3 of the stored payment provider rule "Card Fee" should be configured with:
            | amount   | 100  |
            | currency | EURO |

    # Setting "base" of percentage fees and amount conditions (decision 18): new entries are based on the amount paid
    # with the payment provider (after credit vouchers); the select shows it before anything is chosen.
    Scenario: Percentage fees and amount conditions are based on the amount paid with the payment provider by default
        Given adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I add the condition "amount"
        And I configure condition 1 with:
            | minAmount | 10 |
            | maxAmount | 0  |
        And I add the action "additionPercent"
        And I configure action 1 with:
            | percent | 2 |
        Then condition 1 should be configured with:
            | base | Amount paid with the payment provider (after vouchers) |
        And action 1 should be configured with:
            | base | Amount paid with the payment provider (after vouchers) |
        When I save the opened entry
        And I reload the opened entry
        Then action 1 should be configured with:
            | percent | 2                                                      |
            | base    | Amount paid with the payment provider (after vouchers) |
        And condition 1 of the stored payment provider rule "Card Fee" should be configured with:
            | minAmount | 1000          |
            | base      | amount_to_pay |
        And action 1 of the stored payment provider rule "Card Fee" should be configured with:
            | percent | 2             |
            | base    | amount_to_pay |

    Scenario: Basing percentage fees and amount conditions on the full order total
        Given adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I add the condition "amount"
        And I configure condition 1 with:
            | minAmount | 10                                              |
            | maxAmount | 0                                               |
            | base      | Full order total (including what vouchers pay) |
        And I add the action "discountPercent"
        And I configure action 1 with:
            | percent | 3                                               |
            | base    | Full order total (including what vouchers pay) |
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | base | Full order total (including what vouchers pay) |
        And action 1 should be configured with:
            | percent | 3                                               |
            | base    | Full order total (including what vouchers pay) |
        And condition 1 of the stored payment provider rule "Card Fee" should be configured with:
            | base | order_total |
        And action 1 of the stored payment provider rule "Card Fee" should be configured with:
            | percent | 3           |
            | base    | order_total |

    Scenario: A fee stored before the setting existed shows the amount paid with the payment provider
        Given adding a payment-provider-rule named "Card Fee"
        And the payment-provider-rule has a action additional-percent of 2% stored without a base
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        Then action 1 should be configured with:
            | percent | 2                                                      |
            | base    | Amount paid with the payment provider (after vouchers) |

    Scenario: Payment fees are shown the way they have been entered
        Given adding a payment-provider-rule named "Card Fee"
        And the payment-provider-rule has a action price of 3 in currency "EUR"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        Then action 1 should be configured with:
            | price    | 3    |
            | currency | EURO |

    Scenario: Saving a payment provider rule again does not change its amounts
        Given adding a payment-provider-rule named "Card Fee"
        And the payment-provider-rule has a condition amount from "150" to "1000"
        And the payment-provider-rule has a action price of 150 in currency "EUR"
        Then condition 1 of the stored payment provider rule "Card Fee" should be configured with:
            | minAmount | 15000  |
            | maxAmount | 100000 |
        And action 1 of the stored payment provider rule "Card Fee" should be configured with:
            | price | 15000 |
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        Then condition 1 should be configured with:
            | minAmount | 150  |
            | maxAmount | 1000 |
        And action 1 should be configured with:
            | price    | 150  |
            | currency | EURO |
        When I open the "settings" tab of the form
        And I set the "name" field to "Credit Card Fee"
        And I save the opened entry
        And I reload the opened entry
        And I open the "settings" tab of the form
        And I set the "name" field to "Debit Card Fee"
        And I save the opened entry
        Then condition 1 of the stored payment provider rule "Debit Card Fee" should be configured with:
            | minAmount | 15000  |
            | maxAmount | 100000 |
        And action 1 of the stored payment provider rule "Debit Card Fee" should be configured with:
            | price    | 15000 |
            | currency | EURO  |
        When I reload the opened entry
        Then condition 1 should be configured with:
            | minAmount | 150  |
            | maxAmount | 1000 |
        And action 1 should be configured with:
            | price | 150 |

    Scenario: Deleting a payment provider rule
        Given adding a payment-provider-rule named "Card Fee"
        When I open the CoreShop payment provider rules panel
        And I open "Card Fee" in the CoreShop payment provider rules panel
        And I delete "Card Fee" in the CoreShop payment provider rules panel
        Then the CoreShop payment provider rules panel should not list "Card Fee"
        And the CoreShop payment provider rules panel should not have "Card Fee" opened
        And there should be no stored payment provider rule "Card Fee"
