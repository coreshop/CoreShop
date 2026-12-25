@ui @payment
Feature: The pay and thank-you pages of an order are served for a limited time
  In order to keep the data of an order private
  As a shop owner
  I limit how long the pages that only need the token of an order are served, and a paid or cancelled order is not paid again

  # core_shop_order.order_token_lifetime (seconds after the order date, 0 = no limit, the default) applies to the
  # thank-you page, the revise page and the payment routes; past it they answer as for an unknown token.
  # core_shop_order.allow_payment_of_settled_orders (default false): the payment routes start no payment for an order
  # that is paid, authorized, refunded or cancelled. The scenarios set both through Setup\OrderTokenAccessContext.
  # The payment provider "Card" uses the test gateway "behat_status": the capture ends in the chosen outcome.
  # The browser that comes back from the payment provider keeps the pages of its order for another lifetime (the
  # checkout itself ends with such a return), so the scenarios about an expired order start a new session first.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a payment provider "Card" using factory "behat_status"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart

  Scenario: Without a lifetime the pages of an old order are served
    Given I check out with the carrier "Post" and the payment provider "Bankwire"
    And the stored order of "john@example.com" was placed 400 days ago
    When I open the storefront route "coreshop_checkout_thank_you" with "token={order_token_of:john@example.com}"
    Then I should see the thank-you page of the order "1"
    When I open the storefront route "coreshop_order_revise" with "token={order_token_of:john@example.com}"
    Then I should see the revise page of the order "1"
    When I open the storefront route "coreshop_payment_token" with "token={order_token_of:john@example.com}"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have the payments:
      | provider | state |
      | Bankwire | new   |
      | Bankwire | new   |

  Scenario: Within the lifetime the pages of an order are served
    Given the order token lifetime is 3600 seconds
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    And the stored order of "john@example.com" was placed 30 minutes ago
    When I open the storefront route "coreshop_checkout_thank_you" with "token={order_token_of:john@example.com}"
    Then I should see the thank-you page of the order "1"
    When I open the storefront route "coreshop_order_revise" with "token={order_token_of:john@example.com}"
    Then I should see the revise page of the order "1"
    When I open the storefront route "coreshop_payment_token" with "token={order_token_of:john@example.com}"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have the payments:
      | provider | state |
      | Bankwire | new   |
      | Bankwire | new   |

  Scenario: Past the lifetime the thank-you page answers like an unknown token
    Given the order token lifetime is 3600 seconds
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    And the stored order of "john@example.com" was placed 2 hours ago
    And I log out of the storefront
    And I am logged in as "john@example.com"
    When I open the storefront route "coreshop_checkout_thank_you" with "token={order_token_of:john@example.com}"
    Then I should be on the storefront route "coreshop_index"
    When I open the storefront route "coreshop_checkout_thank_you" with "token=unknown"
    Then I should be on the storefront route "coreshop_index"

  Scenario Outline: Past the lifetime the route <route> is not found
    Given the order token lifetime is 3600 seconds
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    And the stored order of "john@example.com" was placed 2 hours ago
    And I log out of the storefront
    And I am logged in as "john@example.com"
    When I open the storefront route "<route>" with "<parameters>"
    Then the storefront should answer with status 404
    And the stored order of "john@example.com" should have the payments:
      | provider | state |
      | Bankwire | new   |

    Examples:
      | route                     | parameters                               |
      | coreshop_payment_token    | token={order_token_of:john@example.com}  |
      | coreshop_payment          | order={order_of:john@example.com}        |
      | coreshop_order_revise_pay | token={order_token_of:john@example.com}  |
      | coreshop_order_revise     | token={order_token_of:john@example.com}  |

  # The return from the payment provider is identified by the Payum token of the payment, not by the order token:
  # the payment is processed whatever the age of the order, and the browser that returns keeps the pages of the order.
  Scenario: A payment started in time is processed and confirmed when the provider sends me back late
    Given the order token lifetime is 3600 seconds
    And I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "failed"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    And I should see the revise page of the order "1"
    And a payment that will end "captured" was started for the stored order of "john@example.com"
    And the stored order of "john@example.com" was placed 2 hours ago
    When the payment provider sends me back to the shop
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have these values:
      | orderState   | confirmed |
      | paymentState | paid      |
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state     |
      | Card     | 11000  | failed    |
      | Card     | 11000  | completed |
    # the thank-you page stays with the browser that paid, another visitor with the link gets nothing
    When I open the storefront route "coreshop_checkout_thank_you" with "token={order_token_of:john@example.com}"
    Then I should see the thank-you page of the order "1"
    When I switch to the browser session "another visitor"
    And I open the storefront route "coreshop_checkout_thank_you" with "token={order_token_of:john@example.com}"
    Then I should be on the storefront route "coreshop_index"

  Scenario: A payment that fails when the provider sends me back late can be revised
    Given the order token lifetime is 3600 seconds
    And I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "failed"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    And I should see the revise page of the order "1"
    And a payment that will end "cancelled" was started for the stored order of "john@example.com"
    And the stored order of "john@example.com" was placed 2 hours ago
    When the payment provider sends me back to the shop
    Then I should see the revise page of the order "1"
    When I choose the payment provider "Bankwire"
    And I submit the storefront form "coreshop" with the button "submitPayment"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state     |
      | Card     | 11000  | failed    |
      | Card     | 11000  | cancelled |
      | Bankwire | 11000  | new       |

  Scenario Outline: The pay link of an order that is <paymentState> starts no further payment
    Given I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "<outcome>"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    And I should see the thank-you page of the order "1"
    When I open the storefront route "<route>" with "<parameters>"
    Then the storefront should answer with status 404
    And the stored order of "john@example.com" should have these values:
      | paymentState | <paymentState> |
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state     |
      | Card     | 11000  | <payment> |

    Examples:
      | outcome    | paymentState | payment    | route                     | parameters                              |
      | captured   | paid         | completed  | coreshop_payment_token    | token={order_token_of:john@example.com} |
      | captured   | paid         | completed  | coreshop_payment          | order={order_of:john@example.com}       |
      | captured   | paid         | completed  | coreshop_order_revise_pay | token={order_token_of:john@example.com} |
      | authorized | authorized   | authorized | coreshop_payment_token    | token={order_token_of:john@example.com} |

  Scenario: The pay link of an order whose payment is still awaited starts another payment
    Given I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "pending"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    And I should see the thank-you page of the order "1"
    When I open the storefront route "coreshop_payment_token" with "token={order_token_of:john@example.com}"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state      |
      | Card     | 11000  | processing |
      | Card     | 11000  | processing |

  Scenario: The pay link of a cancelled order starts no payment
    Given I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "failed"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    And I should see the revise page of the order "1"
    And I submit the storefront form "coreshop" with the button "cancel"
    And I should be on the cart summary page
    When I open the storefront route "coreshop_payment_token" with "token={order_token_of:john@example.com}"
    Then the storefront should answer with status 404
    And the stored order of "john@example.com" should have these values:
      | orderState | cancelled |
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state  |
      | Card     | 11000  | failed |

  Scenario: With paying settled orders allowed the pay link of a paid order starts another payment
    Given paying settled orders again is allowed
    And I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "captured"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    And I should see the thank-you page of the order "1"
    When I open the storefront route "coreshop_payment_token" with "token={order_token_of:john@example.com}"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state     |
      | Card     | 11000  | completed |
      | Card     | 11000  | completed |

  Scenario: Paying a settled order again leaves out what a credit voucher paid
    Given paying settled orders again is allowed
    And adding a cart price rule named "Gift Card"
    And the cart rule is active
    And the cart rule is a voucher rule with code "CREDIT"
    And the cart rule has a action voucher credit
    And the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
    And I apply the voucher code "CREDIT"
    And I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "captured"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    And I should see the thank-you page of the order "1"
    When I open the storefront route "coreshop_payment_token" with "token={order_token_of:john@example.com}"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have the payments:
      | provider | voucher | amount | state     |
      |          | CREDIT  | 3000   | completed |
      | Card     |         | 8000   | completed |
      | Card     |         | 8000   | completed |
