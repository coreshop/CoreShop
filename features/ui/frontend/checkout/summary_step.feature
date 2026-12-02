@ui @checkout
Feature: The summary step
  In order to know exactly what I order
  As a customer
  I see my items, gifts, price rules and totals, accept the terms and place the order or ask for a quote

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a product "Hat" priced at 2000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"

  Scenario: Without accepting the terms no order is placed
    Given I add product "T-Shirt" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I submit the order
    Then I should be on the checkout step "summary"
    And the checkout step should show the error "Please accept the terms and conditions."
    And the field "acceptTerms" of the storefront form "coreshop" should show the error "This value should not be blank."
    And there should be 0 stored orders of "john@example.com"

  Scenario: Automatic rules, vouchers and gifts are shown on the summary and stored with the order
    Given adding a cart price rule named "Spring Sale"
    And the cart rule is active
    And the cart rule is not a voucher rule
    And the cart rule has a action discount-percent with 10% discount
    And adding a cart price rule named "Free Hat"
    And the cart rule is active
    And the cart rule is not a voucher rule
    And the cart rule has a action gift-product with product "Hat"
    And adding a cart price rule named "Voucher"
    And the cart rule is active
    And the cart rule is a voucher rule with code "FIVE"
    And the cart rule has a action discount with 5 in currency "EUR" off
    And I add product "T-Shirt" to the cart
    And I apply the voucher code "FIVE"
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order items:
      | name    | gift | removable | total   |
      | T-Shirt | no   | yes       | €100.00 |
      | Hat     | yes  | no        | €0.00   |
    And the page should show the order price rules:
      | rule        | discount           |
      | Voucher     | -€5.00 (-€5.00)    |
      | Spring Sale | -€10.00 (-€10.00)  |
      | Free Hat    |                    |
    And the page should show the order totals "subtotal €100.00; discount -€15.00; shipping €10.00; total €95.00"
    When I accept the checkout terms of service
    And I submit the order
    Then the page should show the order totals "subtotal €100.00; discount -€15.00; shipping €10.00; total €95.00"
    And the stored order of "john@example.com" should have the items:
      | product | quantity | total | gift  |
      | T-Shirt | 1        | 10000 | false |
      | Hat     | 1        | 0     | true  |
    And the stored order of "john@example.com" should have the price rules:
      | rule        | voucherCode | discount |
      | Voucher     | FIVE        | -500     |
      | Spring Sale |             | -1000    |
      | Free Hat    |             | 0        |
    And the stored voucher code "FIVE" should have:
      | uses | 1    |
      | used | true |

  Scenario: The quote button turns the cart into a quote instead of an order
    Given I add product "T-Shirt" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I accept the checkout terms of service
    And I submit the quote
    Then I should be on the storefront route "coreshop_quote_detail"
    And there should be 1 stored quote of "john@example.com"
    And there should be 0 stored orders of "john@example.com"
    And the checkout should have dispatched the events ""

  # Requires 2027.1 (BC break, see branch 2027.x): placing the order and the checkout forms need a CSRF token
  @wip
  Scenario: Placing the order needs the token of the summary: a link of another site places no order
    Given I add product "T-Shirt" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I send a GET request to the storefront route "coreshop_checkout_do"
    Then the storefront should have redirected the request to the storefront route "coreshop_checkout" with "stepIdentifier=summary"
    And there should be 0 stored orders of "john@example.com"
    And there should be 1 stored cart of "john@example.com"
    When I send a GET request to the storefront route "coreshop_checkout_do" with "_token=invalid"
    Then the storefront should have redirected the request to the storefront route "coreshop_checkout" with "stepIdentifier=summary"
    And there should be 0 stored orders of "john@example.com"
    And the checkout should have dispatched the events ""

  # Requires 2027.1 (BC break, see branch 2027.x): placing the order and the checkout forms need a CSRF token
  @wip
  Scenario: The summary form needs its token: a form of another site places no order
    Given I add product "T-Shirt" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I post the storefront form "coreshop" directly with "_token=invalid&acceptTerms=1&submitOrder="
    Then the storefront should have answered the request with status 200
    And there should be 0 stored orders of "john@example.com"
    And the checkout should have dispatched the events ""
    When I post the storefront form "coreshop" directly with "acceptTerms=1&submitOrder="
    Then the storefront should have redirected the request to the storefront route "coreshop_checkout_thank_you" with "token={order_token_of:john@example.com}"
    And there should be 1 stored order of "john@example.com"
