@ui @context
Feature: Shopping in one of several stores
  In order to sell in several markets from one installation
  As a shop owner
  I want every store to show its own products, prices, currency, carriers and payment providers and keep its own carts

  # Stores are resolved per request: the Pimcore site of the host (the store of that site, else the default store);
  # the test environment adds the debug store context (cookie _store_id, "I change my current store to ...").
  # Carriers and payment providers belong to stores (here: Post and Bankwire to Austria, DHL and Card to Germany).
  # The site of the last scenario has the root document /uk (language "de"), its domain is the other host name of the
  # test web server (127.0.0.1 instead of localhost); prices are formatted for the language (79,99 £).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a country "Germany" with currency "EUR"
    And the site has a store "Germany" with country "Germany" and currency "EUR"
    And the site has a carrier "DHL"
    And the site has a payment provider "Card" using factory "offline"
    And the site has a category "Shirts"
    And the category "Shirts" is only available for store "Austria"
    And the category "Shirts" is also available for store "Germany"
    And the site has a product "T-Shirt" priced at 10000 for store "Austria"
    And the product "T-Shirt" is priced at 8999 for store "Germany"
    And the product "T-Shirt" is active and published and available for store "Austria"
    And the product "T-Shirt" is also available for store "Germany"
    And the product "T-Shirt" is in category "Shirts"
    And the site has a product "Hat" priced at 2000 for store "Austria"
    And the product "Hat" is active and published and available for store "Austria"
    And the product "Hat" is in category "Shirts"

  Scenario: Every store shows its own prices and products
    Given I changed my current store to "Germany"
    When I open the category "Shirts" in the storefront
    Then the listing should show the products "T-Shirt"
    And the product tile "T-Shirt" should show the price "€89.99"
    When I open the product "T-Shirt" in the storefront
    Then the product page should show the price "€89.99"
    When I change my current store to "Austria"
    And I open the category "Shirts" in the storefront
    Then the listing should show the products "Hat, T-Shirt" in any order
    And the product tile "T-Shirt" should show the price "€100.00"

  Scenario: A product of another store is neither shown nor found
    Given I changed my current store to "Germany"
    When I open the product "Hat" in the storefront
    Then the storefront should answer with status 404
    When I open the storefront route "coreshop_search" with "coreshop[text]=Hat"
    Then the listing should show no products

  Scenario: Every store keeps its own cart
    Given I add product "T-Shirt" to the cart
    When I change my current store to "Germany"
    And I open the storefront route "coreshop_cart_summary"
    Then the storefront page should show "cart-empty"
    When I add product "T-Shirt" to the cart
    Then I should see "T-Shirt" with unit price "€89.99" in my cart
    And there should be 2 stored carts in total
    And the latest stored cart should have these values:
      | store.name | Germany |
      | total      | 8999    |
    When I change my current store to "Austria"
    And I open the storefront route "coreshop_cart_summary"
    Then I should see "T-Shirt" with unit price "€100.00" in my cart

  Scenario: The checkout of a store offers its carriers and payment providers, the order belongs to the store
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Germany", "10115", "Berlin", "Invalidenstraße", "1"
    And I am logged in as "john@example.com"
    And I changed my current store to "Germany"
    And I add product "T-Shirt" to the cart
    When I go through the checkout up to the step "shipping"
    Then the shipping step should offer the carriers "DHL"
    When I choose the carrier "DHL"
    And I submit the shipping step
    Then the payment step should offer the payment providers "Card"
    When I choose the payment provider "Card"
    And I submit the payment step
    And I accept the checkout terms of service
    And I submit the order
    Then I should see the thank-you page of the order "1"
    And the stored order of "john@example.com" should have these values:
      | store.name                 | Germany |
      | carrier.identifier         | DHL     |
      | paymentProvider.identifier | Card    |
      | total                      | 8999    |

  Scenario: A store with another currency shows its prices in its currency
    Given the site has a currency "Sterling" with iso "GBP"
    And the site has a country "Great Britain" with currency "GBP"
    And the site has a store "Great Britain" with country "Great Britain" and currency "GBP"
    And the product "T-Shirt" is priced at 7999 for store "Great Britain"
    And the product "T-Shirt" is also available for store "Great Britain"
    And I changed my current store to "Great Britain"
    When I open the product "T-Shirt" in the storefront
    Then the product page should show the price "£79.99"
    And the storefront currency should be "GBP"
    # one currency: nothing to switch to
    And the storefront should offer the currencies ""

  Scenario: The store of a Pimcore site is chosen by the host of the request
    Given the site has a currency "Sterling" with iso "GBP"
    And the site has a country "Great Britain" with currency "GBP"
    And the site has a store "Great Britain" with country "Great Britain" and currency "GBP"
    And the product "T-Shirt" is priced at 7999 for store "Great Britain"
    And the product "T-Shirt" is also available for store "Great Britain"
    And there is a document-page at path "/" with key "uk"
    And the document-page is a Site
    And the site has main-domain "127.0.0.1"
    And the store "Great Britain" belongs to the site
    When I open the storefront path "/de/shop/search?coreshop[text]=Shirt" on the host "127.0.0.1"
    Then the storefront language should be "de"
    And the storefront currency should be "GBP"
    And the product tile "T-Shirt" should show the price "79,99 £"
    When I open the storefront path "/en/shop/search?coreshop[text]=Shirt"
    Then the storefront currency should be "EUR"
    And the product tile "T-Shirt" should show the price "€100.00"
