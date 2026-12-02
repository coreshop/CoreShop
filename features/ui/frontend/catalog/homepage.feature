@ui @catalog
Feature: The homepage of the storefront
  The homepage shows the eight newest active products of the current store as tiles, newest first, and the main
  menu with the first-level categories of the store.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store

  Scenario: The latest products are the eight newest products of the store, newest first
    Given the site has a product "Product 1" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 1" was created 9 days ago
    And the site has a product "Product 2" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 2" was created 8 days ago
    And the site has a product "Product 3" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 3" was created 7 days ago
    And the site has a product "Product 4" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 4" was created 6 days ago
    And the site has a product "Product 5" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 5" was created 5 days ago
    And the site has a product "Product 6" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 6" was created 4 days ago
    And the site has a product "Product 7" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 7" was created 3 days ago
    And the site has a product "Product 8" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 8" was created 2 days ago
    And the site has a product "Product 9" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Product 9" was created 1 day ago
    When I visit the homepage
    Then the listing should show the products "Product 9, Product 8, Product 7, Product 6, Product 5, Product 4, Product 3, Product 2"

  Scenario: Inactive, unpublished products and products of another store are not among the latest products
    Given the site has a store "Germany" with country "Austria" and currency "EUR"
    And the site has a product "Visible" priced at 1000
    And the product is active and published and available for store "Austria"
    And the site has a product "Inactive" priced at 1000
    And the product is published
    And the product "Inactive" is available in store "Austria"
    And the site has a product "Unpublished" priced at 1000
    And the product is active
    And the product "Unpublished" is available in store "Austria"
    And the site has a product "German" priced at 1000 for store "Germany"
    And the product is active and published and available for store "Germany"
    When I visit the homepage
    Then the listing should show the products "Visible"

  Scenario: A latest product tile shows the price and leads to the product
    Given the site has a product "Shoe" priced at 2500
    And the product is active and published and available for store "Austria"
    And the site has a product "Boot" priced at 4000
    And the product is active and published and available for store "Austria"
    And the product is stock tracked
    And the product has 0 on hand
    When I visit the homepage
    Then the product tile "Shoe" should show the price "€25.00"
    And the product tile "Shoe" should offer adding it to the cart
    And the product tile "Boot" should not offer adding it to the cart
    When I open the product tile "Shoe"
    Then the storefront page should show "product-name=Shoe"

  Scenario: Adding a latest product to the cart
    Given the site has a product "Shoe" priced at 2500
    And the product is active and published and available for store "Austria"
    When I visit the homepage
    And I add the product tile "Shoe" to the cart
    Then the mini cart should show 1 item
    And the latest stored cart should have the items:
      | product | quantity | total |
      | Shoe    | 1        | 2500  |

  Scenario: The main menu offers the first-level categories of the store
    Given the site has a category "Shoes"
    And the site has a category "Coats"
    And the site has a category "Sneakers"
    And the category "Sneakers" is child of category "Shoes"
    And the site has a store "Germany" with country "Austria" and currency "EUR"
    And the site has a category "Lederhosen"
    And the category "Lederhosen" is only available for store "Germany"
    When I visit the homepage
    Then the main menu should offer the categories "Coats, Shoes"
    And the main menu entry "Shoes" should offer the categories "Shoes, Sneakers"
    And the category menu should offer "Coats, Shoes"
    And the category menu should highlight nothing
    When I open the category "Sneakers" from the main menu
    Then the storefront page should show "category-name=Sneakers"
