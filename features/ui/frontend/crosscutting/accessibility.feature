@ui @crosscutting
Feature: Basic accessibility of the storefront pages
  A check of the DOM without external tools on the main pages: the document has a language (`lang`), every image a
  text alternative (`alt`, empty for decorative images), every form field a label (`<label for>`, a surrounding
  `<label>`, `aria-label`, `aria-labelledby` or `title`).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a category "Shirts"
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"
    And the product "T-Shirt" has the images "front.png"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |
    And there is an order of customer "john@example.com" with the product "T-Shirt"

  Scenario Outline: A page of the storefront passes the basic accessibility checks
    Given I browse the storefront as "<user>"
    And I start my visit with "<start>"
    When I open the storefront route "<route>" with "<parameters>"
    Then the storefront page should pass the basic accessibility checks

    Examples: Catalog, cart and wishlist
      | user    | start                      | route                     | parameters           |
      | visitor | an empty cart              | coreshop_index            |                      |
      | visitor | an empty cart              | link of category          |                      |
      | visitor | an empty cart              | link of product           |                      |
      | visitor | an empty cart              | coreshop_search           | coreshop[text]=Shirt |
      | visitor | the product in my cart     | coreshop_cart_summary     |                      |
      | visitor | the product in my wishlist | coreshop_wishlist_summary |                      |

    Examples: Checkout
      | user             | start                  | route                       | parameters              |
      | visitor          | the product in my cart | coreshop_checkout           | stepIdentifier=customer |
      | john@example.com | the product in my cart | coreshop_checkout           | stepIdentifier=address  |
      | visitor          | an empty cart          | coreshop_checkout_thank_you | token={order.token}     |
      | visitor          | an empty cart          | coreshop_order_revise       | token={order.token}     |

    Examples: Account
      | user             | start         | route                                    | parameters                                 |
      | visitor          | an empty cart | coreshop_login                           |                                            |
      | visitor          | an empty cart | coreshop_register                        |                                            |
      | visitor          | an empty cart | coreshop_customer_password_reset_request |                                            |
      | john@example.com | an empty cart | coreshop_customer_profile                |                                            |
      | john@example.com | an empty cart | coreshop_customer_orders                 |                                            |
      | john@example.com | an empty cart | coreshop_customer_order_detail           | order={order.id}                           |
      | john@example.com | an empty cart | coreshop_customer_addresses              |                                            |
      | john@example.com | an empty cart | coreshop_customer_address_new            |                                            |
      | john@example.com | an empty cart | coreshop_customer_settings               |                                            |
      | john@example.com | an empty cart | coreshop_customer_change_password        |                                            |

  Scenario Outline: The later steps of the checkout pass the basic accessibility checks
    Given I am logged in as "john@example.com"
    And I add this product to the cart
    When I go through the checkout up to the step "<step>"
    Then the storefront page should pass the basic accessibility checks

    Examples:
      | step     |
      | shipping |
      | payment  |
      | summary  |
