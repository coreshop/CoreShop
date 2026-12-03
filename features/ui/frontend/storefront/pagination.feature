@ui @storefront
Feature: The pagination of listings
  Listings with more products than fit on a page show a pagination; page 1 links without the page parameter.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a category "Shirts"
    And the site has a product "Shirt 1" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Shirt 1" is in category "Shirts"
    And the site has a product "Shirt 2" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Shirt 2" is in category "Shirts"
    And the site has a product "Shirt 3" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Shirt 3" is in category "Shirts"
    And the site has a product "Shirt 4" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Shirt 4" is in category "Shirts"
    And the site has a product "Shirt 5" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Shirt 5" is in category "Shirts"
    And the site has a product "Shirt 6" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Shirt 6" is in category "Shirts"

  Scenario: Paging through a category
    When I open the storefront route "link of category" with "type=grid&perPage=5"
    Then the pagination should offer the pages "1, 2"
    And the pagination should show page "1" as the current one
    And the pagination should not offer a previous page
    And the pagination should offer a next page
    And the storefront page should show "product-tile" 5 times
    When I go to the next page of the pagination
    Then the pagination should show page "2" as the current one
    And the pagination should offer a previous page
    And the pagination should not offer a next page
    And the storefront page should show "product-tile" 1 time
    When I go to page "1" of the pagination
    Then the pagination should show page "1" as the current one
    And the storefront page should show "product-tile" 5 times

  Scenario: A listing that fits on one page has no pagination
    When I open the storefront route "link of category" with "type=grid&perPage=10"
    Then there should be no pagination
    And the storefront page should show "product-tile" 6 times
