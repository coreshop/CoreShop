@ui @cart
Feature: Quantities the cart summary rejects
    "Update cart" rejects quantities of 0 and below and quantities with more decimal places than the unit of the
    item allows (none without units) with an error message and keeps the stored cart as it was. The quantity
    field of an item follows the precision of its unit.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product "TShirt" priced at 10000
        And the product is active and published and available for store "Austria"
        When I add this product to the cart

    Scenario Outline: The quantity "<quantity>" is rejected
        When I change "TShirt" quantity to "<quantity>" without the browser's validation
        Then I should be on the cart summary page
        And I should see the error message "<message>"
        And I should see "TShirt" with quantity 1 in my cart
        And the latest stored cart should have the items:
            | product | quantity |
            | TShirt  | 1        |

        Examples:
            | quantity | message                                            |
            | 0        | Quantity of an order item cannot be lower than 1. |
            | -5       | Quantity of an order item cannot be lower than 1. |
            |          | Please enter a quantity.                           |
            | 1.5      | The quantity must be a whole number.               |

    Scenario: A valid quantity is still stored
        When I change "TShirt" quantity to "3" without the browser's validation
        Then I should see the success message "Cart has been updated"
        And the latest stored cart should have the items:
            | product | quantity |
            | TShirt  | 3        |

    Scenario: The quantity of an item in a unit with decimal places
        Given the site has a product-unit "Meter"
        And the site has a product "Rope" priced at 250
        And the product is active and published and available for store "Austria"
        And the product "Rope" has the default unit "Meter" with a precision of 2
        When I add this product in unit "Meter" to the cart
        Then the quantity field of "Rope" in my cart should accept steps of "0.01" with the precision "2"
        When I change "Rope" quantity to "2.25" without the browser's validation
        Then I should see the success message "Cart has been updated"
        And the latest stored cart should have the items:
            | product | unit  | quantity |
            | TShirt  |       | 1        |
            | Rope    | Meter | 2.25     |
        When I change "Rope" quantity to "2.255" without the browser's validation
        Then I should see the error message "The quantity can have at most 2 decimal places."
        And the latest stored cart should have the items:
            | product | unit  | quantity |
            | TShirt  |       | 1        |
            | Rope    | Meter | 2.25     |
