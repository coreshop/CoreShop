@ui @crosscutting
Feature: The storefront on a phone
  A window of 390 x 844 CSS pixels (Bootstrap's narrow layout): the links of the header and the main menu are behind
  menu buttons (collapsed navigation), the search has a row of its own, mini cart, adding to the cart and the
  checkout work as on a desktop.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a category "Shirts"
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |
    And I use the storefront on a phone

  Scenario: The links of the header are behind the menu button
    When I open the storefront route "coreshop_index"
    Then the header should offer the "login" link
    And the header should offer the "register" link
    When I follow the "login" link of the header
    Then I should be on the storefront route "coreshop_login"
    When I log in to the storefront as "john@example.com" with the password "secret"
    Then I should be logged in to the storefront
    When I follow the "account" link of the header
    Then I should be on the storefront route "coreshop_customer_profile"

  Scenario: The main menu is behind its menu button
    When I open the storefront route "coreshop_index"
    And I open the category "Shirts" from the main menu
    Then the listing should show the products "T-Shirt"

  Scenario: Searching on a phone
    When I open the storefront route "coreshop_index"
    And I search the storefront for "Shirt"
    Then I should be on the storefront route "coreshop_search"
    And the listing should show the products "T-Shirt"

  Scenario: Adding to the cart, the mini cart and the cart
    When I open the product "T-Shirt" in the storefront
    And I add the product to the cart from the product page
    Then the mini cart should show 1 item
    And the mini cart should list:
      | name    | quantity | total  |
      | T-Shirt | x1       | €10.00 |
    When I go to the cart from the mini cart
    Then I should be on the storefront route "coreshop_cart_summary"
    And the cart should show the items:
      | name    | quantity | total  |
      | T-Shirt | 1        | €10.00 |
    And the latest stored cart should have the items:
      | product | quantity | total |
      | T-Shirt | 1        | 1000  |

  Scenario: Checking out on a phone
    Given I am logged in as "john@example.com"
    And I add this product to the cart
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then I should see the thank-you page of the order "1"
    And the page should show the order totals "subtotal €10.00; shipping €10.00; total €20.00"
    And the stored order of "john@example.com" should have these values:
      | total | 2000 |
