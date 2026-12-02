@ui @payment
Feature: Where a payment leads the customer, for every status it can end in
  In order to know whether my order is paid
  As a customer
  I land on the thank-you page when the payment went through and on the revise page when it did not

  # The payment provider "Card" uses the test gateway "behat_status" (Behat services only): its payment settings have
  # a field "outcome", and the capture ends in that status.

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

  Scenario: The payment step shows the settings of the gateway of the chosen provider
    When I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    Then the page should show the payment settings "outcome"
    When I choose the payment provider "Bankwire"
    Then the page should show the payment settings ""
    When I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "failed"
    And I submit the payment step
    Then I should be on the checkout step "summary"
    And the stored cart of "john@example.com" should have these values:
      | paymentProvider.identifier | Card   |
      | paymentSettings[outcome]   | failed |

  Scenario Outline: A payment that ends <outcome> leads to the <page>
    When I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "<outcome>"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    Then I should be on the storefront route "<route>"
    And the storefront page should show "order-detail=1"
    And the stored order of "john@example.com" should have these values:
      | orderState   | <orderState>   |
      | paymentState | <paymentState> |
    And the stored order of "john@example.com" should have the payments:
      | provider | amount | state     |
      | Card     | 11000  | <payment> |

    Examples:
      | outcome    | page           | route                       | orderState | paymentState     | payment    |
      | captured   | thank-you page | coreshop_checkout_thank_you | confirmed  | paid             | completed  |
      | authorized | thank-you page | coreshop_checkout_thank_you | confirmed  | authorized       | authorized |
      | pending    | thank-you page | coreshop_checkout_thank_you | new        | awaiting_payment | processing |
      | failed     | revise page    | coreshop_order_revise       | new        | awaiting_payment | failed     |
      | cancelled  | revise page    | coreshop_order_revise       | new        | awaiting_payment | cancelled  |

  Scenario Outline: The revise page tells why the payment did not go through (<outcome>)
    When I go through the checkout up to the step "payment"
    And I choose the payment provider "Card"
    And I fill in "paymentSettings.outcome" of the storefront form "coreshop" with "<outcome>"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    Then I should see the revise page of the order "1"
    And I should see the info message "<message>"

    Examples:
      | outcome   | message                                                                                                  |
      | failed    | There was an error during the transaction. Change the payment method, start again or cancel the order.  |
      | cancelled | You have cancelled the transaction. Change the payment method and start again or cancel the order.      |
