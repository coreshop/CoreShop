@ui_studio @permissions
Feature: The CoreShop Studio API refuses what a user may not do
    In order to keep data away from users who must not see or change it
    As an administrator
    I want the Studio API to answer 403 to every request a user lacks the permission for

    # The requests are sent from the browser with the session of the user who is logged in, the
    # way a hand-written request or a deep link would. Every scenario also sends a request the
    # user is allowed to: the refusals are about the permission, not about the session.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a zone "Europe"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the carrier has the tax rule group "AT"
        And the site has a product "T-Shirt" priced at 2000
        And the product has the tax rule group "AT"
        And the site has a payment provider "Bankwire" using factory "Bankwire"
        And adding a cart price rule named "Summer Sale"
        And adding a product price rule named "Winter Sale"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I add the product "T-Shirt" x 2 to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I create an order from my cart

    Scenario: Master data of another area can neither be read nor changed
        Given the site has a currency "US Dollar" with iso "USD"
        And there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_zone"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                                     |
            | GET    | coreshop/zones/get?id={id:zone:Europe}   |
        And the Studio API should refuse these requests:
            | method | path                                              | body          |
            | GET    | coreshop/countries/get?id={id:country:Austria}    |               |
            | POST   | coreshop/countries/save?id={id:country:Austria}   | isoCode=XX    |
            | POST   | coreshop/countries/add                            | name=Atlantis |
            | DELETE | coreshop/countries/delete?id={id:country:Austria} |               |
            | GET    | coreshop/currencies/get?id={id:currency:EURO}     |               |
            | POST   | coreshop/exchange_rates/save                      | fromCurrency={id:currency:EURO}&toCurrency={id:currency:US Dollar}&exchangeRate=2 |
            | GET    | coreshop/stores/get?id={id:store:Austria}         |               |
        And there should be a stored country "Austria"
        And there should be no stored country "Atlantis"
        And there should be no stored exchange rate from "EURO" to "US Dollar"

    # The counterpart of the refused exchange rate above: the same request stores the rate for a
    # user with the permission, the refusal is about the permission and not about the request.
    Scenario: An exchange rate can be stored through the API with the permission
        Given the site has a currency "US Dollar" with iso "USD"
        And there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_exchange_rate"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                         | body                                                                            |
            | POST   | coreshop/exchange_rates/save | fromCurrency={id:currency:EURO}&toCurrency={id:currency:US Dollar}&exchangeRate=2 |
        And there should be a stored exchange rate of "2" from "EURO" to "US Dollar"

    # `…/list` returns the entries the way the panel of the area shows them: like every other action
    # of a resource it needs the permission of the area.
    Scenario: Master data of another area cannot be listed
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_zone"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                |
            | GET    | coreshop/zones/list |
        And the Studio API should refuse these requests:
            | method | path                             |
            | GET    | coreshop/countries/list          |
            | GET    | coreshop/currencies/list         |
            | GET    | coreshop/stores/list             |
            | GET    | coreshop/cart_price_rules/list   |
            | GET    | coreshop/payment_providers/list  |
            | GET    | coreshop/carriers/list           |

    # The selects and groups of other areas (the stores of a product, the countries of an address,
    # the zones the countries panel groups by) read `…/list-options`: every Studio user may, and it
    # answers no more than what identifies an entry.
    Scenario: Every user reads the entries of every area as options for selects
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_zone"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                                    |
            | GET    | coreshop/countries/list-options         |
            | GET    | coreshop/currencies/list-options        |
            | GET    | coreshop/stores/list-options            |
            | GET    | coreshop/tax_rule_groups/list-options   |
            | GET    | coreshop/cart_price_rules/list-options  |
            | GET    | coreshop/payment_providers/list-options |
            | GET    | coreshop/carriers/list-options          |
        And the Studio API should answer "coreshop/countries/list-options" with entries of only the fields "id, name, isoCode, active"
        And the Studio API should answer "coreshop/currencies/list-options" with entries of only the fields "id, name, isoCode, symbol"
        And the Studio API should answer "coreshop/stores/list-options" with entries of only the fields "id, name"
        And the Studio API should answer "coreshop/tax_rule_groups/list-options" with entries of only the fields "id, name, active"
        And the Studio API should answer "coreshop/cart_price_rules/list-options" with entries of only the fields "id, name, active"
        And the Studio API should answer "coreshop/payment_providers/list-options" with entries of only the fields "id, identifier, name, active"
        And the Studio API should answer "coreshop/carriers/list-options" with entries of only the fields "id, identifier, name"

    Scenario: The rules of another engine and their voucher codes can neither be read nor changed
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_product_price_rule"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                                                                |
            | GET    | coreshop/product_price_rules/get?id={id:product price rule:Winter Sale} |
        And the Studio API should refuse these requests:
            | method | path                                                                                      | body                                                                                                  |
            | GET    | coreshop/cart_price_rules/get?id={id:cart price rule:Summer Sale}                         |                                                                                                       |
            | POST   | coreshop/cart_price_rules/save?id={id:cart price rule:Summer Sale}                        | active=1                                                                                              |
            | DELETE | coreshop/cart_price_rules/delete?id={id:cart price rule:Summer Sale}                      |                                                                                                       |
            | GET    | coreshop/cart_price_rules/get-voucher-codes?cartPriceRule={id:cart price rule:Summer Sale} |                                                                                                       |
            | POST   | coreshop/cart_price_rules/create-voucher-code                                             | code=FREE-FOR-ALL&cartPriceRule={id:cart price rule:Summer Sale}                                      |
            | POST   | coreshop/cart_price_rules/generate-voucher-codes                                          | amount=5&length=8&format=alphanumeric&hyphensOn=0&cartPriceRule={id:cart price rule:Summer Sale}      |
            | GET    | coreshop/cart_price_rules/export-voucher-codes?cartPriceRule={id:cart price rule:Summer Sale} |                                                                                                   |
        And there should be a stored cart price rule "Summer Sale"
        And there should be 0 entries of the stored voucher code

    Scenario: An order can neither be read nor changed without the permission to see its details
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_list"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                                           | body                                                                     |
            | GET    | coreshop/order/detail?id={id:order:1}                          |                                                                          |
            | POST   | coreshop/order/update-order-state                              | o_id={id:order:1}&transition=cancel                                      |
            | GET    | coreshop/order-comment/list?id={id:order:1}                    |                                                                          |
            | POST   | coreshop/order-comment/add                                     | id={id:order:1}&comment=Hello                                            |
            | GET    | coreshop/order-payment/add-payment                             |                                                                          |
            | POST   | coreshop/order-payment/add-payment                             | id={id:order:1}&amount=10&paymentProvider={id:payment provider:Bankwire} |
            | GET    | coreshop/order-invoice/get-invoice-able-items?id={id:order:1}  |                                                                          |
            | POST   | coreshop/order-invoice/create-invoice                          | id={id:order:1}                                                          |
            | GET    | coreshop/order-invoice/create-invoice?id={id:order:1}          |                                                                          |
            | GET    | coreshop/order-shipment/get-ship-able-items?id={id:order:1}    |                                                                          |
            | POST   | coreshop/order-shipment/create-shipment                        | id={id:order:1}                                                          |
            | GET    | coreshop/order-shipment/create-shipment?id={id:order:1}        |                                                                          |
        And the stored order of "john@example.com" should have no payments
        And the stored order of "john@example.com" should have no invoices
        And the stored order of "john@example.com" should have no shipments
        And the stored order of "john@example.com" should have no comments

    Scenario: A user with the permission to see the details of orders reaches them
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_detail"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                                                          |
            | GET    | coreshop/order/detail?id={id:order:1}                         |
            | GET    | coreshop/order-comment/list?id={id:order:1}                   |
            | GET    | coreshop/order-invoice/get-invoice-able-items?id={id:order:1} |
            | GET    | coreshop/order-shipment/get-ship-able-items?id={id:order:1}   |

    Scenario: The settings can neither be read nor changed without the permission
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_store"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                                      |
            | GET    | coreshop/stores/get?id={id:store:Austria} |
        And the Studio API should refuse these requests:
            | method | path                              | body                                                                      |
            | GET    | coreshop/configurations/get-all   |                                                                           |
            | POST   | coreshop/configurations/save-all  | values={"{id:store:Austria}": {"system.order.prefix": "HACKED-"}}        |
            | GET    | coreshop/configurations/list      |                                                                           |
            | POST   | coreshop/configurations/add       | key=system.order.prefix&data=HACKED-                                     |
        And the stored configuration of the store "Austria" should be empty

    Scenario: A user with the permission for the settings reaches them
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_settings"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                              | body                                                               |
            | GET    | coreshop/configurations/get-all   |                                                                    |
            | POST   | coreshop/configurations/save-all  | values={"{id:store:Austria}": {"system.order.prefix": "AT-"}}      |
        And the stored configuration of the store "Austria" should be:
            | system.order.prefix | AT- |

    Scenario: Orders, quotes and carts cannot be created or edited with the permission to list orders
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_list"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                                                                    | body                                                         |
            | GET    | coreshop/order-creation/get-customer-details?customerId={id:customer:john@example.com} |                                                              |
            | POST   | coreshop/order-creation/preview                                                         | customer={id:customer:john@example.com}                      |
            | POST   | coreshop/order-creation/create                                                          | saleType=order&customer={id:customer:john@example.com}       |
            | POST   | coreshop/order-creation/create                                                          | saleType=cart&customer={id:customer:john@example.com}        |
            | POST   | coreshop/order/customer/create                                                          | customer[email]=jane@example.com                             |
            | POST   | coreshop/order/address/create                                                           | customer={id:customer:john@example.com}                      |
            | POST   | coreshop/order-edit/edit-items                                                          | id={id:order:1}                                              |
            | POST   | coreshop/order-edit/remove-item                                                         | id={id:order:1}                                              |
        And there should be 1 entries of the stored customer

    Scenario: The permission to create orders creates neither quotes nor carts
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_create"
        And I am logged in to Pimcore Studio as "clerk"
        # Without POST the actions answer "Method not supported", after the permission check
        Then the Studio API should accept these requests:
            | method | path                                                                                    |
            | GET    | coreshop/order-creation/get-customer-details?customerId={id:customer:john@example.com} |
            | GET    | coreshop/order-creation/preview                                                         |
            | GET    | coreshop/order-creation/create?saleType=order                                           |
            | GET    | coreshop/order/customer/create                                                          |
            | GET    | coreshop/order/address/create                                                           |
        And the Studio API should refuse these requests:
            | method | path                                          |
            | GET    | coreshop/order-creation/create?saleType=quote |
            | GET    | coreshop/order-creation/create?saleType=cart  |

    Scenario: The listings of orders, quotes and carts each need their own permission
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_list"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should accept these requests:
            | method | path                                                   |
            | GET    | coreshop/order/get-folder-configuration?saleType=order |
        And the Studio API should refuse these requests:
            | method | path                                                   |
            | GET    | coreshop/order/get-folder-configuration?saleType=quote |
            | GET    | coreshop/order/get-folder-configuration?saleType=cart  |

    Scenario: Customers are assigned to companies only with the permission to
        Given the site has a company "Acme"
        And there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_detail"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                                                                                              | body                                                                       |
            | GET    | coreshop/customer-company-modifier/duplication-name-check?value=Acme                                              |                                                                            |
            | GET    | coreshop/customer-company-modifier/get-entity-details/customer/{id:customer:john@example.com}                    |                                                                            |
            | GET    | coreshop/customer-company-modifier/validate-assignment/{id:customer:john@example.com}                            |                                                                            |
            | POST   | coreshop/customer-company-modifier/dispatch-new-assignment/{id:customer:john@example.com}                        | addressAssignmentType=keep&addressAccessType=own_only&newCompanyName=Evil |
            | POST   | coreshop/customer-company-modifier/dispatch-existing-assignment/{id:customer:john@example.com}/{id:company:Acme} | addressAssignmentType=keep&addressAccessType=own_only                      |
        And the stored customer "john@example.com" should have:
            | company |  |

    Scenario: The permission to assign a customer to a new company does not assign him to an existing one
        Given the site has a company "Acme"
        And there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_ctc_assign_to_new"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                                                                                              | body                                                  |
            | POST   | coreshop/customer-company-modifier/dispatch-existing-assignment/{id:customer:john@example.com}/{id:company:Acme} | addressAssignmentType=keep&addressAccessType=own_only |
        And the Studio API should answer these requests with success:
            | method | path                                                                                                | body                                                                         |
            | GET    | coreshop/customer-company-modifier/duplication-name-check?value=Acme                                |                                                                              |
            | GET    | coreshop/customer-company-modifier/get-entity-details/customer/{id:customer:john@example.com}      |                                                                              |
            | GET    | coreshop/customer-company-modifier/validate-assignment/{id:customer:john@example.com}              |                                                                              |
            | POST   | coreshop/customer-company-modifier/dispatch-new-assignment/{id:customer:john@example.com}          | addressAssignmentType=keep&addressAccessType=own_only&newCompanyName=Example |
        And the stored customer "john@example.com" should have:
            | company.name | Example |

    # The reports and portlets of CoreShop show the sales of the shop. They were Pimcore custom
    # reports and dashboard portlets in the classic admin: Pimcore's permission "reports" guards them.
    Scenario: The reports cannot be read without Pimcore's permission for reports
        Given there is a Pimcore Studio user "clerk" with the permission "coreshop_permission_order_detail"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                                                  |
            | GET    | coreshop/report/get-data?report=sales&store={id:store:Austria}        |
            | GET    | coreshop/report/export?report=sales&store={id:store:Austria}          |
            | GET    | coreshop/portlet/get-data?portlet=order_cart&store={id:store:Austria} |
            | GET    | coreshop/portlet/export?portlet=order_cart&store={id:store:Austria}   |

    Scenario: The reports are read with Pimcore's permission for reports
        Given there is a Pimcore Studio user "analyst" with the permission "reports"
        And I am logged in to Pimcore Studio as "analyst"
        Then the Studio API should accept these requests:
            | method | path                                                                  |
            | GET    | coreshop/report/get-data?report=sales&store={id:store:Austria}        |
            | GET    | coreshop/report/export?report=sales&store={id:store:Austria}          |
            | GET    | coreshop/portlet/get-data?portlet=order_cart&store={id:store:Austria} |
            | GET    | coreshop/portlet/export?portlet=order_cart&store={id:store:Austria}   |
