@ui @filter
Feature: Filtering together with sorting, paging and the address
  The chosen filter values are part of the address: opening it again shows the same selection, sorting and paging
  keep the filter, filtering keeps the sort order and the view, and clearing the selection shows every product.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has the configuration:
      | system.category.grid.per_page         | [2, 4] |
      | system.category.grid.per_page.default | 2      |
    And the site has a category "Shoes"
    And the site has a product "Shoe A" priced at 1000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-A"
    And the product "Shoe A" is in category "Shoes"
    And the site has a product "Shoe B" priced at 1000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-B"
    And the product "Shoe B" is in category "Shoes"
    And the site has a product "Shoe C" priced at 1000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-C"
    And the product "Shoe C" is in category "Shoes"
    And the site has a product "Shoe D" priced at 1000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-D"
    And the product "Shoe D" is in category "Shoes"
    And the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
    And the index has following fields:
      | key | name | type   | getter | interpreter | columnType |
      | sku | sku  | object |        |             | STRING     |
    And the site has a filter "shoes" for index "catalog"
    And the filter has these conditions:
      | kind | type        | label | configuration    |
      | user | multiselect | SKUs  | {"field": "sku"} |
    And the filter gets added to category "Shoes"
    And I generate index "catalog" for products

  Scenario: The address keeps the chosen values
    When I open the category "Shoes" in the storefront with "sku[]=SKU-A&sku[]=SKU-C"
    Then the filter "sku" should have "SKU-A, SKU-C" chosen
    And the listing should show the products "Shoe A, Shoe C"
    And the index should return the products "Shoe A, Shoe C" for the filter of category "Shoes" with "sku[]=SKU-A&sku[]=SKU-C"

  Scenario: Filtering keeps the sort order and the view
    When I open the category "Shoes" in the storefront with "type=grid&sort=name_desc"
    And I filter the products by "SKU-A, SKU-B, SKU-D" in the filter "sku"
    Then the storefront address should have the query "type=grid&sort=name_desc&sku[]=SKU-A&sku[]=SKU-B&sku[]=SKU-D"
    And the listing should be shown as a grid
    And the listing should be sorted by "Name Descending"
    And the listing should show the products "Shoe D, Shoe B"

  Scenario: Sorting and paging keep the filter
    When I open the category "Shoes" in the storefront with "type=grid"
    And I filter the products by "SKU-A, SKU-B, SKU-D" in the filter "sku"
    Then the listing should show the products "Shoe A, Shoe B"
    And the pagination should offer the pages "1, 2"
    When I sort the listing by "Name Descending"
    Then the filter "sku" should have "SKU-A, SKU-B, SKU-D" chosen
    And the listing should show the products "Shoe D, Shoe B"
    When I go to the next page of the pagination
    Then the listing should show the products "Shoe A"
    And the filter "sku" should have "SKU-A, SKU-B, SKU-D" chosen
    And the pagination should show page "2" as the current one

  # The page size and sort selects reload the listing without "page" (another page size or order starts on
  # page 1; shop.js initCategorySelect).
  Scenario: Changing the page size starts on the first page
    When I open the category "Shoes" in the storefront with "type=grid&page=2"
    And I show "4" products per page
    Then the listing should show the products "Shoe A, Shoe B, Shoe C, Shoe D"
    And there should be no pagination

  Scenario: Filtering again starts on the first page
    When I open the category "Shoes" in the storefront with "type=grid&page=2"
    Then the listing should show the products "Shoe C, Shoe D"
    When I filter the products by "SKU-A, SKU-D" in the filter "sku"
    Then the listing should show the products "Shoe A, Shoe D"
    And the storefront address should have the query "type=grid&sku[]=SKU-A&sku[]=SKU-D"

  Scenario: Clearing the chosen values shows every product again
    When I open the category "Shoes" in the storefront with "sku[]=SKU-A"
    Then the listing should show the products "Shoe A"
    When I clear "SKU-A" in the filter "sku"
    And I apply the filter
    Then the filter "sku" should have nothing chosen
    And the listing should show the products "Shoe A, Shoe B, Shoe C, Shoe D"
    And the storefront address should have the query ""

  Scenario: The category menu leads to the category without a filter
    When I open the category "Shoes" in the storefront with "sku[]=SKU-A"
    And I open the category "Shoes" from the category menu
    Then the filter "sku" should have nothing chosen
    And the listing should show the products "Shoe A, Shoe B, Shoe C, Shoe D"

  # Order keys may contain underscores ("o_id_desc": sorted by "o_id", descending); the sort select offers the order
  # key of the filter and shows the sorting applied.
  # Requires 2027.1 (BC break, see branch 2027.x): order keys with underscores, default order key name and the filter sort migration
  @wip
  Scenario: The order key of the filter sorts the products
    Given the filter is sorted by "o_id" "desc"
    When I open the category "Shoes" in the storefront
    Then the listing should be sorted by "Newest First"
    And the listing should offer the sort orders "Name Ascending, Name Descending, Oldest First, Newest First"
    And the listing should show the products "Shoe D, Shoe C, Shoe B, Shoe A"
    When I sort the listing by "Name Ascending"
    Then the listing should be sorted by "Name Ascending"
    And the listing should show the products "Shoe A, Shoe B, Shoe C, Shoe D"
