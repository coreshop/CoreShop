@ui @wishlist
Feature: Removing from the wishlist needs the page's CSRF token
    In order to keep my wishlist as I left it
    As a visitor
    I want links and forms of other sites to change nothing

    # coreshop_wishlist_remove is a POST form with a CSRF token on the wishlist page, the product page
    # and the product tiles. A GET to /wishlist/remove/<id> is no action any more: it is taken for the
    # share link of a list with the token "remove/<id>" (coreshop_wishlist_summary_identifier) and
    # answers 404. Rows: <scratchpad>/STOREFRONT_SECURITY.md.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product "T-Shirt" priced at 1000
        And the product is active and published and available for store "Austria"
        And I start my visit with "the product in my wishlist"

    Scenario: Removing a product through the wishlist page works
        When I remove product "T-Shirt" from the wishlist
        Then I should see the success message "Item removed"
        And the wishlist should show the products ""
        And the latest stored wishlist should have the products ""

    # Requires 2027.1 (BC break, see branch 2027.x): removing from the wishlist is a POST form with a CSRF token
    @wip
    Scenario: A link to remove a product changes nothing
        When I send a GET request to the storefront route "coreshop_wishlist_remove" with "item={wishlist_item:T-Shirt}"
        Then the storefront should have answered the request with status 404
        And the latest stored wishlist should have the products "T-Shirt"

    # Requires 2027.1 (BC break, see branch 2027.x): removing from the wishlist is a POST form with a CSRF token
    @wip
    Scenario Outline: Removing a product without the token of the page changes nothing
        When I see the summary of my wishlist
        And I send a POST request to the storefront route "coreshop_wishlist_remove" with "item={wishlist_item:T-Shirt}" and the form data "<form data>"
        Then the storefront should have redirected the request to the storefront route "coreshop_wishlist_summary"
        And the latest stored wishlist should have the products "T-Shirt"
        And the wishlist should show the products "T-Shirt"

        Examples:
            | form data                             |
            |                                       |
            | _token=wrong                          |
            | _token={csrf_token:coreshop_cart_remove} |

    Scenario: A product of another visitor's wishlist cannot be removed, not even with a valid token
        Given the site has a product "Hat" priced at 2000
        And the product is active and published and available for store "Austria"
        And I switch to the browser session "other visitor"
        And I start my visit with "the product in my wishlist"
        And I switch to the browser session "main"
        When I see the summary of my wishlist
        And I send a POST request to the storefront route "coreshop_wishlist_remove" with "item={wishlist_item:Hat}" and the form data "_token={csrf_token:coreshop_wishlist_remove}"
        Then the storefront should have redirected the request to the storefront route "coreshop_index"
        And the latest stored wishlist should have the products "Hat"
        And there should be 2 stored wishlists in total
        And the wishlist should show the products "T-Shirt"
