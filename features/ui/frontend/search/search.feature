@ui @catalog
Feature: Searching the storefront
  The search of the header finds the active products of the current store whose name, short description,
  description or SKU contains the text, ten per page.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a product "Red Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the products sku is "SH-RED"
    And the site has a product "Blue Jeans" priced at 2000
    And the product is active and published and available for store "Austria"
    And the products sku is "JE-BLUE"
    And the products short description is "Goes with any shirt"
    And the site has a product "Green Hat" priced at 3000
    And the product is active and published and available for store "Austria"
    And the products sku is "HA-GREEN"

  Scenario: Searching from the header
    When I open the storefront route "coreshop_index"
    And I search the storefront for "Hat"
    Then I should be on the storefront route "coreshop_search"
    And the storefront page should show "page-content=search"
    And the storefront address should have the query "coreshop[text]=Hat"
    And the listing should show the products "Green Hat"

  Scenario Outline: The search looks at the name, the short description and the SKU
    When I open the storefront route "coreshop_search" with "coreshop[text]=<text>"
    Then the storefront should answer with status 200
    And the listing should show the products "<products>" in any order

    Examples:
      | text  | products                         |
      | shirt | Red Shirt, Blue Jeans            |
      | Jeans | Blue Jeans                       |
      | HA-GR | Green Hat                        |
      | e     | Red Shirt, Blue Jeans, Green Hat |

  Scenario: A search without results shows an empty listing
    When I open the storefront route "coreshop_search" with "coreshop[text]=Lederhose"
    Then the storefront should answer with status 200
    And the storefront page should show "page-content=search"
    And the listing should show no products
    And there should be no pagination

  Scenario: Inactive, unpublished products and products of another store are not found
    Given the site has a product "Inactive Shirt" priced at 1000
    And the product is published
    And the product "Inactive Shirt" is available in store "Austria"
    And the site has a product "Unpublished Shirt" priced at 1000
    And the product is active
    And the product "Unpublished Shirt" is available in store "Austria"
    And the site has a product "Foreign Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Foreign Shirt" is only available for a store whose id starts with the id of store "Austria"
    When I open the storefront route "coreshop_search" with "coreshop[text]=Shirt"
    Then the listing should show the products "Red Shirt, Blue Jeans" in any order

  Scenario: The results are paged by ten
    Given the site has a product "Sock 01" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 02" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 03" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 04" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 05" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 06" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 07" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 08" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 09" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 10" priced at 100
    And the product is active and published and available for store "Austria"
    And the site has a product "Sock 11" priced at 100
    And the product is active and published and available for store "Austria"
    When I open the storefront route "coreshop_search" with "coreshop[text]=Sock"
    Then the storefront page should show "product-tile" 10 times
    And the pagination should offer the pages "1, 2"
    When I go to the next page of the pagination
    Then I should be on the storefront route "coreshop_search"
    And the storefront page should show "product-tile" 1 time
    And the storefront address should have the query "coreshop[text]=Sock&page=2"

  Scenario: The search page without a search goes to the homepage
    When I open the storefront route "coreshop_search"
    Then I should be on the storefront route "coreshop_index"
