@ui @product
Feature: Choosing a variant on the product page
    A product with allowed attribute groups is a master: its page shows the attribute selector and no
    add-to-cart or wishlist buttons. Every variant has its own page (URL slug), price and stock. The selector
    enables the attributes of a group step by step (only values that exist together with the values chosen
    before) and opens the page of the variant once every group has a value.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a attribute group "Color"
        And the site has a color attribute "red" with hex code "#FF0000" in attribute group with sorting 1
        And the site has a color attribute "blue" with hex code "#0000FF" in attribute group with sorting 2
        And the site has a attribute group "Size"
        And the site has a value attribute "S" in attribute group with sorting 1
        And the site has a value attribute "M" in attribute group with sorting 2
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        And the product is allowed attribute group "Color"
        And the product is allowed attribute group "Size"
        And the product has a variant "T-Shirt red S" priced at 10000
        And the variant uses attribute color "red" and attribute value "S"
        And the variant is published
        And the product has a variant "T-Shirt red M" priced at 12000
        And the variant uses attribute color "red" and attribute value "M"
        And the variant is published
        And the product has a variant "T-Shirt blue S" priced at 11000
        And the variant uses attribute color "blue" and attribute value "S"
        And the variant is published
        And the product "T-Shirt blue S" is stock tracked
        And the product "T-Shirt blue S" has 0 on hand

    Scenario: Links to the master product lead to its main variant
        When I open the product "T-Shirt" in the storefront
        Then I should be on the page of the product "T-Shirt red S"
        And the product page should show the product "T-Shirt red S"

    Scenario: The page of the master product has no add-to-cart and no wishlist button
        When I open the storefront path "/en/t-shirt"
        Then the product page should show the product "T-Shirt"
        And the product page should not offer adding the product to the cart
        And the product page should not offer adding the product to the wishlist

    Scenario: The page of a variant shows its attributes, price and stock
        When I open the product "T-Shirt red M" in the storefront
        Then the product page should show the product "T-Shirt red M"
        And the product page should show the price "€120.00"
        And the product page should show the product as in stock
        And the product page should offer the attributes:
            | group | attribute | state    |
            | Color | red       | selected |
            | Color | blue      | enabled  |
            | Size  | S         | enabled  |
            | Size  | M         | selected |
        And the product page should offer adding the product to the cart
        And the product page should offer adding the product to the wishlist
        When I add the product to the cart from the product page
        Then the latest stored cart should have the items:
            | product       | quantity | total |
            | T-Shirt red M | 1        | 12000 |

    Scenario: Choosing a color enables only the sizes that exist in that color
        When I open the product "T-Shirt red M" in the storefront
        And I choose "blue" of "Color" on the product page
        Then the product page should offer the attributes:
            | group | attribute | state    |
            | Color | red       | enabled  |
            | Color | blue      | selected |
            | Size  | S         | enabled  |
            | Size  | M         | disabled |
        # the selection is incomplete: the add-to-cart button of the previous variant is disabled
        And the product page should not offer adding the product to the cart
        When I choose "S" of "Size" on the product page and get to its variant
        Then I should be on the page of the product "T-Shirt blue S"
        And the product page should show the product "T-Shirt blue S"
        And the product page should show the price "€110.00"
        And the product page should show the product as out of stock

    Scenario: An unpublished variant is not offered
        Given the product "T-Shirt blue S" is not published
        When I open the product "T-Shirt red S" in the storefront
        Then the product page should offer the attributes:
            | group | attribute | state    |
            | Color | red       | selected |
            | Size  | S         | selected |
            | Size  | M         | enabled  |

    # The page of the master product (reached through its own slug, e.g. with
    # core_shop_variant.redirect_to_main_variant: false, or a master without main variant) offers the values of the
    # first attribute group; the next group follows the choice.
    Scenario: Choosing from the master product leads to the variant
        When I open the storefront path "/en/t-shirt"
        Then the product page should offer the attributes:
            | group | attribute | state    |
            | Color | red       | enabled  |
            | Color | blue      | enabled  |
            | Size  | S         | disabled |
            | Size  | M         | disabled |
        When I choose "red" of "Color" on the product page
        Then the product page should offer the attributes:
            | group | attribute | state    |
            | Color | red       | selected |
            | Color | blue      | enabled  |
            | Size  | S         | enabled  |
            | Size  | M         | enabled  |
        When I choose "M" of "Size" on the product page and get to its variant
        Then I should be on the page of the product "T-Shirt red M"
        And the product page should show the price "€120.00"
