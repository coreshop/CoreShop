@ui @checkout
Feature: The shipping step
  In order to choose how my order comes to me
  As a customer
  I see the carriers that ship my cart with their prices and descriptions

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"

  Scenario: Every carrier shipping the cart is offered with its price and description
    Given the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the carrier "Post" has the description "Delivered in 2 to 3 days"
    And the site has a carrier "DHL" and ships for 15 in currency "EUR"
    And I add product "T-Shirt" to the cart
    When I open the checkout step "address"
    And I submit the address step
    Then I should be on the checkout step "shipping"
    And the shipping step should offer the carriers:
      | carrier | price  | description              |
      | Post    | €10.00 | Delivered in 2 to 3 days |
      | DHL     | €15.00 |                          |
    And the shipping step should have the carrier "Post" chosen
    When I choose the carrier "DHL"
    And I submit the shipping step
    Then I should be on the checkout step "payment"
    And the stored cart of "john@example.com" should have these values:
      | carrier.identifier | DHL  |
      | shipping           | 1500 |

  Scenario: The comment of the shipping step goes with the order
    Given the site has a carrier "Post" and ships for 10 in currency "EUR"
    And I add product "T-Shirt" to the cart
    When I open the checkout step "address"
    And I submit the address step
    And I fill in "comment" of the storefront form "coreshop" with "Please ring twice"
    And I submit the shipping step
    And I choose the payment provider "Bankwire"
    And I submit the payment step
    Then I should be on the checkout step "summary"
    And the page should show the order totals:
      | subtotal      | €100.00           |
      | subtotal-excl | €100.00           |
      | shipping      | €10.00            |
      | shipping-excl | €10.00            |
      | total-tax     | €0.00             |
      | total         | €110.00           |
      | comment       | Please ring twice |
    When I accept the checkout terms of service
    And I submit the order
    Then the stored order of "john@example.com" should have these values:
      | comment | Please ring twice |

  Scenario: Without a carrier for the cart the shipping step says so and does not go on
    Given the site has a carrier "Express"
    And the carrier "Express" ships with a rule that has these conditions and actions:
      | kind      | type   | configuration                                     |
      | condition | amount | {"minAmount": 0, "maxAmount": 50, "gross": true}  |
      | action    | price  | {"price": 25, "currency": "{currency:EUR}"}       |
    And I add product "T-Shirt" to the cart
    When I open the checkout step "address"
    And I submit the address step
    Then I should be on the checkout step "shipping"
    And the shipping step should offer no carrier
    When I submit the shipping step
    Then I should be on the checkout step "shipping"
    And the checkout step should show the error "Please choose a carrier."
    When I open the checkout step "payment"
    Then I should be on the checkout step "shipping"
    And the stored cart of "john@example.com" should have these values:
      | carrier |  |

  Scenario: A cart of digital products skips the shipping step
    Given the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a product "E-Book" priced at 2000
    And the product is active and published and available for store "Austria"
    And the product is a digital product
    And I add product "E-Book" to the cart
    When I open the checkout step "address"
    Then the address step should hide the shipping address
    When I submit the address step
    Then I should be on the checkout step "payment"
    And the checkout progress should show:
      | step     | state   |
      | cart     | done    |
      | customer | done    |
      | address  | done    |
      | payment  | current |
      | summary  | open    |
    When I open the checkout step "shipping"
    Then I should be on the storefront route "coreshop_index"
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals "subtotal €20.00; total €20.00"
    And the stored order of "john@example.com" should have these values:
      | carrier  |   |
      | shipping | 0 |
      | total    | 2000 |
