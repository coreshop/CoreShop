@ui_studio @object_fields
Feature: The CoreShop select field types in the object editor of Pimcore Studio
    In order to assign CoreShop resources to my own data objects
    As an administrator
    I want every CoreShop select field to show, change and store its value

    # No installed class uses most of these field types in an editable way (the fields of orders
    # are read-only), so the scenarios give a class of their own one field of every type.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a currency "US Dollar" with iso "USD"
        And the site has a country "Germany" with currency "EUR"
        And the site has a store "Germany" with country "Germany" and currency "EUR"
        And the site has a state "Tyrol" in country "Austria"
        And the site has a state "Vienna" in country "Austria"
        And the site has an address identifier "billing"
        And the site has an address identifier "delivery"
        And the site has a carrier "Post"
        And the site has a carrier "DHL"
        And the site has a payment provider "Bankwire" using factory "offline"
        And the site has a payment provider "Invoice" using factory "offline"
        And the site has a tax rate "Reduced" with "10%" rate
        And the site has a tax rate "Standard" with "20%" rate
        And the site has a tax rule group "Food"
        And the site has a tax rule group "Goods"
        And the site has a product-unit "Piece"
        And the site has a product-unit "Carton"
        And adding a cart price rule named "Summer"
        And adding a cart price rule named "Winter"
        And there is a pimcore class "Fields"
        And the definition has the CoreShop fields:
            | country           | coreShopCountry                    |  |
            | countries         | coreShopCountryMultiselect         |  |
            | state             | coreShopState                      |  |
            | addressIdentifier | coreShopAddressIdentifier          |  |
            | currency          | coreShopCurrency                   |  |
            | currencies        | coreShopCurrencyMultiselect        |  |
            | store             | coreShopStore                      |  |
            | stores            | coreShopStoreMultiselect           |  |
            | carrier           | coreShopCarrier                    |  |
            | carriers          | coreShopCarrierMultiselect         |  |
            | paymentProvider   | coreShopPaymentProvider            |  |
            | paymentProviders  | coreShopPaymentProviderMultiselect |  |
            | taxRate           | coreShopTaxRate                    |  |
            | taxRuleGroup      | coreShopTaxRuleGroup               |  |
            | cartPriceRule     | coreShopCartPriceRule              |  |
            | productUnit       | coreShopProductUnit                |  |
        And there is an instance of behat-class "Fields" with key "fields"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: An object with a field of every CoreShop select type opens without errors
        When I open the object-instance in the object editor
        Then the object editor should show no errors
        And the object field "country" should be empty
        And the object field "countries" should be empty
        And the object field "carrier" should be empty

    Scenario Outline: A <type> field shows, changes and stores its value
        Given the object-instance has "<stored>" in the CoreShop field "<field>"
        When I open the object-instance in the object editor
        Then the object field "<field>" should be "<shown as>"
        And the object field "<field>" should offer "<offered>"
        When I select "<offered>" in the object field "<field>"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | <field> | <chosen> |
        When I reload the object
        Then the object field "<field>" should be "<offered>"

        Examples:
            | type                      | field             | stored   | shown as        | offered          | chosen    |
            | coreShopCountry           | country           | Austria  | Austria         | Germany          | Germany   |
            | coreShopState             | state             | Tyrol    | Tyrol (Austria) | Vienna (Austria) | Vienna    |
            | coreShopAddressIdentifier | addressIdentifier | billing  | billing         | delivery         | delivery  |
            | coreShopCurrency          | currency          | EURO     | EURO            | US Dollar        | US Dollar |
            | coreShopStore             | store             | Austria  | Austria         | Germany          | Germany   |
            | coreShopCarrier           | carrier           | Post     | Post            | DHL              | DHL       |
            | coreShopPaymentProvider   | paymentProvider   | Bankwire | Bankwire        | Invoice          | Invoice   |
            | coreShopTaxRate           | taxRate           | Reduced  | Reduced         | Standard         | Standard  |
            | coreShopTaxRuleGroup      | taxRuleGroup      | Food     | Food            | Goods            | Goods     |
            | coreShopCartPriceRule     | cartPriceRule     | Summer   | Summer          | Winter           | Winter    |
            | coreShopProductUnit       | productUnit       | Piece    | Piece           | Carton           | Carton    |

    Scenario Outline: A <type> field can be emptied
        Given the object-instance has "<stored>" in the CoreShop field "<field>"
        When I open the object-instance in the object editor
        And I clear the object field "<field>"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | <field> |  |
        When I reload the object
        Then the object field "<field>" should be empty

        Examples:
            | type                      | field             | stored   |
            | coreShopCountry           | country           | Austria  |
            | coreShopState             | state             | Tyrol    |
            | coreShopAddressIdentifier | addressIdentifier | billing  |
            | coreShopCurrency          | currency          | EURO     |
            | coreShopStore             | store             | Austria  |
            | coreShopCarrier           | carrier           | Post     |
            | coreShopPaymentProvider   | paymentProvider   | Bankwire |
            | coreShopTaxRate           | taxRate           | Reduced  |
            | coreShopTaxRuleGroup      | taxRuleGroup      | Food     |
            | coreShopCartPriceRule     | cartPriceRule     | Summer   |
            | coreShopProductUnit       | productUnit       | Piece    |

    Scenario Outline: A <type> field shows, changes and stores several values
        Given the object-instance has "<stored>" in the CoreShop field "<field>"
        When I open the object-instance in the object editor
        Then the object field "<field>" should be "<stored>"
        When I select "<added>" in the object field "<field>"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | <field> | <stored>, <added> |
        When I reload the object
        Then the object field "<field>" should be "<stored>, <added>"
        When I deselect "<stored>" in the object field "<field>"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | <field> | <added> |
        When I reload the object
        Then the object field "<field>" should be "<added>"

        Examples:
            | type                               | field            | stored   | added     |
            | coreShopCountryMultiselect         | countries        | Austria  | Germany   |
            | coreShopCurrencyMultiselect        | currencies       | EURO     | US Dollar |
            | coreShopStoreMultiselect           | stores           | Austria  | Germany   |
            | coreShopCarrierMultiselect         | carriers         | Post     | DHL       |
            | coreShopPaymentProviderMultiselect | paymentProviders | Bankwire | Invoice   |

    Scenario Outline: A <type> field can be emptied
        Given the object-instance has "<stored>" in the CoreShop field "<field>"
        When I open the object-instance in the object editor
        And I deselect "<stored>" in the object field "<field>"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | <field> |  |
        When I reload the object
        Then the object field "<field>" should be empty

        Examples:
            | type                               | field            | stored   |
            | coreShopCountryMultiselect         | countries        | Austria  |
            | coreShopCurrencyMultiselect        | currencies       | EURO     |
            | coreShopStoreMultiselect           | stores           | Austria  |
            | coreShopCarrierMultiselect         | carriers         | Post     |
            | coreShopPaymentProviderMultiselect | paymentProviders | Bankwire |
