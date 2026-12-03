@ui @crosscutting
Feature: The e-commerce trackers in the storefront
  Every tracker of the registry for every tracked action: the test web server enables the trackers named by the
  cookie coreshop_behat_trackers ("the storefront uses the tracker", TrackerSwitch), and the steps read what the page
  queued for Google's libraries (window.dataLayer with gtag() calls and pushes, ga.q of analytics.js), which the
  project loads with its own ids. Calls of a request that redirects (cart add/remove) appear on the next page.
  "nothing" = the tracker does not track the action. Universal Analytics and the gtag/analytics.js enhanced
  e-commerce trackers belong to the Universal Analytics era (sunset by Google); they are covered for what they emit.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a configuration
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a category "Shirts"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the product has the tax rule group "AT"
    And the product "T-Shirt" is in category "Shirts"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |

  Scenario Outline: The product page tracks the view of the product
    Given the storefront uses the tracker "<tracker>"
    When I open the product "T-Shirt" in the storefront
    Then the storefront should have tracked "<call>"
    And the storefront should have tracked "<item>" with "<text>"

    Examples:
      | action       | tracker                              | call                                 | item                                 | text    |
      | product view | google-analytics-4                   | gtag event view_item                 | gtag event view_item                 | T-Shirt |
      | product view | google-analytics-4-tag-manager       | dataLayer view_item                  | dataLayer view_item                  | T-Shirt |
      | product view | google-gtag-enhanced-ecommerce       | gtag event view_item                 | gtag event view_item                 | T-Shirt |
      | product view | google-analytics-enhanced-ecommerce  | ga ec:setAction detail               | ga ec:addProduct                     | T-Shirt |
      | product view | google-analytics-universal-ecommerce | nothing                              | nothing                              | T-Shirt |
      | product view | google-gtm-enhanced-ecommerce        | dataLayer csProductDetailImpressions | dataLayer csProductDetailImpressions | T-Shirt |
      | product view | google-gtm-classic-ecommerce         | nothing                              | nothing                              | T-Shirt |

  Scenario Outline: A category page tracks the impressions of its products
    Given the storefront uses the tracker "<tracker>"
    When I open the category "Shirts" in the storefront
    Then the storefront should have tracked "<call>"
    And the storefront should have tracked "<item>" with "<text>"

    Examples:
      | action             | tracker                              | call                           | item                           | text    |
      | product impression | google-analytics-4                   | gtag event view_item_list      | gtag event view_item_list      | T-Shirt |
      | product impression | google-analytics-4-tag-manager       | dataLayer view_item_list       | dataLayer view_item_list       | T-Shirt |
      | product impression | google-gtag-enhanced-ecommerce       | gtag event view_item_list      | gtag event view_item_list      | T-Shirt |
      | product impression | google-analytics-enhanced-ecommerce  | ga ec:addImpression            | ga ec:addImpression            | T-Shirt |
      | product impression | google-analytics-universal-ecommerce | nothing                        | nothing                        | T-Shirt |
      | product impression | google-gtm-enhanced-ecommerce        | dataLayer csProductImpressions | dataLayer csProductImpressions | T-Shirt |
      | product impression | google-gtm-classic-ecommerce         | nothing                        | nothing                        | T-Shirt |

  Scenario Outline: Adding to the cart is tracked on the page after the redirect
    Given the storefront uses the tracker "<tracker>"
    When I add this product to the cart
    Then the storefront should have tracked "<call>"
    And the storefront should have tracked "<item>" with "<text>"

    Examples:
      | action   | tracker                              | call                   | item                   | text    |
      | cart add | google-analytics-4                   | gtag event add_to_cart | gtag event add_to_cart | T-Shirt |
      | cart add | google-analytics-4-tag-manager       | dataLayer add_to_cart  | dataLayer add_to_cart  | T-Shirt |
      | cart add | google-gtag-enhanced-ecommerce       | gtag event add_to_cart | gtag event add_to_cart | T-Shirt |
      | cart add | google-analytics-enhanced-ecommerce  | ga ec:setAction add    | ga ec:addProduct       | T-Shirt |
      | cart add | google-analytics-universal-ecommerce | nothing                | nothing                | T-Shirt |
      | cart add | google-gtm-enhanced-ecommerce        | dataLayer csAddToCart  | dataLayer csAddToCart  | T-Shirt |
      | cart add | google-gtm-classic-ecommerce         | nothing                | nothing                | T-Shirt |

  Scenario Outline: Removing from the cart is tracked on the page after the redirect
    Given I add this product to the cart
    And the storefront uses the tracker "<tracker>"
    When I remove "T-Shirt" from the mini cart
    Then the storefront should have tracked "<call>"
    And the storefront should have tracked "<item>" with "<text>"

    Examples:
      | action      | tracker                              | call                        | item                        | text    |
      | cart remove | google-analytics-4                   | gtag event remove_from_cart | gtag event remove_from_cart | T-Shirt |
      | cart remove | google-analytics-4-tag-manager       | dataLayer remove_from_cart  | dataLayer remove_from_cart  | T-Shirt |
      | cart remove | google-gtag-enhanced-ecommerce       | gtag event remove_from_cart | gtag event remove_from_cart | T-Shirt |
      | cart remove | google-analytics-enhanced-ecommerce  | ga ec:setAction remove      | ga ec:addProduct            | T-Shirt |
      | cart remove | google-analytics-universal-ecommerce | nothing                     | nothing                     | T-Shirt |
      | cart remove | google-gtm-enhanced-ecommerce        | dataLayer csRemoveFromCart  | dataLayer csRemoveFromCart  | T-Shirt |
      | cart remove | google-gtm-classic-ecommerce         | nothing                     | nothing                     | T-Shirt |

  Scenario Outline: A step of the checkout is tracked
    Given I am logged in as "john@example.com"
    And I add this product to the cart
    And the storefront uses the tracker "<tracker>"
    When I open the checkout step "shipping"
    Then the storefront should have tracked "<call>"
    And the storefront should have tracked "<item>" with "<text>"

    Examples:
      | action        | tracker                              | call                         | item                         | text          |
      | checkout step | google-analytics-4                   | gtag event checkout_progress | gtag event checkout_progress | checkout_step |
      | checkout step | google-analytics-4-tag-manager       | dataLayer checkout_progress  | dataLayer checkout_progress  | checkout_step |
      | checkout step | google-gtag-enhanced-ecommerce       | gtag event checkout_progress | gtag event checkout_progress | checkout_step |
      | checkout step | google-analytics-enhanced-ecommerce  | ga ec:setAction checkout     | ga ec:setAction checkout     | step          |
      | checkout step | google-analytics-universal-ecommerce | nothing                      | nothing                      | T-Shirt       |
      | checkout step | google-gtm-enhanced-ecommerce        | dataLayer csCheckout         | dataLayer csCheckout         | T-Shirt       |
      | checkout step | google-gtm-classic-ecommerce         | nothing                      | nothing                      | T-Shirt       |

  Scenario Outline: The thank-you page tracks the order
    Given I am logged in as "john@example.com"
    And I add this product to the cart
    And the storefront uses the tracker "<tracker>"
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the storefront should have tracked "<call>"
    And the storefront should have tracked "<item>" with "<text>"

    Examples:
      | action            | tracker                              | call                        | item                    | text    |
      | checkout complete | google-analytics-4                   | gtag event purchase         | gtag event purchase     | T-Shirt |
      | checkout complete | google-analytics-4-tag-manager       | dataLayer purchase          | dataLayer purchase      | T-Shirt |
      | checkout complete | google-gtag-enhanced-ecommerce       | gtag event purchase         | gtag event purchase     | T-Shirt |
      | checkout complete | google-analytics-enhanced-ecommerce  | ga ec:setAction purchase    | ga ec:addProduct        | T-Shirt |
      | checkout complete | google-analytics-universal-ecommerce | ga ecommerce:addTransaction | ga ecommerce:addItem    | T-Shirt |
      | checkout complete | google-gtm-enhanced-ecommerce        | dataLayer csPurchase        | dataLayer csPurchase    | T-Shirt |
      | checkout complete | google-gtm-classic-ecommerce         | dataLayer transactionId     | dataLayer transactionId | T-Shirt |

  Scenario: Every tracker is covered for every tracked action
    Then every type of the "tracker" registry should be covered by the examples of this feature
