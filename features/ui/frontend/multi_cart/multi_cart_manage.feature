@ui @multi_cart
Feature: Managing several named carts
    In order to prepare orders for different projects
    As a customer
    I want to see my carts, switch between them and delete the ones I do not need

    # Selecting and deleting are POST forms of the cart list with a CSRF token (CartListType); the choice
    # only offers the carts of the customer, an invalid form answers 422. There is no way to rename a
    # cart in the storefront.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Doe"
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        And the site has a product "Hat" priced at 2000
        And the product is active and published and available for store "Austria"
        And I am logged in as "john@example.com"
        And I create a new named cart "Project A"
        And I add product "T-Shirt" to the cart
        And I create a new named cart "Project B"
        And I add product "Hat" to the cart

    Scenario: The cart list shows the carts of the customer with their totals and the active one
        Then the cart list should show:
            | name      | total   | selected |
            | Project A | €100.00 | no       |
            | Project B | €20.00  | yes      |
        And there should be 2 stored carts of "john@example.com"
        And the stored carts of "john@example.com" should be named "Project A, Project B"

    Scenario: Selecting another cart makes it the cart of the shop
        When I select named cart "Project A"
        Then the cart list should show:
            | name      | selected |
            | Project A | yes      |
            | Project B | no       |
        And the mini cart should show the total "€100.00"
        And the cart should show the items:
            | name    |
            | T-Shirt |

    Scenario: Deleting a cart that is not active
        When I delete the named cart "Project A"
        Then the cart list should show:
            | name      | total  | selected |
            | Project B | €20.00 | yes      |
        And the stored carts of "john@example.com" should be named "Project B"

    Scenario: Deleting the active cart continues with the remaining one
        When I delete the named cart "Project B"
        Then the stored carts of "john@example.com" should be named "Project A"
        And the mini cart should show 1 item
        And the mini cart should show the total "€100.00"
        And the cart list should show:
            | name      | total   | selected |
            | Project A | €100.00 | yes      |

    Scenario Outline: Another customer's cart cannot be <action>, not even with the page's token
        Given I switch to the browser session "Jane"
        And I browse the storefront as "jane@example.com"
        And I create a new named cart "Jane's Cart"
        And I add product "T-Shirt" to the cart
        And I switch to the browser session "main"
        When I open the cart list page
        And I post the storefront form "coreshop" directly with "list={named_cart:Jane's Cart}&<button>="
        Then the storefront should have answered the request with status 422
        And the stored carts of "jane@example.com" should be named "Jane's Cart"
        And the stored carts of "john@example.com" should be named "Project A, Project B"
        And the cart list should show:
            | name      | selected |
            | Project A | no       |
            | Project B | yes      |

        Examples:
            | action   | button     |
            | selected | selectList |
            | deleted  | deleteList |

    Scenario Outline: The cart list changes nothing without its token
        When I open the cart list page
        And I post the storefront form "coreshop" directly with "list={named_cart:Project A}&<button>=&_token=wrong"
        Then the storefront should have answered the request with status 422
        And the stored carts of "john@example.com" should be named "Project A, Project B"
        And the cart list should show:
            | name      | selected |
            | Project A | no       |
            | Project B | yes      |

        Examples:
            | button     |
            | selectList |
            | deleteList |

    Scenario: A GET of the cart list changes nothing
        When I send a GET request to the storefront route "coreshop_cart_list" with "coreshop[list]={named_cart:Project A}&coreshop[deleteList]="
        Then the storefront should have answered the request with status 200
        And the stored carts of "john@example.com" should be named "Project A, Project B"

    Scenario Outline: A visitor is sent to the login for the <page>
        Given I switch to the browser session "visitor"
        When I open the storefront route "<route>"
        Then I should be on the storefront route "coreshop_login"

        Examples:
            | page          | route                      |
            | cart list     | coreshop_cart_list         |
            | new named cart | coreshop_cart_create_named |
