@ui @ui_precision @crosscutting
Feature: Cart and checkout with six decimal places
  Profile ui_precision (money factor 1 000 000, six decimals shown): amounts of the cart, the checkout and the
  stored order keep six decimals; every step that multiplies (quantities, taxes, percentage discounts) rounds to
  the sixth decimal.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a product "T-Shirt" priced at 100123456
    And the product has the tax rule group "AT"
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the carrier has the tax rule group "AT"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |

  # T-Shirt: 100.123456 net, 120.148147 gross; three of them: 300.370368 net, 360.4444416 -> 360.444442 gross
  Scenario: The cart computes quantities and taxes with six decimals
    When I add 3 of this product to the cart
    Then the cart should show the totals:
      | subtotal      | €360.444442 |
      | subtotal-excl | €300.370368 |
      | shipping      | €12.000000  |
      | shipping-excl | €10.000000  |
      | tax AT        | €62.074074  |
      | total-tax     | €62.074074  |
      | total         | €372.444442 |
    And the latest stored cart should have the items:
      | product | quantity | total     | totalNet  |
      | T-Shirt | 3        | 360444442 | 300370368 |
    And the latest stored cart should have these values:
      | total | 372444442 |

  # 10 % of 300.370368 = 30.0370368 -> 30.037037 net, 36.044444 gross; the tax is gross minus net
  Scenario: A percentage discount is rounded to the sixth decimal
    Given adding a cart price rule named "Ten Percent"
    And the cart rule is active
    And the cart rule is not a voucher rule
    And the cart rule has a action discount-percent with 10% discount
    When I add 3 of this product to the cart
    Then the cart should show the totals:
      | subtotal      | €360.444442 |
      | subtotal-excl | €300.370368 |
      | discount      | -€36.044444 |
      | discount-excl | -€30.037037 |
      | shipping      | €12.000000  |
      | shipping-excl | €10.000000  |
      | tax AT        | €56.066667  |
      | total-tax     | €56.066667  |
      | total         | €336.399998 |
    And the latest stored cart should have the price rules:
      | rule        | discount  | discountNet |
      | Ten Percent | -36044444 | -30037037   |
    And the latest stored cart should have these values:
      | total | 336399998 |

  Scenario: The checkout and the stored order keep the six decimals
    Given I am logged in as "john@example.com"
    And I add 3 of this product to the cart
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals:
      | subtotal      | €360.444442 |
      | subtotal-excl | €300.370368 |
      | shipping      | €12.000000  |
      | shipping-excl | €10.000000  |
      | tax AT        | €62.074074  |
      | total-tax     | €62.074074  |
      | total         | €372.444442 |
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the page should show the order totals "subtotal €360.444442; shipping €12.000000; tax AT €62.074074; total €372.444442"
    And the stored order of "john@example.com" should have these values:
      | total | 372444442 |
    And the stored order of "john@example.com" should have the taxes:
      | name | rate | amount   |
      | AT   | 20   | 62074074 |
    # payments are amounts of the payment provider: minor units of 100, rounded (372.444442 -> 372.44)
    And the latest stored order should have the payments:
      | provider | amount | state |
      | Bankwire | 37244  | new   |
