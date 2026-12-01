@domain @order
Feature: Adding items to an order that has been placed
    In order to correct an order of a customer
    As a store owner who allows editing placed orders
    I want an item added to a placed order to be complete, and the items placed before to stay as they were placed

    # A placed order is immutable, and so are its items: the cart processors leave them as they
    # were placed. An item added afterwards (order-edit/add-items, core_shop_order.allow_order_edit)
    # is not immutable and gets everything an item of a cart gets.

    Background:
        Given the site operates on a store in "Austria"
        And the site operates on locale "en"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a product "T-Shirt" priced at 2000
        And the product has the tax rule group "AT"
        And the product "T-Shirt" is named "T-Shirt DE" in locale "de"
        And the site has a product "Hat" priced at 1000
        And the product has the tax rule group "AT"
        And the product "Hat" is named "Hut" in locale "de"
        And the product "Hat" has a wholesale buying price of 600 in currency "EUR"
        And the site has a customer "some-customer@something.com"
        And the customer "some-customer@something.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And the cart belongs to customer "some-customer@something.com"
        And I add the product "T-Shirt" x 2 to my cart
        And the cart ships to customer "some-customer@something.com" address with postcode "4600"
        And the cart invoices to customer "some-customer@something.com" address with postcode "4600"
        And I create an order from my cart

    Scenario: An item added to a placed order gets the names of its product in every locale
        When I add the product "Hat" x 1 to the order
        Then the stored order of "some-customer@something.com" should have the items:
            | product | product:de | quantity | total | itemPrice |
            | T-Shirt | T-Shirt DE | 2        | 4800  | 2400      |
            | Hat     | Hut        | 1        | 1200  | 1200      |

    Scenario: The items placed before keep their names when an item is added
        # Products are found by their name in the current locale (en): rename it there last
        Given the product "T-Shirt" is named "Hemd" in locale "de"
        And the product "T-Shirt" is named "Shirt" in locale "en"
        When I add the product "Hat" x 1 to the order
        Then the stored order of "some-customer@something.com" should have the items:
            | product | product:de | quantity |
            | T-Shirt | T-Shirt DE | 2        |
            | Hat     | Hut        | 1        |

    Scenario: An item added to a placed order gets the wholesale price of its product
        When I add the product "Hat" x 1 to the order
        Then the stored order of "some-customer@something.com" should have the items:
            | product | wholesalePrice |
            | T-Shirt | 0              |
            | Hat     | 600            |
