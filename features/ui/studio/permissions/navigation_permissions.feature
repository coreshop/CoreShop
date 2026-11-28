@ui_studio @permissions
Feature: The CoreShop navigation follows the permissions of a Studio user
    In order to let staff work only on what they are responsible for
    As an administrator
    I want a Studio user to see exactly the CoreShop entries his permissions allow

    # One example per CoreShop permission (users_permission_definitions, category
    # coreshop_permission_group_coreshop): the entries of the main navigation (MainMenuBuilder)
    # that need it. "About CoreShop" needs no permission, "Reports" needs Pimcore's permission
    # "reports" (the CoreShop reports were Pimcore custom reports in the classic admin).
    Scenario Outline: A user with one CoreShop permission sees exactly its entries
        Given there is a Pimcore Studio user "clerk" with the permission "<permission>"
        And I am logged in to Pimcore Studio as "clerk"
        Then the "CoreShop" navigation entry should lead to exactly "<entries>"

        Examples:
            | permission                                 | entries                                                             |
            |                                            | About CoreShop                                                      |
            | coreshop_permission_order_detail           | Order by Number, About CoreShop                                     |
            | coreshop_permission_settings               | Settings, About CoreShop                                            |
            | coreshop_permission_cart_price_rule        | Price Rules > Cart Price Rules, About CoreShop                      |
            | coreshop_permission_product_price_rule     | Price Rules > Product Price Rules, About CoreShop                   |
            | coreshop_permission_country                | Localization > Countries, About CoreShop                            |
            | coreshop_permission_state                  | Localization > States, About CoreShop                               |
            | coreshop_permission_currency               | Localization > Currencies, About CoreShop                           |
            | coreshop_permission_exchange_rate          | Localization > Exchange Rates, About CoreShop                       |
            | coreshop_permission_zone                   | Localization > Zones, About CoreShop                                |
            | coreshop_permission_tax_rate               | Localization > Taxes, About CoreShop                                |
            | coreshop_permission_tax_rule_group         | Localization > Tax Rules, About CoreShop                            |
            | coreshop_permission_order_list             | Order > Orders, About CoreShop                                      |
            | coreshop_permission_order_create           | Order > Create Order, About CoreShop                                |
            | coreshop_permission_quote_list             | Order > Quotes, About CoreShop                                      |
            | coreshop_permission_quote_create           | Order > Create Quote, About CoreShop                                |
            | coreshop_permission_cart_list              | Order > Carts, About CoreShop                                        |
            | coreshop_permission_cart_create            | Order > Create Cart, About CoreShop                                 |
            | coreshop_permission_carrier                | Shipping > Carriers, About CoreShop                                 |
            | coreshop_permission_shipping_rule          | Shipping > Shipping Rules, About CoreShop                           |
            | coreshop_permission_notification           | Notification Rules, About CoreShop                                  |
            | coreshop_permission_index                  | Product > Indices, About CoreShop                                   |
            | coreshop_permission_filter                 | Product > Filter, About CoreShop                                    |
            | coreshop_permission_product_unit           | Product > Product Units, About CoreShop                             |
            | coreshop_permission_customer_list          | Customer > Customers, About CoreShop                                |
            | coreshop_permission_customer_group_list    | Customer > Customer Groups, About CoreShop                          |
            | coreshop_permission_ctc_assign_to_new      | Customer > Assign Customer to new Company, About CoreShop            |
            | coreshop_permission_ctc_assign_to_existing | Customer > Assign Customer to existing Company, About CoreShop       |
            | coreshop_permission_payment_provider       | Payment Providers > Payment Providers, About CoreShop               |
            | coreshop_permission_payment_provider_rule  | Payment Providers > Payment Provider Rules, About CoreShop          |
            | coreshop_permission_store                  | Stores, About CoreShop                                              |
            | coreshop_permission_messenger              | Messenger, About CoreShop                                           |
            | reports                                    | Reports, About CoreShop                                             |
            | coreshop_permission_quote_detail           | About CoreShop                                                      |
            | coreshop_permission_cart_detail            | About CoreShop                                                      |

    Scenario: Permissions add up
        Given there is a Pimcore Studio user "clerk" with the permissions "coreshop_permission_country, coreshop_permission_zone, coreshop_permission_order_list, coreshop_permission_settings"
        And I am logged in to Pimcore Studio as "clerk"
        Then the "CoreShop" navigation entry should lead to exactly "Settings, Localization > Countries, Localization > Zones, Order > Orders, About CoreShop"

    Scenario: A user gets the permissions of his roles
        Given there is a Pimcore Studio role "Sales" with the permissions "coreshop_permission_order_list, coreshop_permission_quote_list"
        And there is a Pimcore Studio role "Localization" with the permission "coreshop_permission_currency"
        And there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_store"
        And the Pimcore Studio user "clerk" has the roles "Sales, Localization"
        And I am logged in to Pimcore Studio as "clerk"
        Then the "CoreShop" navigation entry should lead to exactly "Localization > Currencies, Order > Orders, Order > Quotes, Stores, About CoreShop"

    Scenario: A user who may see everything sees the same navigation as an administrator
        Given there is a Pimcore Studio user "clerk" with the permissions "coreshop_permission_order_detail, coreshop_permission_settings, coreshop_permission_cart_price_rule, coreshop_permission_product_price_rule, coreshop_permission_country, coreshop_permission_state, coreshop_permission_currency, coreshop_permission_exchange_rate, coreshop_permission_zone, coreshop_permission_tax_rate, coreshop_permission_tax_rule_group, coreshop_permission_order_list, coreshop_permission_order_create, coreshop_permission_quote_list, coreshop_permission_quote_create, coreshop_permission_cart_list, coreshop_permission_cart_create, coreshop_permission_carrier, coreshop_permission_shipping_rule, coreshop_permission_notification, coreshop_permission_index, coreshop_permission_filter, coreshop_permission_product_unit, coreshop_permission_customer_list, coreshop_permission_customer_group_list, coreshop_permission_ctc_assign_to_new, coreshop_permission_ctc_assign_to_existing, coreshop_permission_payment_provider, coreshop_permission_payment_provider_rule, coreshop_permission_store, coreshop_permission_messenger, reports"
        And I am logged in to Pimcore Studio as "clerk"
        Then the "CoreShop" navigation entry should lead to exactly "Order by Number, Settings, Price Rules > Cart Price Rules, Price Rules > Product Price Rules, Localization > Countries, Localization > States, Localization > Currencies, Localization > Exchange Rates, Localization > Zones, Localization > Taxes, Localization > Tax Rules, Order > Orders, Order > Create Order, Order > Quotes, Order > Create Quote, Order > Carts, Order > Create Cart, Shipping > Carriers, Shipping > Shipping Rules, Notification Rules, Product > Indices, Product > Filter, Product > Product Units, Customer > Customers, Customer > Customer Groups, Customer > Assign Customer to new Company, Customer > Assign Customer to existing Company, Payment Providers > Payment Providers, Payment Providers > Payment Provider Rules, Stores, Reports, Messenger, About CoreShop"
