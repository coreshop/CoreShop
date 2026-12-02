@ui @ui_cache @context
Feature: Shopping in another currency
  In order to see what I pay in my own currency
  As a visitor or customer
  I want to switch the currency and see every price, the cart, the checkout and my order in it

  # The currencies a store offers are those of its countries (here: EUR of Austria, the store's currency, and GBP of
  # Great Britain). Prices are kept in the store's currency (base currency) and converted with the exchange rate;
  # every amount is converted from its base amount and rounded half up (a line total is the converted base line
  # total, not the sum of converted unit prices): 1 EUR = 0.8567 GBP, T-Shirt 19.99 EUR = 17.13 GBP,
  # 2 x T-Shirt 39.98 EUR = 34.25 GBP, shipping 10.00 EUR = 8.57 GBP, total 49.98 EUR = 42.82 GBP (the cart gets the
  # cheapest carrier before the checkout: the totals and the mini cart contain the shipping).
  # The switch is a POST form with the token coreshop_switch_currency (since 2027.1: it is a GET link in 2026.x) and leads
  # back to the page; the chosen currency is a cookie per store (it survives the login and belongs to the browser).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a currency "Sterling" with iso "GBP"
    And the site has a country "Great Britain" with currency "GBP"
    And the country "Great Britain" is valid for store "Austria"
    And the currency "EUR" has a exchange-rate to currency "GBP" of "0.8567"
    And the site has a category "Shirts"
    And the site has a product "T-Shirt" priced at 1999
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"

  Scenario: The store offers the currencies of its countries, its own one first chosen
    When I open the storefront route "coreshop_index"
    Then the storefront currency should be "EUR"
    And the storefront should offer the currencies "EUR, GBP"

  Scenario: Prices of the product page and of the listing are converted
    When I open the product "T-Shirt" in the storefront
    And I switch the storefront currency to "GBP"
    Then I should be on the page of the product "T-Shirt"
    And the storefront currency should be "GBP"
    And the product page should show the price "£17.13"
    When I open the category "Shirts" in the storefront
    Then the product tile "T-Shirt" should show the price "£17.13"

  Scenario: The cart, its totals and the mini cart are converted, the stored cart has the currency
    Given I add product "T-Shirt" to the cart
    And I change "T-Shirt" quantity to 2
    When I switch the storefront currency to "GBP"
    Then I should be on the storefront route "coreshop_cart_summary"
    And the cart should show the items:
      | name    | unitPrice | total  |
      | T-Shirt | £17.13    | £34.25 |
    And the cart should show the totals "subtotal £34.25; shipping £8.57; total £42.82"
    And the mini cart should show the total "£42.82"
    And the latest stored cart should have these values:
      | currency.isoCode     | GBP  |
      | baseCurrency.isoCode | EUR  |
      | total                | 4998 |
      | convertedTotal       | 4282 |

  Scenario: The checkout and the order are in the chosen currency, the stored order keeps both currencies
    Given I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    And I change "T-Shirt" quantity to 2
    And I switch the storefront currency to "GBP"
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals "subtotal £34.25; shipping £8.57; total £42.82"
    When I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the page should show the order totals "subtotal £34.25; shipping £8.57; total £42.82"
    And the stored order of "john@example.com" should have these values:
      | currency.isoCode     | GBP  |
      | baseCurrency.isoCode | EUR  |
      | total                | 4998 |
      | convertedTotal       | 4282 |
      | convertedShipping    | 857  |
    And my order history should list:
      | number | total  |
      | 1      | £42.82 |

  Scenario: The chosen currency stays over the login and belongs to the browser
    Given I add product "T-Shirt" to the cart
    And I switch the storefront currency to "GBP"
    When I open the storefront route "coreshop_login"
    And I log in to the storefront as "john@example.com" with the password "secret"
    Then the storefront currency should be "GBP"
    And the mini cart should show the total "£25.69"
    When I switch to the browser session "other device"
    And I open the storefront route "coreshop_index"
    Then the storefront currency should be "EUR"

  Scenario: Switching back to the store's currency
    Given I add product "T-Shirt" to the cart
    And I switch the storefront currency to "GBP"
    When I switch the storefront currency to "EUR"
    Then the storefront currency should be "EUR"
    And the mini cart should show the total "€29.99"
    And the latest stored cart should have these values:
      | currency.isoCode | EUR |

  # Requires 2027.1 (BC break, see branch 2027.x): switching the currency is a POST form with a CSRF token
  @wip
  Scenario: A link to switch the currency is not allowed
    Given I add product "T-Shirt" to the cart
    When I send a GET request to the storefront route "coreshop_switch_currency" with "currencyCode=GBP"
    Then the storefront should have answered the request with status 405
    And the latest stored cart should have these values:
      | currency.isoCode | EUR |

  # Requires 2027.1 (BC break, see branch 2027.x): switching the currency is a POST form with a CSRF token
  @wip
  Scenario: Switching the currency without the token of the page changes nothing
    Given I add product "T-Shirt" to the cart
    When I send a POST request to the storefront route "coreshop_switch_currency" with "currencyCode=GBP" and the form data "_token=forged"
    And I open the storefront route "coreshop_cart_summary"
    Then the storefront currency should be "EUR"
    And the latest stored cart should have these values:
      | currency.isoCode | EUR |

  Scenario Outline: A currency the store does not offer cannot be chosen
    Given the site has a currency "Dollar" with iso "USD"
    And I add product "T-Shirt" to the cart
    And I open the storefront route "coreshop_cart_summary"
    When I send a POST request to the storefront route "coreshop_switch_currency" with "currencyCode=<code>" and the form data "_token={csrf_token:coreshop_switch_currency}"
    Then the storefront should have answered the request with status 404
    And the latest stored cart should have these values:
      | currency.isoCode | EUR |
    When I open the storefront route "coreshop_cart_summary"
    Then the storefront currency should be "EUR"

    Examples:
      | code |
      | USD  |
      | XYZ  |
