@ui_studio @class_definition
Feature: The CoreShop field types in the class definition editor of Pimcore Studio
    In order to use CoreShop data in my own classes
    As an administrator
    I want to add every CoreShop field type to a class and configure it

    # The scenarios only change a class of their own ("Definitions"), which is removed after
    # every scenario. Field types are addressed by their id, settings by the name of the
    # property of the field definition they are stored in.

    Background:
        Given there is a pimcore class "Definitions"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Every CoreShop field type is offered when adding a field
        When I open the behat-class "Definitions" in the class editor
        Then adding a field to "Layout" should offer the CoreShop field types:
            | coreShopAddressIdentifier          |
            | coreShopCarrier                    |
            | coreShopCarrierMultiselect         |
            | coreShopCartPriceRule              |
            | coreShopCountry                    |
            | coreShopCountryMultiselect         |
            | coreShopCurrency                   |
            | coreShopCurrencyMultiselect        |
            | coreShopDynamicDropdown            |
            | coreShopDynamicDropdownMultiple    |
            | coreShopFilter                     |
            | coreShopItemSelector               |
            | coreShopMoney                      |
            | coreShopMoneyCurrency              |
            | coreShopPaymentProvider            |
            | coreShopPaymentProviderMultiselect |
            | coreShopProductQuantityPriceRules  |
            | coreShopProductSpecificPriceRules  |
            | coreShopProductUnit                |
            | coreShopProductUnitDefinition      |
            | coreShopProductUnitDefinitions     |
            | coreShopRelation                   |
            | coreShopRelations                  |
            | coreShopSerializedData             |
            | coreShopState                      |
            | coreShopStore                      |
            | coreShopStoreMultiselect           |
            | coreShopStoreValues                |
            | coreShopSuperBoxSelect             |
            | coreShopTaxRate                    |
            | coreShopTaxRuleGroup               |

    Scenario: Every CoreShop field type shows its settings and can be saved
        When I open the behat-class "Definitions" in the class editor
        And I add these CoreShop fields to "Layout" in the class editor:
            | type                               | name                    | settings                     |
            | coreShopAddressIdentifier          | addressIdentifier       |                              |
            | coreShopCarrier                    | carrier                 |                              |
            | coreShopCarrierMultiselect         | carriers                |                              |
            | coreShopCartPriceRule              | cartPriceRule           |                              |
            | coreShopCountry                    | country                 |                              |
            | coreShopCountryMultiselect         | countries               |                              |
            | coreShopCurrency                   | currency                |                              |
            | coreShopCurrencyMultiselect        | currencies              |                              |
            | coreShopDynamicDropdown            | dynamicDropdown         | className = CoreShopCategory |
            | coreShopDynamicDropdownMultiple    | dynamicDropdownMultiple | className = CoreShopCategory |
            | coreShopFilter                     | filter                  |                              |
            | coreShopItemSelector               | itemSelector            | className = CoreShopCategory |
            | coreShopMoney                      | money                   |                              |
            | coreShopMoneyCurrency              | moneyCurrency           |                              |
            | coreShopPaymentProvider            | paymentProvider         |                              |
            | coreShopPaymentProviderMultiselect | paymentProviders        |                              |
            | coreShopProductQuantityPriceRules  | quantityPriceRules      |                              |
            | coreShopProductSpecificPriceRules  | specificPriceRules      |                              |
            | coreShopProductUnit                | productUnit             |                              |
            | coreShopProductUnitDefinition      | productUnitDefinition   |                              |
            | coreShopProductUnitDefinitions     | productUnitDefinitions  |                              |
            | coreShopRelation                   | relation                | stack = coreshop.product     |
            | coreShopRelations                  | relations               | stack = coreshop.category    |
            | coreShopSerializedData             | serializedData          |                              |
            | coreShopState                      | state                   |                              |
            | coreShopStore                      | store                   |                              |
            | coreShopStoreMultiselect           | stores                  |                              |
            | coreShopStoreValues                | storeValues             |                              |
            | coreShopSuperBoxSelect             | superBoxSelect          | className = CoreShopCategory |
            | coreShopTaxRate                    | taxRate                 |                              |
            | coreShopTaxRuleGroup               | taxRuleGroup            |                              |
        Then every added field should have shown its settings
        When I save the class definition
        Then the behat-class "Definitions" should have the fields:
            | addressIdentifier       | coreShopAddressIdentifier          |
            | carrier                 | coreShopCarrier                    |
            | carriers                | coreShopCarrierMultiselect         |
            | cartPriceRule           | coreShopCartPriceRule              |
            | country                 | coreShopCountry                    |
            | countries               | coreShopCountryMultiselect         |
            | currency                | coreShopCurrency                   |
            | currencies              | coreShopCurrencyMultiselect        |
            | dynamicDropdown         | coreShopDynamicDropdown            |
            | dynamicDropdownMultiple | coreShopDynamicDropdownMultiple    |
            | filter                  | coreShopFilter                     |
            | itemSelector            | coreShopItemSelector               |
            | money                   | coreShopMoney                      |
            | moneyCurrency           | coreShopMoneyCurrency              |
            | paymentProvider         | coreShopPaymentProvider            |
            | paymentProviders        | coreShopPaymentProviderMultiselect |
            | quantityPriceRules      | coreShopProductQuantityPriceRules  |
            | specificPriceRules      | coreShopProductSpecificPriceRules  |
            | productUnit             | coreShopProductUnit                |
            | productUnitDefinition   | coreShopProductUnitDefinition      |
            | productUnitDefinitions  | coreShopProductUnitDefinitions     |
            | relation                | coreShopRelation                   |
            | relations               | coreShopRelations                  |
            | serializedData          | coreShopSerializedData             |
            | state                   | coreShopState                      |
            | store                   | coreShopStore                      |
            | stores                  | coreShopStoreMultiselect           |
            | storeValues             | coreShopStoreValues                |
            | superBoxSelect          | coreShopSuperBoxSelect             |
            | taxRate                 | coreShopTaxRate                    |
            | taxRuleGroup            | coreShopTaxRuleGroup               |

    Scenario: Changing the settings of a money field
        When I open the behat-class "Definitions" in the class editor
        And I add a "coreShopMoney" field to "Layout" in the class editor
        Then the class editor should show the settings of a "CoreShop Money" field
        And the field should have the settings "name, title, defaultValue, minValue, maxValue, nullable"
        When I set the field setting "minValue" to "100"
        And I set the field setting "maxValue" to "100000"
        And I set the field setting "nullable" to "true"
        And I set the field setting "title" to "Price"
        And I set the field setting "name" to "price"
        And I save the class definition
        Then the field "price" of the behat-class "Definitions" should have the settings:
            | fieldtype | coreShopMoney |
            | title     | Price         |
            | minValue  | 100           |
            | maxValue  | 100000        |
            | nullable  | true          |
        When I reload the class definition
        And I select the field "price" in the class editor
        Then the field setting "minValue" should be "100"
        And the field setting "maxValue" should be "100000"
        And the field setting "nullable" should be "true"

    Scenario: Restricting a CoreShop relation to a resource
        When I open the behat-class "Definitions" in the class editor
        And I add a "coreShopRelation" field to "Layout" in the class editor
        Then the class editor should show the settings of a "CoreShop Relation" field
        When I set the field setting "stack" to "coreshop.product"
        And I set the field setting "returnConcrete" to "true"
        And I set the field setting "name" to "product"
        And I save the class definition
        Then the field "product" of the behat-class "Definitions" should have the settings:
            | fieldtype      | coreShopRelation |
            | stack          | coreshop.product |
            | returnConcrete | true             |
        When I reload the class definition
        And I select the field "product" in the class editor
        Then the field setting "stack" should be "coreshop.product"
        And the field setting "returnConcrete" should be "true"

    # The PHP field definitions of these types build their PHP types from one setting and cannot
    # be saved without it: Studio marks the field as invalid instead of sending it.
    Scenario Outline: A CoreShop field that needs a setting cannot be saved without it
        When I open the behat-class "Definitions" in the class editor
        And I add a "<type>" field to "Layout" in the class editor
        And I set the field setting "name" to "incomplete"
        And I try to save the class definition
        Then the class definition should not have been saved
        And the class editor should show the error "Field definitions have errors"
        And the behat-class "Definitions" should not have the field "incomplete"

        Examples:
            | type                            |
            | coreShopRelation                |
            | coreShopRelations               |
            | coreShopDynamicDropdown         |
            | coreShopDynamicDropdownMultiple |
            | coreShopItemSelector            |
            | coreShopSuperBoxSelect          |
