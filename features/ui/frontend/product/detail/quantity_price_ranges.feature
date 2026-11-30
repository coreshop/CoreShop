@ui @product
Feature: The quantity price ranges of the product page
    A quantity price rule of the product shows its ranges as a table (starting quantity, price per item
    with and without tax, what the customer saves, the list price, the best offer). The cart charges the
    price of the range the quantity falls into. Expected values are computed from the fixtures (net price
    100.00, tax 20 %).

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a product "T-Shirt" priced at 10000
        And the product has the tax rule group "AT"
        And the product is active and published and available for store "Austria"
        And adding a quantity price rule to this product named "Volume" with calculation-behaviour "volume"

    Scenario: Percentage ranges with the best offer
        Given the quantity price rule is active
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        And the quantity price rule has a range starting from 10 with behaviour percentage-decrease of 20%
        And the price range is highlighted
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the price "€120.00"
        And the product page should show the quantity price ranges:
            | unit | from | price   | priceExcl | note           | bestOffer |
            |      | 5    | €108.00 | €90.00    | You Save: 10%  |           |
            |      | 10   | €96.00  | €80.00    | You Save: 20%  | yes       |

    Scenario: Amount, increase and fixed ranges with a list price
        Given the quantity price rule is active
        And the quantity price rule has a range starting from 2 with behaviour amount-decrease of 1000 in currency "EUR"
        And the quantity price rule has a range starting from 5 with behaviour fixed of 7000 in currency "EUR"
        And the price range has a pseudo price of 9500
        And the quantity price rule has a range starting from 50 with behaviour percentage-increase of 10%
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the quantity price ranges:
            | from | price   | priceExcl | note                 |
            | 2    | €108.00 | €90.00    | You Save: €10.00     |
            | 5    | €84.00  | €70.00    | List Price €95.00    |
            | 50   | €132.00 | €110.00   |                      |

    Scenario: An inactive quantity price rule shows no table and changes no price
        Given the quantity price rule is inactive
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        When I open the product "T-Shirt" in the storefront
        Then the product page should show no quantity price ranges
        When I add "5" of the product to the cart from the product page
        Then the latest stored cart should have the items:
            | product | quantity | itemPrice | total |
            | T-Shirt | 5        | 12000     | 60000 |

    Scenario Outline: The cart charges the range of <quantity> items
        Given the quantity price rule is active
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        And the quantity price rule has a range starting from 10 with behaviour percentage-decrease of 20%
        When I open the product "T-Shirt" in the storefront
        And I add "<quantity>" of the product to the cart from the product page
        Then the latest stored cart should have the items:
            | product | quantity   | itemPrice   | total   |
            | T-Shirt | <quantity> | <itemPrice> | <total> |

        Examples:
            | quantity | itemPrice | total  |
            | 4        | 12000     | 48000  |
            | 5        | 10800     | 54000  |
            | 9        | 10800     | 97200  |
            | 10       | 9600      | 96000  |

    Scenario: Ranges per unit and the cart in a unit
        Given the site has a product-unit "Pieces"
        And the site has a product-unit "Carton"
        And the product "T-Shirt" has the default unit "Pieces" with a precision of 0
        And the product "T-Shirt" has the additional unit "Carton" with a conversion rate of 24 and a precision of 0 priced at 200000 for store "Austria"
        And the quantity price rule is active
        And the quantity price rule has a range starting from 5 with behaviour percentage-decrease of 10%
        And the price range is only valid for unit "Pieces"
        And the quantity price rule has a range starting from 2 with behaviour percentage-decrease of 10%
        And the price range is only valid for unit "Carton"
        When I open the product "T-Shirt" in the storefront
        # Carton: 2000.00 net, 2400.00 gross; -10 %: 1800.00 net, 2160.00 gross. The units are grouped in the
        # order of their first range (by starting quantity).
        Then the product page should show the quantity price ranges:
            | unit   | from | price     | priceExcl | note          |
            | Carton | 2    | €2,160.00 | €1,800.00 | You Save: 10% |
            | Pieces | 5    | €108.00   | €90.00    | You Save: 10% |
        When I add "2" of the product to the cart from the product page in the unit "Carton"
        Then the latest stored cart should have the items:
            | product | quantity | unit   | defaultUnitQuantity | itemPrice | total  |
            | T-Shirt | 2        | Carton | 48                  | 216000    | 432000 |
