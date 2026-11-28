@ui_studio @payment
Feature: Assigning payment provider rules to payment providers in Pimcore Studio
    In order to calculate what a payment method costs
    As an administrator
    I want to assign payment provider rules to a payment provider in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a payment provider "Bankwire" using factory "offline"
        And adding a payment-provider-rule named "Card Fee"
        And adding a payment-provider-rule named "Invoice Fee"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Assigning payment provider rules to a payment provider
        When I open the CoreShop payment providers panel
        And I open "Bankwire" in the CoreShop payment providers panel
        And I open the "rules" tab of the form
        Then the "paymentProviderRules" field should have 0 rows
        When I add a row to the "paymentProviderRules" field
        And I select "Card Fee" in the "paymentProviderRules[1].paymentProviderRule" field
        And I set the "paymentProviderRules[1].priority" field to "10"
        And I add a row to the "paymentProviderRules" field
        And I select "Invoice Fee" in the "paymentProviderRules[2].paymentProviderRule" field
        And I set the "paymentProviderRules[2].priority" field to "20"
        And I switch on the "paymentProviderRules[2].stopPropagation" field
        And I save the opened entry
        And I reload the opened entry
        And I open the "rules" tab of the form
        Then the "paymentProviderRules" field should have 2 rows
        And the "paymentProviderRules[1].paymentProviderRule" field should be "Card Fee"
        And the "paymentProviderRules[1].priority" field should be "10"
        And the "paymentProviderRules[1].stopPropagation" field should be switched off
        And the "paymentProviderRules[2].paymentProviderRule" field should be "Invoice Fee"
        And the "paymentProviderRules[2].priority" field should be "20"
        And the "paymentProviderRules[2].stopPropagation" field should be switched on
        And the stored payment provider "Bankwire" should have:
            | paymentProviderRules[0].paymentProviderRule.name | Card Fee    |
            | paymentProviderRules[0].priority                 | 10          |
            | paymentProviderRules[0].stopPropagation          | false       |
            | paymentProviderRules[1].paymentProviderRule.name | Invoice Fee |
            | paymentProviderRules[1].priority                 | 20          |
            | paymentProviderRules[1].stopPropagation          | true        |

    Scenario: Seeing and removing the payment provider rules of a payment provider
        Given the payment-provider-rule "Card Fee" belongs to payment provider "Bankwire"
        And the payment-provider-rule "Invoice Fee" belongs to payment provider "Bankwire"
        When I open the CoreShop payment providers panel
        And I open "Bankwire" in the CoreShop payment providers panel
        And I open the "rules" tab of the form
        Then the "paymentProviderRules" field should have 2 rows
        And the "paymentProviderRules[1].paymentProviderRule" field should be "Card Fee"
        And the "paymentProviderRules[2].paymentProviderRule" field should be "Invoice Fee"
        When I remove row 1 from the "paymentProviderRules" field
        And I save the opened entry
        And I reload the opened entry
        And I open the "rules" tab of the form
        Then the "paymentProviderRules" field should have 1 row
        And the "paymentProviderRules[1].paymentProviderRule" field should be "Invoice Fee"
        And the stored payment provider "Bankwire" should have:
            | paymentProviderRules[0].paymentProviderRule.name | Invoice Fee |
