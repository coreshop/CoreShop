@ui @wishlist
Feature: Sharing a wishlist with other visitors
    In order to let friends know what I wish for
    As a visitor
    I want the share link of my wishlist to show my list to whoever opens it, read-only

    # The share link is generated with the summary route: /wishlist?identifier=<token>. The summary
    # read the token only from the route attribute (/wishlist/{identifier}), so everybody who opened
    # the link saw their OWN list (fixed: StorageListController::summaryAction reads the query too).

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product "Hat" priced at 2000
        And the product is active and published and available for store "Austria"
        And the site has a product "T-Shirt" priced at 1000
        And the product is active and published and available for store "Austria"
        And I start my visit with "the product in my wishlist"
        And I remember the share link of my wishlist

    Scenario: Another visitor with a wishlist of their own sees the shared list
        Given I switch to the browser session "friend"
        And I add product "Hat" to the wishlist
        When I open the remembered share link of the wishlist
        Then the storefront should answer with status 200
        And I should be on the storefront route "coreshop_wishlist_summary"
        And the wishlist should show the products "T-Shirt"
        And the wishlist should be shown read-only
        And there should be 2 stored wishlists in total
        When I see the summary of my wishlist
        Then the wishlist should show the products "Hat"
        When I switch to the browser session "main"
        And I see the summary of my wishlist
        Then the wishlist should show the products "T-Shirt"

    Scenario: A new visitor sees the shared list without getting a wishlist
        Given I switch to the browser session "new visitor"
        When I open the remembered share link of the wishlist
        Then the wishlist should show the products "T-Shirt"
        And the wishlist should be shown read-only
        And there should be 1 stored wishlist in total

    Scenario: The owner sees the shared view read-only as well
        When I open the remembered share link of the wishlist
        Then the wishlist should show the products "T-Shirt"
        And the wishlist should be shown read-only

    Scenario: The token in the path shows the shared list too
        Given I switch to the browser session "friend"
        When I open the storefront route "coreshop_wishlist_summary_identifier" with "identifier={wishlist.token}"
        Then the storefront should answer with status 200
        And the wishlist should show the products "T-Shirt"
        And the wishlist should be shown read-only

    Scenario Outline: An unknown share token answers 404
        Given I switch to the browser session "friend"
        When I open the storefront route "<route>" with "identifier=unknown-token"
        Then the storefront should answer with status 404

        Examples:
            | route                                |
            | coreshop_wishlist_summary            |
            | coreshop_wishlist_summary_identifier |

    Scenario: The visitor's own list is not read-only
        When I see the summary of my wishlist
        Then the wishlist should show the products "T-Shirt"
        And the storefront page should show "wishlist-remove-button=T-Shirt"
        And the storefront page should show "share-wishlist-link"
