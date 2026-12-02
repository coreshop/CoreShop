@ui @product
Feature: Stock and adding a product to the cart from its page
    The product page shows whether the product is in stock and has the add-to-cart form (quantity field
    with a spinner, CSRF token). The cart validates stock, minimum and maximum quantities; the stored cart
    is checked after every attempt.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a product "T-Shirt" priced at 10000
        And the product has the tax rule group "AT"
        And the product is active and published and available for store "Austria"

    # Without available stock the add-to-cart button stays visible, disabled, with a hint.
    Scenario Outline: The stock badge of a product that is <case>
        Given the product "T-Shirt" <tracking>
        And the product "T-Shirt" has <on hand> on hand
        And the product "T-Shirt" has <on hold> on hold
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the product as <badge>
        And the product page should <add to cart>

        Examples:
            | case                           | tracking             | on hand | on hold | badge        | add to cart                                                                  |
            | tracked with stock             | is stock tracked     | 10      | 0       | in stock     | offer adding the product to the cart                                         |
            | tracked without stock          | is stock tracked     | 0       | 0       | out of stock | show the add-to-cart button disabled with the hint "Currently not available" |
            | tracked with all stock on hold | is stock tracked     | 5       | 5       | out of stock | show the add-to-cart button disabled with the hint "Currently not available" |
            | not tracked without stock      | is not stock tracked | 0       | 0       | in stock     | offer adding the product to the cart                                         |

    Scenario: Adding the product with the default quantity
        When I open the product "T-Shirt" in the storefront
        Then the quantity field of the product page should show "1"
        And the quantity field of the product page should accept steps of "1" from "0" with the precision "0"
        When I add the product to the cart from the product page
        Then I should be on the storefront route "coreshop_cart_summary"
        And I should see the success message "Item added"
        And the latest stored cart should have the items:
            | product | quantity | itemPrice | total |
            | T-Shirt | 1        | 12000     | 12000 |

    Scenario: Adding a quantity, twice
        When I open the product "T-Shirt" in the storefront
        And I add "3" of the product to the cart from the product page
        And I open the product "T-Shirt" in the storefront
        And I add "2" of the product to the cart from the product page
        Then the latest stored cart should have the items:
            | product | quantity | total |
            | T-Shirt | 5        | 60000 |
        And there should be 1 stored cart in total

    Scenario: Changing the quantity with the spinner
        When I open the product "T-Shirt" in the storefront
        And I increase the quantity on the product page 3 times
        Then the quantity field of the product page should show "4"
        When I decrease the quantity on the product page
        Then the quantity field of the product page should show "3"
        When I add the product to the cart from the product page
        Then the latest stored cart should have the items:
            | product | quantity | total |
            | T-Shirt | 3        | 36000 |

    Scenario: A huge quantity of a product that is not tracked
        When I open the product "T-Shirt" in the storefront
        And I add "100000" of the product to the cart from the product page
        Then I should see the success message "Item added"
        And the latest stored cart should have the items:
            | product | quantity | total      |
            | T-Shirt | 100000   | 1200000000 |

    Scenario Outline: The browser does not submit the quantity "<quantity>"
        When I open the product "T-Shirt" in the storefront
        And I try to add "<quantity>" of the product to the cart from the product page
        Then the browser should have refused the quantity
        And there should be 0 stored carts in total

        Examples:
            | quantity |
            | -1       |
            | 1.5      |

    # The field allows 0 (min="0"), a crafted request anything: the server rejects quantities of 0 and below.
    Scenario Outline: Adding the quantity "<quantity>" is rejected
        When I open the product "T-Shirt" in the storefront
        And I add "<quantity>" of the product to the cart from the product page without the browser's validation
        Then I should see the error message "Quantity of an order item cannot be lower than 1."
        And there should be 0 stored carts in total

        Examples:
            | quantity |
            | 0        |
            | -5       |

    # A quantity may have as many decimal places as the precision of its unit, a product without units takes
    # whole numbers only. The browser refuses 1.5 (step="1", see above); a crafted request is rejected.
    Scenario: A fractional quantity of a product without units is rejected
        When I open the product "T-Shirt" in the storefront
        And I add "1.5" of the product to the cart from the product page without the browser's validation
        Then I should see the error message "The quantity must be a whole number."
        And there should be 0 stored carts in total

    # The add-to-cart button of a product without stock is disabled; the server refuses the form anyway.
    Scenario: A product without stock cannot be added
        Given the product "T-Shirt" is stock tracked
        And the product "T-Shirt" has 0 on hand
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the product as out of stock
        And the product page should show the add-to-cart button disabled with the hint "Currently not available"
        When I submit the add-to-cart form of the product page directly
        Then I should see the error message "T-Shirt does not have sufficient stock."
        And there should be 0 stored carts in total

    Scenario: More than the available stock cannot be added
        Given the product "T-Shirt" is stock tracked
        And the product "T-Shirt" has 5 on hand
        And the product "T-Shirt" has 2 on hold
        When I open the product "T-Shirt" in the storefront
        Then the product page should offer adding the product to the cart
        And the product page should show no add-to-cart hint
        When I add "4" of the product to the cart from the product page
        Then I should see the error message "T-Shirt does not have sufficient stock."
        When I open the product "T-Shirt" in the storefront
        And I add "3" of the product to the cart from the product page
        Then I should see the success message "Item added"
        And the latest stored cart should have the items:
            | product | quantity |
            | T-Shirt | 3        |

    Scenario: The minimum and maximum quantity
        Given the product "T-Shirt" has a minimum order quantity of "2"
        And the product "T-Shirt" has a maximum order quantity of "4"
        When I open the product "T-Shirt" in the storefront
        And I add "1" of the product to the cart from the product page
        Then I should see the error message "You need to order at least 2 units of T-Shirt."
        When I open the product "T-Shirt" in the storefront
        And I add "5" of the product to the cart from the product page
        Then I should see the error message "You can order a maximum of 4 units of T-Shirt."
        And there should be 0 stored carts in total
        When I open the product "T-Shirt" in the storefront
        And I add "4" of the product to the cart from the product page
        Then I should see the success message "Item added"
        And the latest stored cart should have the items:
            | product | quantity |
            | T-Shirt | 4        |
