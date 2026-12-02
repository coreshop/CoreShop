@ui @product
Feature: The wishlist on the product page
    The product page offers to add the product to the wishlist; once it is there, the page offers to
    remove it instead.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        And the site has a product "Hat" priced at 2000
        And the product is active and published and available for store "Austria"

    Scenario: A visitor adds the product to the wishlist and removes it again
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the product not in the wishlist
        When I add the product to the wishlist from the product page
        Then I should be on the storefront route "coreshop_wishlist_summary"
        And the latest stored wishlist should have the products "T-Shirt"
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the product in the wishlist
        When I open the product "Hat" in the storefront
        Then the product page should show the product not in the wishlist
        When I open the product "T-Shirt" in the storefront
        And I remove the product from the wishlist on the product page
        Then I should be on the storefront route "coreshop_wishlist_summary"
        And the latest stored wishlist should have the products ""
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the product not in the wishlist

    Scenario: A customer's wishlist keeps the products of the product pages
        Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And I am logged in as "john@example.com"
        When I open the product "T-Shirt" in the storefront
        And I add the product to the wishlist from the product page
        And I open the product "Hat" in the storefront
        And I add the product to the wishlist from the product page
        Then the stored wishlist of "john@example.com" should have the products "T-Shirt, Hat"
        And there should be 1 stored wishlist in total
