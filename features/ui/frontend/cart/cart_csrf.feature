@ui @cart
Feature: Removing from the cart and creating a quote need the page's CSRF token
    In order to keep my cart as I left it
    As a customer
    I want links and forms of other sites to change nothing

    # The cart actions are POST forms with a CSRF token (coreshop_cart_remove,
    # coreshop_cart_remove_price_rule, coreshop_cart_create_quote). A GET (a link, an image of another
    # site) is not allowed; a POST without the token, with a wrong one or with the token of another
    # form changes nothing and lands on the cart. Rows: <scratchpad>/STOREFRONT_SECURITY.md.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product "T-Shirt" priced at 1000
        And the product is active and published and available for store "Austria"
        And adding a cart price rule named "Spring"
        And the cart rule is active
        And the cart rule is a voucher rule with code "SPRING"
        And the cart rule has a action discount with 2 in currency "EUR" off
        And I start my visit with "the product in my cart"
        And I apply the voucher code "SPRING"

    Scenario: Removing an item through the cart page works
        When I remove product "T-Shirt" from the cart
        Then I should see the success message "Item removed"
        And my cart should be empty
        And the latest stored cart should have the items:
            | product |

    Scenario: Removing an item through the mini cart works
        When I remove "T-Shirt" from the mini cart
        Then the latest stored cart should have the items:
            | product |

    # Requires 2027.1 (BC break, see branch 2027.x): cart actions are POST forms with a CSRF token
    @wip
    Scenario: A link to remove an item is not allowed
        When I send a GET request to the storefront route "coreshop_cart_remove" with "cartItem={cart_item:T-Shirt}"
        Then the storefront should have answered the request with status 405
        And the latest stored cart should have the items:
            | product | quantity |
            | T-Shirt | 1        |

    # Requires 2027.1 (BC break, see branch 2027.x): cart actions are POST forms with a CSRF token
    @wip
    Scenario Outline: Removing an item without the token of the page changes nothing
        When I see the summary of my cart
        And I send a POST request to the storefront route "coreshop_cart_remove" with "cartItem={cart_item:T-Shirt}" and the form data "<form data>"
        Then the storefront should have redirected the request to the storefront route "coreshop_cart_summary"
        And the latest stored cart should have the items:
            | product | quantity |
            | T-Shirt | 1        |
        And the cart should show the items:
            | name    | removable |
            | T-Shirt | yes       |

        Examples:
            | form data                       |
            |                                 |
            | _token=wrong                    |
            | _token={form_token:coreshop}    |

    Scenario: An item of another visitor's cart cannot be removed, not even with a valid token
        Given the site has a product "Hat" priced at 2000
        And the product is active and published and available for store "Austria"
        And I switch to the browser session "other visitor"
        And I start my visit with "the product in my cart"
        And I switch to the browser session "main"
        When I see the summary of my cart
        And I send a POST request to the storefront route "coreshop_cart_remove" with "cartItem={cart_item:Hat}" and the form data "_token={csrf_token:coreshop_cart_remove}"
        Then the storefront should have redirected the request to the storefront route "coreshop_index"
        And the latest stored cart should have the items:
            | product | quantity |
            | Hat     | 1        |
        And the cart should show the items:
            | name    |
            | T-Shirt |

    Scenario: Removing an unknown item changes nothing
        When I see the summary of my cart
        And I send a POST request to the storefront route "coreshop_cart_remove" with "cartItem=999999999" and the form data "_token={csrf_token:coreshop_cart_remove}"
        Then the storefront should have redirected the request to the storefront route "coreshop_index"
        And the latest stored cart should have the items:
            | product | quantity |
            | T-Shirt | 1        |

    Scenario: Removing a voucher through the cart page works
        When I remove the voucher "SPRING" from the cart
        Then I should see the success message "Voucher has been successfully removed"
        And the cart should show no price rules
        And the latest stored cart should have the price rules:
            | rule |

    # Requires 2027.1 (BC break, see branch 2027.x): cart actions are POST forms with a CSRF token
    @wip
    Scenario: A link to remove a voucher is not allowed
        When I send a GET request to the storefront route "coreshop_cart_remove_price_rule" with "code=SPRING"
        Then the storefront should have answered the request with status 405
        And the latest stored cart should have the price rules:
            | rule   | voucherCode |
            | Spring | SPRING      |

    # Requires 2027.1 (BC break, see branch 2027.x): cart actions are POST forms with a CSRF token
    @wip
    Scenario Outline: Removing a voucher without the token of the page changes nothing
        When I see the summary of my cart
        And I send a POST request to the storefront route "coreshop_cart_remove_price_rule" and the form data "code=SPRING&<token>"
        Then the storefront should have redirected the request to the storefront route "coreshop_cart_summary"
        And the latest stored cart should have the price rules:
            | rule   | voucherCode |
            | Spring | SPRING      |
        And the cart should show the price rules:
            | rule   | removable |
            | Spring | yes       |

        Examples:
            | token                        |
            | _token=                      |
            | _token=wrong                 |
            | _token={form_token:coreshop} |

    # Requires 2027.1 (BC break, see branch 2027.x): cart actions are POST forms with a CSRF token
    @wip
    Scenario: A link to turn the cart into a quote is not allowed
        When I send a GET request to the storefront route "coreshop_cart_create_quote"
        Then the storefront should have answered the request with status 405
        And there should be 0 stored quotes in total
        And there should be 1 stored cart in total

    # Requires 2027.1 (BC break, see branch 2027.x): cart actions are POST forms with a CSRF token
    @wip
    Scenario: Turning the cart into a quote without the token changes nothing
        When I see the summary of my cart
        And I send a POST request to the storefront route "coreshop_cart_create_quote" and the form data "_token=wrong"
        Then the storefront should have redirected the request to the storefront route "coreshop_cart_summary"
        And there should be 0 stored quotes in total
        And there should be 1 stored cart in total
