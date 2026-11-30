@ui @wishlist
Feature: Adding to and removing from the wishlist on product tiles
    In order to collect products while browsing
    As a visitor
    I want the heart of a product tile to add it to my wishlist and to remove it again

    # Category tiles (grid and list) showed the heart only for products that can be added to the cart
    # and are in stock, checking the CART permissions (fixed: the wishlist permissions, like the product
    # page; a product out of stock can be wished for). The tiles of the homepage show the heart only
    # on the image, i.e. for products with an image.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a category "Shirts"
        And the site has a product "Plain Shirt" priced at 1000
        And the product is active and published and available for store "Austria"
        And the product "Plain Shirt" is in category "Shirts"

    Scenario Outline: The heart of a category tile adds the product to the wishlist and removes it
        When I open the category "Shirts" in the storefront with "type=<view>"
        Then the product tile "Plain Shirt" should show the product not in the wishlist
        When I add the product tile "Plain Shirt" to the wishlist
        Then the wishlist should show the products "Plain Shirt"
        And the latest stored wishlist should have the products "Plain Shirt"
        When I open the category "Shirts" in the storefront with "type=<view>"
        Then the product tile "Plain Shirt" should show the product in the wishlist
        When I remove the product tile "Plain Shirt" from the wishlist
        Then I should see the success message "Item removed"
        And the wishlist should show the products ""
        And the latest stored wishlist should have the products ""

        Examples:
            | view |
            | grid |
            | list |

    Scenario: A product out of stock can be added to the wishlist from its tile
        Given the site has a product "Sold Out Shirt" priced at 1000
        And the product is active and published and available for store "Austria"
        And the product "Sold Out Shirt" is in category "Shirts"
        And the product is stock tracked
        And the product has 0 on hand
        When I open the category "Shirts" in the storefront with "type=grid"
        Then the product tile "Sold Out Shirt" should not offer adding it to the cart
        And the product tile "Sold Out Shirt" should show the product not in the wishlist
        When I add the product tile "Sold Out Shirt" to the wishlist
        Then the latest stored wishlist should have the products "Sold Out Shirt"

    Scenario: The heart of a homepage tile adds a product with an image to the wishlist
        Given the product "Plain Shirt" has the images "front.png"
        When I visit the homepage
        Then the product tile "Plain Shirt" should show the product not in the wishlist
        When I add the product tile "Plain Shirt" to the wishlist
        Then the latest stored wishlist should have the products "Plain Shirt"
        When I visit the homepage
        Then the product tile "Plain Shirt" should show the product in the wishlist
        When I remove the product tile "Plain Shirt" from the wishlist
        Then the latest stored wishlist should have the products ""

    Scenario: A homepage tile without an image has no heart
        When I visit the homepage
        Then the product tile "Plain Shirt" should show no wishlist button
