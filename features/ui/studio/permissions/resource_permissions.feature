@ui_studio @permissions
Feature: The lists, the configuration and the actions of every CoreShop area need the permission of the area
    In order to keep the master data and the rules of the shop away from users who must not see them
    As an administrator
    I want every request about an area to be refused without the permission of the area

    # The requests are sent from the browser with the session of the user who is logged in (see
    # api_permissions.feature). Each area has one permission (`coreshop_permission_<area>`) for
    # everything in it: the list of its panel, the configuration the panel loads, every change. Only
    # `…/list-options` (the entries as options for the selects of other areas) is open to every user.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a zone "Europe"
        And the site has a state "Upper Austria" in country "Austria"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a carrier "Post"
        And adding a shipping rule named "Free Shipping"
        And the site has a payment provider "Bankwire" using factory "Bankwire"
        And adding a payment-provider-rule named "Bankwire Fee"
        And adding a cart price rule named "Summer Sale"
        And adding a product price rule named "Winter Sale"
        And the site has a product-unit "Piece"
        And the site has a notification rule "Order Mail" for "order"
        And the site has a notification rule "Shipment Mail" for "shipment"
        And the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
        And the site has a filter "Shoes" for index "catalog"
        And the site has an address identifier "shipping"

    Scenario: A user without the permission of an area reaches nothing of it
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_messenger"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                                                         | body                                                                                        |
            | GET    | coreshop/countries/list                                                      |                                                                                             |
            | GET    | coreshop/countries/list-active                                               |                                                                                             |
            | GET    | coreshop/zones/list                                                          |                                                                                             |
            | GET    | coreshop/states/list                                                         |                                                                                             |
            | GET    | coreshop/currencies/list                                                     |                                                                                             |
            | GET    | coreshop/exchange_rates/list                                                 |                                                                                             |
            | GET    | coreshop/stores/list                                                         |                                                                                             |
            | GET    | coreshop/stores/list-sites                                                   |                                                                                             |
            | GET    | coreshop/tax_rates/list                                                      |                                                                                             |
            | GET    | coreshop/tax_rule_groups/list                                                |                                                                                             |
            | GET    | coreshop/tax_rule_groups/list-rules?id={id:tax rule group:AT}                |                                                                                             |
            | GET    | coreshop/carriers/list                                                       |                                                                                             |
            | GET    | coreshop/carriers/get-config                                                 |                                                                                             |
            | GET    | coreshop/shipping_rules/list                                                 |                                                                                             |
            | GET    | coreshop/shipping_rules/get-config                                           |                                                                                             |
            | GET    | coreshop/payment_providers/list                                              |                                                                                             |
            | GET    | coreshop/payment_providers/get-config                                        |                                                                                             |
            | GET    | coreshop/payment_provider_rules/list                                         |                                                                                             |
            | GET    | coreshop/payment_provider_rules/get-config                                   |                                                                                             |
            | GET    | coreshop/cart_price_rules/list                                               |                                                                                             |
            | GET    | coreshop/cart_price_rules/list-voucher-rules                                 |                                                                                             |
            | GET    | coreshop/cart_price_rules/get-config                                         |                                                                                             |
            | GET    | coreshop/cart_price_rules/get-cart-item-config                               |                                                                                             |
            | GET    | coreshop/product_price_rules/list                                            |                                                                                             |
            | GET    | coreshop/product_price_rules/get-config                                      |                                                                                             |
            | GET    | coreshop/product_units/list                                                  |                                                                                             |
            | GET    | coreshop/notification_rules/list                                             |                                                                                             |
            | GET    | coreshop/notification_rules/get-config                                       |                                                                                             |
            | POST   | coreshop/notification_rules/sort                                             | rule={id:notification rule:Shipment Mail}&toRule={id:notification rule:Order Mail}&position=before |
            | GET    | coreshop/indices/list                                                        |                                                                                             |
            | GET    | coreshop/indices/get-types                                                   |                                                                                             |
            | GET    | coreshop/indices/get-config                                                  |                                                                                             |
            | GET    | coreshop/indices/get-opensearch-clients                                      |                                                                                             |
            | GET    | coreshop/indices/get-class-definition-for-field-selection?class=CoreShopProduct |                                                                                          |
            | GET    | coreshop/filters/list                                                        |                                                                                             |
            | GET    | coreshop/filters/get-config                                                  |                                                                                             |
            | GET    | coreshop/filters/get-fields-for-index?index={id:index:catalog}               |                                                                                             |
            | GET    | coreshop/filters/get-values-for-filter-field?index={id:index:catalog}&field=name |                                                                                         |
            | GET    | coreshop/customers/folder-configuration                                      |                                                                                             |
            | GET    | coreshop/customer_groups/folder-configuration                                |                                                                                             |
            | GET    | coreshop/address_identifiers/list                                            |                                                                                             |
            | POST   | coreshop/address_identifiers/add                                             | name=billing                                                                                |
            | GET    | coreshop/product_unit_definitions/list                                       |                                                                                             |
        And the stored notification rule "Order Mail" should have:
            | sort | 1 |
        And the stored notification rule "Shipment Mail" should have:
            | sort | 2 |
        And there should be no stored address identifier "billing"

    Scenario Outline: A user with the permission of an area reaches its lists and its configuration
        Given there is a Pimcore Studio user "clerk" with the permission "<permission>"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path   |
            | GET    | <path> |

        Examples:
            | permission                                 | path                                                                            |
            | coreshop_permission_country                | coreshop/countries/list                                                         |
            | coreshop_permission_country                | coreshop/countries/list-active                                                  |
            | coreshop_permission_zone                   | coreshop/zones/list                                                             |
            | coreshop_permission_state                  | coreshop/states/list                                                            |
            | coreshop_permission_currency               | coreshop/currencies/list                                                        |
            | coreshop_permission_exchange_rate          | coreshop/exchange_rates/list                                                    |
            | coreshop_permission_store                  | coreshop/stores/list                                                            |
            | coreshop_permission_store                  | coreshop/stores/list-sites                                                      |
            | coreshop_permission_tax_rate               | coreshop/tax_rates/list                                                         |
            | coreshop_permission_tax_rule_group         | coreshop/tax_rule_groups/list                                                   |
            | coreshop_permission_tax_rule_group         | coreshop/tax_rule_groups/list-rules?id={id:tax rule group:AT}                   |
            | coreshop_permission_carrier                | coreshop/carriers/list                                                          |
            | coreshop_permission_carrier                | coreshop/carriers/get-config                                                    |
            | coreshop_permission_shipping_rule          | coreshop/shipping_rules/list                                                    |
            | coreshop_permission_shipping_rule          | coreshop/shipping_rules/get-config                                              |
            | coreshop_permission_payment_provider       | coreshop/payment_providers/list                                                 |
            | coreshop_permission_payment_provider       | coreshop/payment_providers/get-config                                           |
            | coreshop_permission_payment_provider_rule  | coreshop/payment_provider_rules/list                                            |
            | coreshop_permission_payment_provider_rule  | coreshop/payment_provider_rules/get-config                                      |
            | coreshop_permission_cart_price_rule        | coreshop/cart_price_rules/list                                                  |
            | coreshop_permission_cart_price_rule        | coreshop/cart_price_rules/list-voucher-rules                                    |
            | coreshop_permission_cart_price_rule        | coreshop/cart_price_rules/get-config                                            |
            | coreshop_permission_cart_price_rule        | coreshop/cart_price_rules/get-cart-item-config                                  |
            | coreshop_permission_product_price_rule     | coreshop/product_price_rules/list                                               |
            | coreshop_permission_product_price_rule     | coreshop/product_price_rules/get-config                                         |
            | coreshop_permission_product_unit           | coreshop/product_units/list                                                     |
            | coreshop_permission_notification           | coreshop/notification_rules/list                                                |
            | coreshop_permission_notification           | coreshop/notification_rules/get-config                                          |
            | coreshop_permission_index                  | coreshop/indices/list                                                           |
            | coreshop_permission_index                  | coreshop/indices/get-types                                                      |
            | coreshop_permission_index                  | coreshop/indices/get-config                                                     |
            | coreshop_permission_index                  | coreshop/indices/get-opensearch-clients                                         |
            | coreshop_permission_index                  | coreshop/indices/get-class-definition-for-field-selection?class=CoreShopProduct |
            | coreshop_permission_filter                 | coreshop/filters/list                                                           |
            | coreshop_permission_filter                 | coreshop/filters/get-config                                                     |
            | coreshop_permission_filter                 | coreshop/filters/get-fields-for-index?index={id:index:catalog}                  |
            | coreshop_permission_customer_list          | coreshop/customers/folder-configuration                                         |
            | coreshop_permission_customer_group_list    | coreshop/customer_groups/folder-configuration                                   |
            | coreshop_permission_settings               | coreshop/configurations/list                                                    |

    Scenario: A user with the permission for notification rules sorts them
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_notification"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should answer these requests with success:
            | method | path                            | body                                                                                                |
            | POST   | coreshop/notification_rules/sort | rule={id:notification rule:Shipment Mail}&toRule={id:notification rule:Order Mail}&position=before |
        And the stored notification rule "Shipment Mail" should have:
            | sort | 1 |
        And the stored notification rule "Order Mail" should have:
            | sort | 2 |

    # Address identifiers and the unit definitions of products have no area a user could be given
    # the permission for: only administrators reach them (the unit definitions of a product are
    # edited in the product, the address identifiers in the fields of an address).
    Scenario: Only administrators reach the resources that belong to no area
        Given I am logged in to Pimcore Studio as an administrator
        Then the Studio API should accept these requests:
            | method | path                                   |
            | GET    | coreshop/address_identifiers/list      |
            | GET    | coreshop/product_unit_definitions/list |
