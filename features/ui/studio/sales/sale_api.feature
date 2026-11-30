@ui_studio @order
Feature: The Studio API of sales without a dialog of their own
    In order to change orders and to create sales from integrations
    As an administrator
    I want the Studio API of sales to do what it is asked for or to say what is missing

    # These actions have no dialog in Studio (yet): the items of an order are added through
    # order-edit/add-items, and order-creation/preview|create is what the order creation sends.
    # The requests are sent from the browser with the session of the administrator.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the carrier has the tax rule group "AT"
        And the site has a product "T-Shirt" with key "t-shirt"
        And the product is priced at 2000 for store "Austria"
        And the product has the tax rule group "AT"
        And the site has a product "Hat" with key "hat"
        And the product is priced at 1000 for store "Austria"
        And the product has the tax rule group "AT"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I add the product "T-Shirt" x 2 to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I create an order from my cart
        And I am logged in to Pimcore Studio as an administrator

    # Editing the items of a sale is an opt-in (core_shop_order.allow_order_edit, switched per
    # scenario here); OrderEditPossible decides it, the sale detail shows it as "editable".
    Scenario: Adding an item to an order
        Given editing placed orders is enabled
        Then the Studio API should answer these requests with success:
            | method | path                          | body                                                                                              |
            | POST   | coreshop/order-edit/add-items | id={id:order:1}&items[0][cartItem][purchasable]={id:object:/hat}&items[0][cartItem][quantity]=1 |
        And the stored order of "john@example.com" should have the items:
            | quantity | total | itemPrice |
            | 2        | 4800  | 2400      |
            | 1        | 1200  | 1200      |

    Scenario: An item added to an order has the name of its product
        Given editing placed orders is enabled
        Then the Studio API should answer these requests with success:
            | method | path                          | body                                                                                              |
            | POST   | coreshop/order-edit/add-items | id={id:order:1}&items[0][cartItem][purchasable]={id:object:/hat}&items[0][cartItem][quantity]=1 |
        And the stored order of "john@example.com" should have the items:
            | product | quantity | total |
            | T-Shirt | 2        | 4800  |
            | Hat     | 1        | 1200  |

    Scenario: The items placed before keep their names when an item is added
        Given editing placed orders is enabled
        And the product "T-Shirt" is named "Shirt" in locale "en"
        Then the Studio API should answer these requests with success:
            | method | path                          | body                                                                                              |
            | POST   | coreshop/order-edit/add-items | id={id:order:1}&items[0][cartItem][purchasable]={id:object:/hat}&items[0][cartItem][quantity]=1 |
        And the stored order of "john@example.com" should have the items:
            | product | quantity |
            | T-Shirt | 2        |
            | Hat     | 1        |

    Scenario: The items of an order cannot be edited without the opt-in
        Given editing placed orders is disabled
        Then the Studio API should refuse these requests:
            | method | path                            | body                                                                                              |
            | POST   | coreshop/order-edit/add-items   | id={id:order:1}&items[0][cartItem][purchasable]={id:object:/hat}&items[0][cartItem][quantity]=1 |
            | POST   | coreshop/order-edit/edit-items  | id={id:order:1}                                                                                   |
            | POST   | coreshop/order-edit/remove-item | id={id:order:1}&cartItem=1                                                                        |
        And the stored order of "john@example.com" should have the items:
            | product | quantity | total |
            | T-Shirt | 2        | 4800  |

    Scenario: A preview or a sale without store and currency is answered with what is missing
        Then the Studio API should answer these requests with "store: This value should not be blank.":
            | method | path                            | body                                                    |
            | POST   | coreshop/order-creation/preview | customer={id:customer:john@example.com}                 |
            | POST   | coreshop/order-creation/create  | saleType=order&customer={id:customer:john@example.com}  |
        And there should be 1 stored order of "john@example.com"
