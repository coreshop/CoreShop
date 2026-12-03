@ui @ui_cache @storefront
Feature: The header of the storefront
  The header on every page: mini cart, currency switcher, account menu, search and links.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a category "Shirts"
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"

  Scenario: The mini cart shows the cart and removes items from it
    When I add this product to the cart
    Then the mini cart should show 1 item
    And the mini cart should show the total "€10.00"
    And the mini cart should list:
      | name    | quantity | total  |
      | T-Shirt | x1       | €10.00 |
    And the mini cart should show the subtotal "€10.00" and the total "€10.00"
    And there should be 1 stored cart in total
    And the latest stored cart should have the items:
      | product | quantity | total |
      | T-Shirt | 1        | 1000  |
    When I remove "T-Shirt" from the mini cart
    Then the mini cart should show 0 items
    And the latest stored cart should have the items:
      | product |

  Scenario: The mini cart leads to the cart and to the checkout
    Given I add this product to the cart
    When I go to the checkout from the mini cart
    Then I should be on the storefront route "coreshop_checkout"
    And the storefront page should show "checkout-step-content=customer"
    When I go to the cart from the mini cart
    Then I should be on the storefront route "coreshop_cart_summary"

  Scenario: Switching the currency
    Given the site has a currency "Sterling" with iso "GBP"
    And the site has a country "Great Britain" with currency "GBP"
    And the country "Great Britain" is valid for store "Austria"
    And the currency "EUR" has a exchange-rate to currency "GBP" of "0.5"
    And I add this product to the cart
    Then the storefront currency should be "EUR"
    And the storefront should offer the currencies "EUR, GBP"
    When I switch the storefront currency to "GBP"
    Then the storefront currency should be "GBP"
    And the mini cart should show the total "£5.00"
    And the latest stored cart should have these values:
      | currency.isoCode | GBP |

  Scenario: A visitor is offered to log in or to register
    When I open the storefront route "coreshop_index"
    Then I should not be logged in to the storefront
    And the storefront language should be "en"
    And the storefront should offer the languages "en, de, fr"
    And the header should offer the "login" link
    And the header should offer the "register" link
    And the header should not offer the "account" link
    When I follow the "register" link of the header
    Then I should be on the storefront route "coreshop_register"

  Scenario: Switching the language keeps the page
    When I open the storefront route "coreshop_cart_summary"
    And I switch the storefront language to "de"
    Then I should be on the storefront route "coreshop_cart_summary"
    And I should be on the storefront path "/de/shop/cart"
    And the storefront language should be "de"

  Scenario: The account menu of a customer
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And I am logged in as "john@example.com"
    When I open the storefront route "coreshop_index"
    Then I should be logged in to the storefront
    And the account menu should greet "Hi, John Doe"
    And the account menu should offer "Profile, Order History, Addresses, Personal Information, Change Password"
    When I open "Addresses" in the account menu
    Then I should be on the storefront route "coreshop_customer_addresses"
    When I log out of the storefront
    Then I should not be logged in to the storefront
    And I should be on the storefront route "coreshop_login"

  Scenario: Searching for products
    When I open the storefront route "coreshop_index"
    And I search the storefront for "Shirt"
    Then I should be on the storefront route "coreshop_search"
    And the storefront page should show "product-tile=T-Shirt"

  Scenario: The wishlist link leads to the wishlist
    Given I add this product to the wishlist
    When I open the storefront route "coreshop_index"
    And I follow the "wishlist" link of the header
    Then I should be on the storefront route "coreshop_wishlist_summary"
    And the storefront page should show "wishlist-item-row=T-Shirt"
    And there should be 1 stored wishlist in total
    And the latest stored wishlist should have the products "T-Shirt"
