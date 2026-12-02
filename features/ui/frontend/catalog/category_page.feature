@ui @catalog
Feature: Browsing the products of a category
  A category page lists the active, published products of the current store that are in the category (classic
  listing, the category has no filter), with breadcrumbs, the category menu and the main menu to move around.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a category "Shoes"
    And the site has a category "Sneakers"
    And the category "Sneakers" is child of category "Shoes"
    And the site has a category "Boots"
    And the category "Boots" is child of category "Shoes"
    And the site has a category "Coats"
    And the site has a product "Running Shoe" priced at 9000
    And the product is active and published and available for store "Austria"
    And the product "Running Shoe" is in category "Shoes"
    And the site has a product "Air Max" priced at 12000
    And the product is active and published and available for store "Austria"
    And the product "Air Max" is in category "Sneakers"
    And the site has a product "Chelsea Boot" priced at 15000
    And the product is active and published and available for store "Austria"
    And the product "Chelsea Boot" is in category "Boots"
    And the site has a product "Trench Coat" priced at 40000
    And the product is active and published and available for store "Austria"
    And the product "Trench Coat" is in category "Coats"

  Scenario: A category lists only its own active and published products of the store
    Given the site has a product "Inactive Shoe" priced at 5000
    And the product is published
    And the product "Inactive Shoe" is available in store "Austria"
    And the product "Inactive Shoe" is in category "Shoes"
    And the site has a product "Draft Shoe" priced at 5000
    And the product is active
    And the product "Draft Shoe" is available in store "Austria"
    And the product "Draft Shoe" is in category "Shoes"
    When I open the category "Shoes" in the storefront
    Then the storefront should answer with status 200
    And the storefront page should show "category-name=Shoes"
    And the listing should show the products "Running Shoe"
    And there should be no pagination

  Scenario: A category includes the products of its subcategories when configured
    Given the site has the configuration:
      | system.category.list.include_subcategories | true |
    When I open the category "Shoes" in the storefront
    Then the listing should show the products "Air Max, Chelsea Boot, Running Shoe"

  Scenario: A category without products shows an empty listing
    Given the site has a category "Hats"
    When I open the category "Hats" in the storefront
    Then the storefront should answer with status 200
    And the storefront page should show "category-name=Hats"
    And the listing should show no products
    And there should be no pagination

  Scenario: The breadcrumbs lead back to the parent categories
    When I open the category "Sneakers" in the storefront
    Then the breadcrumbs should show "Home, Shoes, Sneakers"
    When I follow the breadcrumb "Shoes"
    Then the storefront page should show "category-name=Shoes"
    And the breadcrumbs should show "Home, Shoes"
    When I follow the breadcrumb "Home"
    Then I should be on the storefront route "coreshop_index"

  Scenario: The category menu lists the first-level categories and the children of the active one
    When I open the category "Coats" in the storefront
    Then the category menu should offer "Coats, Shoes"
    And the category menu should highlight "Coats"
    When I open the category "Shoes" from the category menu
    Then the storefront page should show "category-name=Shoes"
    And the category menu should offer "Coats, Shoes, Boots, Sneakers"
    And the category menu should highlight "Shoes"
    When I open the category "Boots" from the category menu
    Then the storefront page should show "category-name=Boots"
    And the listing should show the products "Chelsea Boot"

  Scenario: The main menu opens first-level categories and the children of a category
    When I open the category "Coats" in the storefront
    Then the main menu should offer the categories "Coats, Shoes"
    And the main menu entry "Coats" should offer the categories ""
    And the main menu entry "Shoes" should offer the categories "Shoes, Boots, Sneakers"
    When I open the category "Sneakers" from the main menu
    Then the storefront page should show "category-name=Sneakers"
    And the listing should show the products "Air Max"
    When I open the category "Shoes" from the main menu
    Then the storefront page should show "category-name=Shoes"
    When I open the category "Coats" from the main menu
    Then the storefront page should show "category-name=Coats"

  Scenario: An unpublished category answers 404
    Given the site has a category "Hidden"
    And the category "Hidden" is not published
    When I open the category "Hidden" in the storefront
    Then the storefront should answer with status 404

  Scenario: A category of another store answers 404
    Given the site has a store "Germany" with country "Austria" and currency "EUR"
    And the site has a category "German Shoes"
    And the category "German Shoes" is only available for store "Germany"
    When I open the category "German Shoes" in the storefront
    Then the storefront should answer with status 404
    When I open the storefront route "coreshop_category_list" with "name=german-shoes&category={category:German Shoes}"
    Then the storefront should answer with status 404

  Scenario Outline: An unknown category answers 404
    When I open the storefront path "<path>"
    Then the storefront should answer with status 404

    Examples:
      | path                   |
      | /en/no-such-category   |
      | /en/shop/shoes~c999999 |

  Scenario: The legacy category route renders the category and keeps its links on the route
    Given the site has the configuration:
      | system.category.grid.per_page              | [2, 4] |
      | system.category.grid.per_page.default      | 2      |
      | system.category.list.include_subcategories | true   |
    When I open the storefront route "coreshop_category_list" with "name=shoes&category={category:Shoes}"
    Then the storefront should answer with status 200
    And I should be on the storefront route "coreshop_category_list"
    And the storefront page should show "category-name=Shoes"
    When I show the listing as a grid
    Then I should be on the storefront route "coreshop_category_list"
    And the listing should be shown as a grid
    And the listing should show the products "Air Max, Chelsea Boot"
    When I go to the next page of the pagination
    Then I should be on the storefront route "coreshop_category_list"
    And the listing should show the products "Running Shoe"
    And the storefront address should have the query "type=grid&page=2"
