@ui @catalog
Feature: The product tiles of the listings
  A product tile shows the name, the price the customer pays (gross, after price rules) with the price before the
  discount struck through, a link to the product page, and an add-to-cart button while the product is available.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a category "Shirts"
    And the site has a product "Plain Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the product has the tax rule group "AT"
    And the product "Plain Shirt" is in category "Shirts"
    And the site has a product "Sale Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the product has the tax rule group "AT"
    And the product "Sale Shirt" is in category "Shirts"
    And adding a product specific price rule to this product named "Sale"
    And the specific price rule is active
    And the specific price rule has a action discount with 10 in currency "EUR" off
    And the site has a product "Sold Out Shirt" priced at 5000
    And the product is active and published and available for store "Austria"
    And the product "Sold Out Shirt" is in category "Shirts"
    And the product is stock tracked
    And the product has 0 on hand

  Scenario Outline: A tile shows the price the customer pays in every view
    When I open the category "Shirts" in the storefront with "type=<view>"
    Then the product tile "Plain Shirt" should show the price "€120.00"
    And the product tile "Sale Shirt" should show the price "€108.00" instead of "€120.00"
    And the product tile "Sold Out Shirt" should show the price "€50.00"

    Examples:
      | view |
      | list |
      | grid |

  Scenario: A catalog price rule of the category discounts the tiles
    Given adding a product price rule named "Shirt week"
    And the price rule is active
    And the price rule has a condition categories with category "Shirts"
    And the price rule has a action discount-percent with 50% discount
    When I open the category "Shirts" in the storefront
    Then the product tile "Plain Shirt" should show the price "€60.00" instead of "€120.00"

  Scenario Outline: Only available products can be added to the cart from their tile
    When I open the category "Shirts" in the storefront with "type=<view>"
    Then the product tile "Plain Shirt" should offer adding it to the cart
    And the product tile "Sold Out Shirt" should not offer adding it to the cart

    Examples:
      | view |
      | list |
      | grid |

  Scenario: Adding a product to the cart from its tile
    When I open the category "Shirts" in the storefront with "type=grid"
    And I add the product tile "Sale Shirt" to the cart
    Then the mini cart should show 1 item
    And the latest stored cart should have the items:
      | product    | quantity | total |
      | Sale Shirt | 1        | 10800 |

  Scenario: A tile leads to the product page
    When I open the category "Shirts" in the storefront
    And I open the product tile "Sale Shirt"
    Then I should be on the storefront route "/^data_object_\d+_/"
    And the storefront page should show "product-name=Sale Shirt"
