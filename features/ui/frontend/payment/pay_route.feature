@ui @payment
Feature: Paying an order through its pay link
  In order to keep orders and payments private
  As a customer
  I can start the payment of my own orders, nobody else can start the payment of an order by guessing its id

  # /pay/{token} (coreshop_payment_token) needs the secret token of the order. /pay/{order} (coreshop_payment,
  # deprecated) takes the numeric id: it pays only an order of the logged-in customer and answers 404 otherwise.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Doe"
    And the customer "jane@example.com" has an address with country "Austria", "4020", "Linz", "Hauptplatz", "1"

  Scenario: The pay link with the id of my own order pays it
    Given I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    When I open the storefront route "coreshop_payment" with "order={order_of:john@example.com}"
    Then I should see the thank-you page of the order "1"

  Scenario: The pay link with the id of another customer's order is not found
    Given I am logged in as "jane@example.com"
    And I add product "T-Shirt" to the cart
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    And I log out of the storefront
    And I am logged in as "john@example.com"
    When I open the storefront route "coreshop_payment" with "order={order_of:jane@example.com}"
    Then the storefront should answer with status 404
    And the stored order of "jane@example.com" should have the payments:
      | provider | state |
      | Bankwire | new   |

  Scenario: The pay link with an order id is not found for a visitor
    Given I am logged in as "jane@example.com"
    And I add product "T-Shirt" to the cart
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    And I log out of the storefront
    When I open the storefront route "coreshop_payment" with "order={order_of:jane@example.com}"
    Then the storefront should answer with status 404

  Scenario: The pay link with the token works for a guest
    Given configuration guest checkout is enabled
    And I add product "T-Shirt" to the cart
    And I go through the checkout up to the step "address"
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    When I open the storefront route "coreshop_payment_token" with "token={order_token_of:max@example.com}"
    Then I should see the thank-you page of the order "1"
