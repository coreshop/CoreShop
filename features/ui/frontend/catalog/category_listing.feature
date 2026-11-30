@ui @catalog
Feature: Sorting, paging and presenting the products of a category
  The listing of a category is shown as a list or a grid, sorted by name in both directions, with the page sizes
  the configuration allows for the view. The controls keep each other's choice in the address.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a category "Shirts"
    And the site has a product "Shirt A" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "Shirt A" is in category "Shirts"
    And the site has a product "Shirt B" priced at 2000
    And the product is active and published and available for store "Austria"
    And the product "Shirt B" is in category "Shirts"
    And the site has a product "Shirt C" priced at 3000
    And the product is active and published and available for store "Austria"
    And the product "Shirt C" is in category "Shirts"
    And the site has a product "Shirt D" priced at 4000
    And the product is active and published and available for store "Austria"
    And the product "Shirt D" is in category "Shirts"
    And the site has a product "Shirt E" priced at 5000
    And the product is active and published and available for store "Austria"
    And the product "Shirt E" is in category "Shirts"
    And the site has a product "Shirt F" priced at 6000
    And the product is active and published and available for store "Austria"
    And the product "Shirt F" is in category "Shirts"

  Scenario: The listing is a list sorted by name by default
    When I open the category "Shirts" in the storefront
    Then the listing should be shown as a list
    And the listing should offer the sort orders "Name Ascending, Name Descending"
    And the listing should be sorted by "Name Ascending"
    And the listing should offer "12, 24, 36" products per page
    And the listing should show "12" products per page
    And the listing should show the products "Shirt A, Shirt B, Shirt C, Shirt D, Shirt E, Shirt F"

  Scenario: Sorting by name descending is kept when switching the view
    When I open the category "Shirts" in the storefront
    And I sort the listing by "Name Descending"
    Then the listing should be sorted by "Name Descending"
    And the listing should show the products "Shirt F, Shirt E, Shirt D, Shirt C, Shirt B, Shirt A"
    And the storefront address should have the query "sort=name_desc"
    When I show the listing as a grid
    Then the listing should be shown as a grid
    And the listing should be sorted by "Name Descending"
    And the listing should show the products "Shirt F, Shirt E, Shirt D, Shirt C, Shirt B, Shirt A"
    And the storefront address should have the query "sort=name_desc&type=grid"
    And the listing should offer "5, 10, 15, 20, 25" products per page
    And the listing should show "10" products per page
    When I sort the listing by "Name Ascending"
    Then the listing should be shown as a grid
    And the listing should show the products "Shirt A, Shirt B, Shirt C, Shirt D, Shirt E, Shirt F"

  Scenario Outline: An unknown sort order or view falls back to the default
    When I open the category "Shirts" in the storefront with "<query>"
    Then the storefront should answer with status 200
    And the listing should be shown as a <view>
    And the listing should be sorted by "Name Ascending"
    And the listing should show the products "Shirt A, Shirt B, Shirt C, Shirt D, Shirt E, Shirt F"

    Examples:
      | query               | view |
      | sort=price_desc     | list |
      | sort=name_sideways  | list |
      | sort=name           | list |
      | type=table          | list |
      | type=grid&sort=nope | grid |

  Scenario: Choosing the page size pages the listing and keeps the sort order
    When I open the category "Shirts" in the storefront with "type=grid&sort=name_desc"
    And I show "5" products per page
    Then the listing should show "5" products per page
    And the listing should show the products "Shirt F, Shirt E, Shirt D, Shirt C, Shirt B"
    And the pagination should offer the pages "1, 2"
    And the storefront address should have the query "type=grid&sort=name_desc&perPage=5"
    When I go to the next page of the pagination
    Then the listing should show the products "Shirt A"
    And the pagination should show page "2" as the current one
    And the storefront address should have the query "type=grid&sort=name_desc&perPage=5&page=2"
    When I go to the previous page of the pagination
    Then the listing should show the products "Shirt F, Shirt E, Shirt D, Shirt C, Shirt B"
    And the storefront address should have the query "type=grid&sort=name_desc&perPage=5"

  Scenario: Another sort order starts on the first page
    When I open the category "Shirts" in the storefront with "type=grid&sort=name_desc&perPage=5&page=2"
    Then the listing should show the products "Shirt A"
    When I sort the listing by "Name Ascending"
    Then the listing should show the products "Shirt A, Shirt B, Shirt C, Shirt D, Shirt E"
    And the pagination should show page "1" as the current one
    And the storefront address should have the query "type=grid&sort=name_asc&perPage=5"

  Scenario Outline: Only the page sizes of the view are accepted
    When I open the category "Shirts" in the storefront with "<query>"
    Then the storefront should answer with status 200
    And the listing should show "<shown>" products per page
    And the storefront page should show "product-tile" <tiles> times

    Examples:
      | query                  | shown | tiles |
      | type=grid&perPage=5    | 5     | 5     |
      | type=grid&perPage=2    | 10    | 6     |
      | type=grid&perPage=0    | 10    | 6     |
      | type=grid&perPage=-5   | 10    | 6     |
      | type=grid&perPage=9999 | 10    | 6     |
      | perPage=5              | 12    | 6     |

  Scenario Outline: Pages beyond the listing
    When I open the category "Shirts" in the storefront with "type=grid&perPage=5&<page>"
    Then the storefront should answer with status 200
    And the listing should show the products "<products>"

    Examples:
      | page     | products                                    |
      | page=0   | Shirt A, Shirt B, Shirt C, Shirt D, Shirt E |
      | page=-1  | Shirt A, Shirt B, Shirt C, Shirt D, Shirt E |
      | page=abc | Shirt A, Shirt B, Shirt C, Shirt D, Shirt E |
      | page=2   | Shirt F                                     |

  Scenario: A page after the last one shows no products
    When I open the category "Shirts" in the storefront with "type=grid&perPage=5&page=3"
    Then the storefront should answer with status 200
    And the listing should show no products
