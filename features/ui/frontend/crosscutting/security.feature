@ui @crosscutting
Feature: The last routes of the storefront security sweep
  Every storefront route that changes data is a POST form with a CSRF token or is authorised by a secret token
  (<scratchpad>/STOREFRONT_SECURITY.md lists each route with its scenarios). These are the routes not covered by
  the feature of their area: the fragments that render the add-to-cart and add-to-wishlist forms into product tiles
  (the same actions as the product page, reachable under /_partial) and Payum's routes, which need the payment
  token Payum created for that payment (unknown tokens answer 404, nothing changes).

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And there is an order of customer "john@example.com" with the product "T-Shirt"
    And I open the storefront route "coreshop_index"

  Scenario Outline: The add-to-cart fragment adds nothing without the token of the form
    When I send a POST request to the storefront route "coreshop_partial_cart_add" with "product={product.id}" and the form data "coreshop-{product.id}[cartItem][quantity]=1<token>"
    Then there should be 0 stored carts in total

    Examples:
      | token                                |
      |                                      |
      | &coreshop-{product.id}[_token]=wrong |

  Scenario: A GET of the add-to-cart fragment only renders the form
    When I send a GET request to the storefront route "coreshop_partial_cart_add" with "product={product.id}"
    Then the storefront should have answered the request with status 200
    And there should be 0 stored carts in total

  Scenario Outline: The add-to-wishlist fragment adds nothing without the token of the form
    When I send a POST request to the storefront route "coreshop_partial_wishlist_add" with "product={product.id}" and the form data "coreshop-{product.id}[quantity]=1<token>"
    Then there should be 0 stored wishlists in total

    Examples:
      | token                                |
      |                                      |
      | &coreshop-{product.id}[_token]=wrong |

  Scenario: Payum's return route needs a payment token
    When I send a GET request to the storefront route "coreshop_payment_after" with "payum_token=unknown"
    Then the storefront should have answered the request with status 404
    And the stored order of "john@example.com" should have these values:
      | paymentState | awaiting_payment |

  Scenario Outline: Payum's gateway routes need a payment token
    When I send a <method> request to the storefront route "<route>" with "payum_token=unknown"
    Then the storefront should have answered the request with status 404

    Examples:
      | method | route              |
      | GET    | payum_capture_do   |
      | POST   | payum_capture_do   |
      | GET    | payum_authorize_do |
      | POST   | payum_notify_do    |
      | GET    | payum_sync_do      |
      | GET    | payum_cancel_do    |
      | GET    | payum_refund_do    |
      | GET    | payum_payout_do    |
