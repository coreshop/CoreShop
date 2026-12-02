@ui @payment
Feature: Revising the payment of an order
  In order to complete an order whose payment did not go through
  As a customer
  I pay again with the same or another payment method, or cancel the order and get my cart back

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
    And I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "failed"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order

  Scenario: Paying again with another payment method leads to the thank-you page
    Given I should see the revise page of the order "1"
    When I choose the payment provider "Bankwire"
    Then the page should show the payment settings ""
    When I submit the storefront form "coreshop" with the button "submitPayment"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have these values:
      | paymentProvider.identifier | Bankwire  |
      | orderState                 | confirmed |
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state  |
      | Card     | 11000  | failed |
      | Bankwire | 11000  | new    |

  Scenario: Paying again with the same method and its settings of the revise page
    Given I should see the revise page of the order "1"
    When I choose the payment provider "Card"
    Then the page should show the payment settings "outcome"
    When I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "captured"
    And I submit the storefront form "coreshop" with the button "submitPayment"
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have these values:
      | orderState   | confirmed |
      | paymentState | paid      |
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state     |
      | Card     | 11000  | failed    |
      | Card     | 11000  | completed |

  Scenario: Cancelling the order on the revise page puts its items back into the cart
    Given I should see the revise page of the order "1"
    When I submit the storefront form "coreshop" with the button "cancel"
    Then I should be on the cart summary page
    And I should see the success message "Your order has been cancelled. Its items are in your cart again."
    And the stored order of "john@example.com" should have these values:
      | orderState   | cancelled |
      | paymentState | cancelled |
    And the stored cart of "john@example.com" should have the items:
      | product | quantity |
      | T-Shirt | 1        |
    When I open the storefront route "coreshop_order_revise" with "token={order_token_of:john@example.com}"
    Then I should see the info message "You can no longer change payment of this order"

  # Requires 2027.1 (BC break, see branch 2027.x): placing the order and the checkout forms need a CSRF token
  @wip
  Scenario: The cancel button needs the token of the revise page
    Given I should see the revise page of the order "1"
    When I post the storefront form "coreshop" directly with "_token=invalid&cancel="
    Then the storefront should have redirected the request to the storefront route "coreshop_order_revise" with "token={order_token_of:john@example.com}"
    And the stored order of "john@example.com" should have these values:
      | orderState | new |
    And there should be 0 stored carts of "john@example.com"

  Scenario: The revise page of a paid order leads to the homepage
    Given I should see the revise page of the order "1"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "captured"
    And I submit the storefront form "coreshop" with the button "submitPayment"
    When I open the storefront route "coreshop_order_revise" with "token={order_token_of:john@example.com}"
    Then I should be on the storefront route "coreshop_index"
    And the stored order of "john@example.com" should have these values:
      | paymentState | paid |

  Scenario: The revise page of an unknown order is not found
    When I open the storefront route "coreshop_order_revise" with "token=this-token-does-not-exist"
    Then the storefront should answer with status 404
