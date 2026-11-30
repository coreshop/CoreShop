@ui @product
Feature: Product units on the product page
    A product with unit definitions shows the price per default unit, a card with the price of every
    additional unit and its conversion into the default unit, and a unit select in the add-to-cart form.
    The cart stores the unit, the quantity in that unit and the quantity in the default unit.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product-unit "Pieces"
        And the site has a product-unit "Carton"
        And the site has a product-unit "Palette"
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        And the product has the default unit "Pieces"
        And the product "T-Shirt" has the additional unit "Carton" with a conversion rate of 24 and a precision of 0 priced at 200000 for store "Austria"
        And the product "T-Shirt" has the additional unit "Palette" with a conversion rate of 200 and a precision of 0 priced at 1500000 for store "Austria"

    Scenario: The unit prices and the unit select
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the default unit price as "Price per Pieces:"
        And the product page should show the price "€100.00"
        And the product page should show the prices including tax
        And the product page should show the additional unit prices:
            | unit    | price      | conversion           |
            | Carton  | €2,000.00  | including 24 Pieces  |
            | Palette | €15,000.00 | including 200 Pieces |
        And the product page should offer the units "Pieces, Carton, Palette"

    Scenario Outline: Adding <quantity> <unit> to the cart
        When I open the product "T-Shirt" in the storefront
        And I add "<quantity>" of the product to the cart from the product page in the unit "<unit>"
        Then I should see the success message "Item added"
        And the latest stored cart should have the items:
            | product | unit   | quantity   | defaultUnitQuantity   | itemPrice   | total   |
            | T-Shirt | <unit> | <quantity> | <defaultUnitQuantity> | <itemPrice> | <total> |

        Examples:
            | unit    | quantity | defaultUnitQuantity | itemPrice | total   |
            | Pieces  | 3        | 3                   | 10000     | 30000   |
            | Carton  | 2        | 48                  | 200000    | 400000  |
            | Palette | 1        | 200                 | 1500000   | 1500000 |

    Scenario: The same product in two units are two cart items
        When I open the product "T-Shirt" in the storefront
        And I add "1" of the product to the cart from the product page in the unit "Carton"
        And I open the product "T-Shirt" in the storefront
        And I add "5" of the product to the cart from the product page in the unit "Pieces"
        Then the latest stored cart should have the items:
            | product | unit   | quantity | total  |
            | T-Shirt | Carton | 1        | 200000 |
            | T-Shirt | Pieces | 5        | 50000  |

    Scenario: A unit with decimal places as the default unit
        Given the site has a product-unit "Meter"
        And the site has a product "Rope" priced at 250
        And the product is active and published and available for store "Austria"
        And the product "Rope" has the default unit "Meter" with a precision of 2
        When I open the product "Rope" in the storefront
        Then the product page should show the default unit price as "Price per Meter:"
        And the product page should show the price "€2.50"
        And the product page should offer the units "Meter"

    # The quantity field takes the precision of the default unit (step, data-cs-unit-precision) and the
    # server stores the quantity with it.
    Scenario: The quantity field follows the precision of the chosen unit
        Given the site has a product-unit "Meter"
        And the site has a product "Rope" priced at 250
        And the product is active and published and available for store "Austria"
        And the product "Rope" has the default unit "Meter" with a precision of 2
        When I open the product "Rope" in the storefront
        Then the quantity field of the product page should accept steps of "0.01" from "0" with the precision "2"
        When I try to add "1.25" of the product to the cart from the product page
        Then the latest stored cart should have the items:
            | product | unit  | quantity |
            | Rope    | Meter | 1.25     |

    # The storefront script takes the precision from the chosen unit and spins in steps of it.
    Scenario: Choosing a unit changes the precision of the quantity field
        Given the site has a product-unit "Meter"
        And the site has a product-unit "Roll"
        And the site has a product "Rope" priced at 250
        And the product is active and published and available for store "Austria"
        And the product "Rope" has the default unit "Meter" with a precision of 2
        And the product "Rope" has the additional unit "Roll" with a conversion rate of 50 and a precision of 0 priced at 10000 for store "Austria"
        When I open the product "Rope" in the storefront
        Then the quantity field of the product page should accept steps of "0.01" from "0" with the precision "2"
        When I increase the quantity on the product page 2 times
        Then the quantity field of the product page should show "1.02"
        When I choose the unit "Roll" on the product page
        Then the quantity field of the product page should accept steps of "1" from "0" with the precision "0"
        When I try to add "2.5" of the product to the cart from the product page
        Then the browser should have refused the quantity
        When I submit the add-to-cart form of the product page directly with the quantity "2.5"
        Then I should see the error message "The quantity must be a whole number."
        And there should be 0 stored carts in total
        When I open the product "Rope" in the storefront
        And I choose the unit "Roll" on the product page
        And I choose the unit "Meter" on the product page
        Then the quantity field of the product page should accept steps of "0.01" from "0" with the precision "2"
        When I submit the add-to-cart form of the product page directly with the quantity "2.555"
        Then I should see the error message "The quantity can have at most 2 decimal places."
        And there should be 0 stored carts in total
        When I open the product "Rope" in the storefront
        And I add "2" of the product to the cart from the product page in the unit "Roll"
        Then I should see the success message "Item added"
        And the latest stored cart should have the items:
            | product | unit | quantity | defaultUnitQuantity |
            | Rope    | Roll | 2        | 100                 |
