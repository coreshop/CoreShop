@ui @storefront
Feature: Every page of the storefront renders
  Every storefront route a visitor or a customer can open is listed in the examples below and opened with the
  fixtures it needs: it answers without an error, lands on the expected route (redirects included) and shows its
  main element. The last scenario fails when the routing has a storefront route that is listed nowhere — add new
  routes to the examples, or to the exceptions when they are no page.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a category "Shirts"
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And there is an order of customer "john@example.com" with the product "T-Shirt"
    And there is a quote of customer "john@example.com" with the product "T-Shirt"
    And the user "john@example.com" requested a password reset with the token "9fbb47aed418eb366941b7e92236596f07276aacb5ec2dedb5f6782b9ac9c452"
    And the customer "john@example.com" has to confirm the newsletter with the token "f0-newsletter-token"

  Scenario Outline: A storefront page renders
    Given I browse the storefront as "<user>"
    And I start my visit with "<start>"
    When I open the storefront route "<route>" with "<parameters>"
    Then the storefront should answer with status 200
    And I should be on the storefront route "<landing>"
    And the storefront page should show "<element>"

    Examples: Catalog
      | user    | start         | route                  | parameters                               | landing                | element                 |
      | visitor | an empty cart | coreshop_index         |                                          | coreshop_index         | latest-products         |
      | visitor | an empty cart | link of product        |                                          | /^data_object_\d+_/   | product-name=T-Shirt    |
      | visitor | an empty cart | link of category       |                                          | /^data_object_\d+_/   | category-name=Shirts    |
      | visitor | an empty cart | coreshop_product_detail | name=t-shirt&product={product.id}       | coreshop_product_detail | product-name=T-Shirt   |
      | visitor | an empty cart | coreshop_search        | coreshop[text]=Shirt                     | coreshop_search        | page-content=search     |
      | visitor | an empty cart | coreshop_category_list | name=shirts&category={category.id}       | coreshop_category_list | category-name=Shirts    |

    Examples: Cart, wishlist and checkout
      | user             | start                      | route                                | parameters                     | landing                              | element                          |
      | visitor          | an empty cart              | coreshop_cart_summary                |                                | coreshop_cart_summary                | cart-empty                       |
      | visitor          | the product in my cart     | coreshop_cart_summary                |                                | coreshop_cart_summary                | cart-items                       |
      | john@example.com | an empty cart              | coreshop_cart_list                   |                                | coreshop_cart_list                   | page-content=cart-list           |
      | john@example.com | an empty cart              | coreshop_cart_create_named           |                                | coreshop_cart_create_named           | cart-name                        |
      | visitor          | an empty cart              | coreshop_wishlist_summary            |                                | coreshop_wishlist_summary            | wishlist-empty                   |
      | visitor          | the product in my wishlist | coreshop_wishlist_summary_identifier | identifier={wishlist.token}    | coreshop_wishlist_summary_identifier | wishlist-items                   |
      | visitor          | an empty cart              | coreshop_checkout                    | stepIdentifier=customer        | coreshop_cart_summary                | cart-empty                       |
      | visitor          | the product in my cart     | coreshop_checkout                    | stepIdentifier=customer        | coreshop_checkout                    | checkout-step-content=customer   |
      | john@example.com | the product in my cart     | coreshop_checkout                    | stepIdentifier=address         | coreshop_checkout                    | checkout-step-content=address    |
      | john@example.com | the product in my cart     | coreshop_checkout                    | stepIdentifier=summary         | coreshop_checkout                    | checkout-step-content=address    |
      | visitor          | an empty cart              | coreshop_checkout_thank_you          | token={order.token}            | coreshop_checkout_thank_you          | order-token                      |
      | visitor          | an empty cart              | coreshop_order_revise                | token={order.token}            | coreshop_order_revise                | order-detail                     |

    Examples: Account
      | user             | start         | route                                    | parameters                                 | landing                                  | element                                  |
      | visitor          | an empty cart | coreshop_login                           |                                            | coreshop_login                           | login-form                               |
      | visitor          | an empty cart | coreshop_register                        |                                            | coreshop_register                        | page-content=register                    |
      | visitor          | an empty cart | coreshop_customer_password_reset_request |                                            | coreshop_customer_password_reset_request | page-content=password-reset-request      |
      | visitor          | an empty cart | coreshop_customer_password_reset         | token={password_reset_token}               | coreshop_customer_password_reset         | page-content=password-reset              |
      | visitor          | an empty cart | coreshop_customer_confirm_newsletter     | token={newsletter_token}                   | coreshop_customer_confirm_newsletter     | page-content=newsletter-confirmation     |
      | visitor          | an empty cart | coreshop_customer_profile                |                                            | coreshop_login                           | login-form                               |
      | john@example.com | an empty cart | coreshop_customer_profile                |                                            | coreshop_customer_profile                | page-content=customer-profile            |
      | john@example.com | an empty cart | coreshop_customer_orders                 |                                            | coreshop_customer_orders                 | page-content=customer-orders             |
      | john@example.com | an empty cart | coreshop_customer_order_detail           | order={order.id}                           | coreshop_customer_order_detail           | page-content=customer-order-detail       |
      | john@example.com | an empty cart | coreshop_quote_detail                    | quote={quote.id}                           | coreshop_quote_detail                    | quote-items                              |
      | john@example.com | an empty cart | coreshop_customer_addresses              |                                            | coreshop_customer_addresses              | page-content=customer-addresses          |
      | john@example.com | an empty cart | coreshop_customer_address_new            |                                            | coreshop_customer_address_new            | page-content=customer-address            |
      | john@example.com | an empty cart | coreshop_customer_address_edit           | name={address.street}&address={address.id} | coreshop_customer_address_edit           | page-content=customer-address            |
      | john@example.com | an empty cart | coreshop_customer_settings               |                                            | coreshop_customer_settings               | page-content=customer-settings           |
      | john@example.com | an empty cart | coreshop_customer_change_password        |                                            | coreshop_customer_change_password        | page-content=customer-change-password    |

  Scenario: Every storefront route is covered by the examples
    Then every storefront route should be opened by the examples of this feature, except:
      | route                           | reason                                                                    |
      | coreshop_payment_after          | Payum returns here after a capture, needs a payment token                 |
      | coreshop_partial_cart_add       | fragment: the add-to-cart form rendered into product tiles               |
      | coreshop_partial_wishlist_add   | fragment: the add-to-wishlist form rendered into product tiles           |
      | coreshop_cart_add               | action: POST target of the add-to-cart form                               |
      | coreshop_cart_create_quote      | action: creates a quote from the cart                                     |
      | coreshop_cart_remove_price_rule | action: removes a voucher from the cart                                   |
      | coreshop_cart_remove            | action: removes an item from the cart                                     |
      | coreshop_cart_check_shipment    | fragment and action: the shipping estimate of the cart page               |
      | coreshop_checkout_do            | action: target of the summary step, places the order                      |
      | coreshop_customer_address_delete | action: deletes an address                                               |
      | coreshop_login_check            | action: target of the login form (handled by the firewall)                |
      | coreshop_logout                 | action: logs out, needs the CSRF token of the logout link (login_and_logout.feature) |
      | coreshop_order_revise_pay       | action: starts the payment of a revised order                             |
      | coreshop_payment                | action: starts the payment of an order (deprecated numeric route)         |
      | coreshop_payment_token          | action: starts the payment of an order                                    |
      | coreshop_wishlist_add           | action: POST target of the add-to-wishlist form                           |
      | coreshop_wishlist_remove        | action: removes an item from the wishlist                                 |
      | coreshop_switch_currency        | action: switches the currency (POST with token) and redirects back to the referring page (header.feature, context/currency.feature) |
