@ui @cart_rules
Feature: The totals of the cart
    In order to know what I am going to pay
    As a customer
    I want the cart to show every part of the total: subtotal, discounts, shipping, payment fee and taxes

    # A store with net prices: T-Shirt 100.00 and the carrier Post 10.00, both taxed with 20% ("AT");
    # the carrier DHL of a scenario has no tax rule group.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a product "T-Shirt" priced at 10000
        And the product has the tax rule group "AT"
        And the product is active and published and available for store "Austria"
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the carrier has the tax rule group "AT"

    Scenario: Every line of the totals with tax, shipping and a discount
        Given adding a cart price rule named "Ten Off"
        And the cart rule is active
        And the cart rule is not a voucher rule
        And the cart rule has a action discount with 10 in currency "EUR" off
        When I add product "T-Shirt" to the cart
        Then the cart should show the totals:
            | subtotal      | €120.00 |
            | subtotal-excl | €100.00 |
            | discount      | -€12.00 |
            | discount-excl | -€10.00 |
            | shipping      | €12.00  |
            | shipping-excl | €10.00  |
            | tax AT        | €20.00  |
            | total-tax     | €20.00  |
            | total         | €120.00 |
        And the cart should show the items:
            | name    | unitPrice | total   |
            | T-Shirt | €120.00   | €120.00 |
        And the mini cart should show the subtotal "€120.00" and the total "€120.00"
        And the latest stored cart should have these values:
            | subtotal | 12000 |
            | discount | -1200 |
            | shipping | 1200  |
            | totalTax | 2000  |
            | total    | 12000 |

    Scenario: Taxes are rounded per item and the totals add up
        Given the site has a product "Pen" priced at 999
        And the product has the tax rule group "AT"
        And the product is active and published and available for store "Austria"
        When I add 3 of this product to the cart
        Then the cart should show the totals:
            | subtotal      | €35.96 |
            | subtotal-excl | €29.97 |
            | shipping      | €12.00 |
            | shipping-excl | €10.00 |
            | tax AT        | €7.99  |
            | total-tax     | €7.99  |
            | total         | €47.96 |
        And the latest stored cart should have these values:
            | subtotal | 3596 |
            | totalTax | 799  |
            | total    | 4796 |

    Scenario: The payment fee of the chosen payment provider is a line of the cart
        Given I am a logged in customer
        And the customer has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
        And the site has a payment provider "Bankwire" using factory "offline"
        And adding a payment-provider-rule named "Fee"
        And the payment-provider-rule is active
        And the payment-provider-rule has a action price of 5 in currency "EUR"
        And the payment-provider-rule belongs to payment provider "Bankwire"
        And I add product "T-Shirt" to the cart
        And I am at the address checkout step
        And I use the last address as invoice address
        And I submit the address step
        And I submit the shipping step
        And I select the payment provider "Bankwire"
        And I submit the payment step
        When I see the summary of my cart
        Then the cart should show the totals:
            | subtotal      | €120.00 |
            | subtotal-excl | €100.00 |
            | shipping      | €12.00  |
            | shipping-excl | €10.00  |
            | tax AT        | €22.00  |
            | payment-fee   | €5.00   |
            | total-tax     | €22.00  |
            | total         | €137.00 |
        And the latest stored cart should have these values:
            | paymentProviderFee | 500   |
            | total              | 13700 |

    # The estimate was dead: it was rendered only when the shipping of the cart was null (never), through
    # a controller reference Symfony no longer resolves, with a form name the script of shop.js does not
    # look for, without the services and the cart context the calculation needs (fixed, see report).
    Scenario: The shipping estimate offers the carriers for a country and postcode, cheapest first
        Given the site has a carrier "DHL" and ships for 20 in currency "EUR"
        And I add product "T-Shirt" to the cart
        Then the cart should offer the shipping estimate
        When I estimate the shipping costs to "Austria" "4600"
        Then the shipping estimate should offer:
            | carrier | price  |
            | Post    | €12.00 |
            | DHL     | €20.00 |

    Scenario: The shipping estimate tells when no carrier ships to the postcode
        Given the shipping rule has a condition postcode with "4600"
        And I add product "T-Shirt" to the cart
        When I estimate the shipping costs to "Austria" "1010"
        Then the shipping estimate should find no carrier
        When I estimate the shipping costs to "Austria" "4600"
        Then the shipping estimate should offer:
            | carrier | price  |
            | Post    | €12.00 |

    Scenario: An empty cart offers no shipping estimate
        When I see the summary of my cart
        Then the cart should not offer the shipping estimate
