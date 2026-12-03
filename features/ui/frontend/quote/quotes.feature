@ui @quote
Feature: Requesting a quote instead of ordering
  In order to get an offer before I buy
  As a customer
  I want to turn my cart into a quote from the cart or from the summary of the checkout and see it afterwards

  # A quote is the cart in the sale state "quote" with a quote number (QuoteCommitter: copies of the addresses, the
  # cart is gone afterwards). The cart page has a "Request a quote" button (POST with the token
  # coreshop_cart_create_quote, since 2027.1; a form without token in 2026.x); visitors are sent to the login page first and come back to the cart,
  # an empty cart and a customer without address get a message (before 2026.3.2 a visitor's cart turned into a quote
  # nobody could open, and a cart without address failed with 500). The quote page shows the quote to its customer
  # only (others are sent to the homepage, visitors to the login page) with addresses, items, quantities and totals
  # (Common/order_detail partials since 2026.3.2; before, the quantity column was empty for normal items).
  # A quote cannot be turned into an order in the storefront (the sale workflow has no transition from "quote")
  # and there is no list of quotes in the account.
  #
  # Store with net prices: T-Shirt 100.00 + 20% tax = 120.00, the carrier Post 10.00 + 20% tax = 12.00 (the cart of a
  # customer with a default address gets the cheapest carrier before the checkout).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the product has the tax rule group "AT"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the carrier "Post" has tax rule group "AT"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |
    And the address is the default address of the customer "john@example.com"

  Scenario: Requesting a quote from the cart
    Given I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    And I add product "T-Shirt" to the cart
    Then the cart should offer requesting a quote
    When I request a quote from the cart
    Then I should be on the storefront route "coreshop_quote_detail"
    And the storefront page should show "quote-detail"
    And the page should show the order items:
      | name    | quantity | unitPrice | total   |
      | T-Shirt | 2        | €120.00   | €240.00 |
    And the page should show the order totals "subtotal €240.00; shipping €12.00; total-tax €42.00; total €252.00"
    And the page should show the invoice address "John Doe / Freiung / 4600 / Austria"
    And there should be 1 stored quote of "john@example.com"
    And the latest stored quote should have the items:
      | product | quantity | total |
      | T-Shirt | 2        | 24000 |
    And the latest stored quote should have these values:
      | quoteNumber          | /^\S+$/ |
      | invoiceAddress.street | Freiung |
    And the mini cart should show 0 items
    And there should be 0 stored orders of "john@example.com"

  Scenario: Requesting a quote on the summary step of the checkout keeps carrier and shipping
    Given I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I accept the checkout terms of service
    And I submit the quote
    Then I should be on the storefront route "coreshop_quote_detail"
    And the page should show the order totals "subtotal €120.00; shipping €12.00; total €132.00"
    And the latest stored quote should have these values:
      | carrier.identifier | Post  |
      | total              | 13200 |

  Scenario: A visitor is asked to log in and requests the quote afterwards
    Given I add product "T-Shirt" to the cart
    Then the cart should offer requesting a quote
    When I request a quote from the cart
    Then I should be on the storefront route "coreshop_login"
    And there should be 0 stored quotes in total
    When I log in to the storefront as "john@example.com" with the password "secret"
    Then I should be on the storefront route "coreshop_cart_summary"
    When I request a quote from the cart
    Then I should be on the storefront route "coreshop_quote_detail"
    And the latest stored quote should have the items:
      | product | quantity |
      | T-Shirt | 1        |

  Scenario: An empty cart offers no quote, and a crafted request makes none
    Given I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    And I opened the storefront route "coreshop_cart_summary"
    When I send a POST request to the storefront route "coreshop_cart_remove" with "cartItem={cart_item:T-Shirt}" and the form data "_token={csrf_token:coreshop_cart_remove}"
    And I send a POST request to the storefront route "coreshop_cart_create_quote" and the form data "_token={csrf_token:coreshop_cart_create_quote}"
    Then the storefront should have redirected the request to the storefront route "coreshop_cart_summary"
    And there should be 0 stored quotes in total
    When I open the storefront route "coreshop_cart_summary"
    Then the cart should not offer requesting a quote

  Scenario: A customer without address is asked to add one first
    Given the site has a customer "max@example.com" with password "secret" and name "Max" "Muster"
    And I am logged in as "max@example.com"
    And I add product "T-Shirt" to the cart
    When I request a quote from the cart
    Then I should be on the storefront route "coreshop_cart_summary"
    And I should see the error message "Please add an address to your account before requesting a quote."
    And there should be 0 stored quotes in total
    And the latest stored cart should have the items:
      | product | quantity |
      | T-Shirt | 1        |

  Scenario Outline: A quote of another customer or an unknown quote is not shown
    Given the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
    And the customer "jane@example.com" has an address with country "Austria", "1010", "Wien", "Ring", "1"
    And there is a quote of customer "jane@example.com" with the product "T-Shirt"
    And there is an order of customer "john@example.com" with the product "T-Shirt"
    And I am logged in as "john@example.com"
    When I open the storefront route "coreshop_quote_detail" with "quote=<quote>"
    Then I should be on the storefront route "coreshop_index"

    Examples:
      | quote                       |
      | {quote_of:jane@example.com} |
      | {order_of:john@example.com} |
      | 999999                      |

  Scenario: The quote page of a visitor asks for the login
    Given there is a quote of customer "john@example.com" with the product "T-Shirt"
    When I open the storefront route "coreshop_quote_detail" with "quote={quote.id}"
    Then I should be on the storefront route "coreshop_login"

  # A guest (guest checkout) cannot open a quote: before 2026.3.2 the summary offered the quote button to guests, the
  # cart turned into a quote and the guest landed on the login page without cart and without quote.
  Scenario: A guest of the checkout is offered no quote, a crafted summary form makes none
    Given configuration guest checkout is enabled
    And I add product "T-Shirt" to the cart
    And I go through the checkout up to the step "summary"
    Then the storefront page should not show "submit-quote"
    When I post the storefront form "coreshop" directly with "acceptTerms=1&submitQuote="
    Then the storefront should have redirected the request to the storefront route "coreshop_checkout" with "stepIdentifier=summary"
    And there should be 0 stored quotes in total
    And the latest stored cart should have the items:
      | product | quantity |
      | T-Shirt | 1        |
