@ui @filter
Feature: Filtering the products of a category with the OpenSearch worker
  The same filters as in filter_conditions.feature on an index of the OpenSearch worker: the same filter
  configuration lists the same products, offers the same values with the same counts and sorts the same way as with
  the MySQL worker. The examples of both features are identical (checked by the last scenario); numbers are compared
  by value (MySQL shows a decimal column as "10.00", OpenSearch a double as 10). The index name is unique to this
  feature: the OpenSearch indices of the CoreShop worker are not separated per test lane.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a manufacturer "Nike"
    And the site has a manufacturer "Adidas"
    And the site has a category "Shoes"
    And the site has a category "Sneakers"
    And the category "Sneakers" is child of category "Shoes"
    And the site has a category "Boots"
    And the category "Boots" is child of category "Shoes"
    And the site has a category "Coats"
    And the site has a product "Sneaker Red" priced at 10000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-1"
    And the products ean is "red"
    And the product weighs 10kg
    And the products has manufacturer "Nike"
    And the product is stock tracked
    And the product has 10 on hand
    And the product "Sneaker Red" is in category "Sneakers"
    And the site has a product "Sneaker Blue" priced at 10000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-2"
    And the products ean is "blue,red"
    And the product weighs 20kg
    And the products has manufacturer "Adidas"
    And the product "Sneaker Blue" is in category "Sneakers"
    And the site has a product "Boot Black" priced at 10000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-3"
    And the products ean is "black"
    And the product weighs 30kg
    And the products has manufacturer "Nike"
    And the product is stock tracked
    And the product has 10 on hand
    And the product "Boot Black" is in category "Boots"
    And the site has a product "Boot Brown" priced at 10000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-4"
    And the products ean is "brown,black"
    And the product weighs 40kg
    And the product "Boot Brown" is in category "Boots"
    And the product "Boot Brown" is also in category "Sneakers"
    And the site has a product "Trench Coat" priced at 10000
    And the product is active and published and available for store "Austria"
    And the products sku is "SKU-5"
    And the product "Trench Coat" is in category "Coats"
    And the site has a product "Old Boot" priced at 10000
    And the product is published
    And the product "Old Boot" is available in store "Austria"
    And the products sku is "SKU-6"
    And the product "Old Boot" is in category "Boots"
    And the site has a index "behat_filter_os" for class "CoreShopProduct" with type "opensearch"
    And the index has following fields:
      | key          | name         | type            | getter         | interpreter   | columnType | interpreterConfig                   |
      | sku          | sku          | object          |                |               | keyword    |                                     |
      | ean          | colors       | object          |                | expression    | keyword    | {"expression": "',' ~ value ~ ','"} |
      | weight       | weight       | object          |                |               | double     |                                     |
      | manufacturer | producer     | object          |                | object        | integer    |                                     |
      | isTracked    | tracked      | object          |                |               | boolean    |                                     |
      | name         | internalName | localizedfields | localizedfield | localeMapping | text       |                                     |
    And the site has a filter "shoes" for index "behat_filter_os"
    And the filter gets added to category "Shoes"

  Scenario: A category with a filter without conditions lists the products of its index
    Given I generate index "behat_filter_os" for products
    When I open the category "Shoes" in the storefront
    Then the storefront should show no filter
    And the listing should show the products "Boot Black, Boot Brown, Sneaker Blue, Sneaker Red"
    And the index should return the products "Boot Black, Boot Brown, Sneaker Blue, Sneaker Red" for the filter of category "Shoes"

  Scenario: The products are sorted by name
    Given I generate index "behat_filter_os" for products
    When I open the category "Shoes" in the storefront with "sort=name_desc"
    Then the listing should be sorted by "Name Descending"
    And the listing should show the products "Sneaker Red, Sneaker Blue, Boot Brown, Boot Black"

  # Requires 2027.1 (BC break, see branch 2027.x): order keys with underscores, default order key name and the filter sort migration
  @wip
  Scenario: The order key of the filter sorts the products
    Given the filter is sorted by "o_id" "desc"
    And I generate index "behat_filter_os" for products
    When I open the category "Shoes" in the storefront
    Then the listing should be sorted by "Newest First"
    And the listing should show the products "Boot Brown, Boot Black, Sneaker Blue, Sneaker Red"

  Scenario: The pagination counts every product of the filter, not only those of the page
    Given the site has the configuration:
      | system.category.grid.per_page         | [2, 4] |
      | system.category.grid.per_page.default | 2      |
    And I generate index "behat_filter_os" for products
    When I open the category "Shoes" in the storefront with "type=grid"
    Then the listing should show the products "Boot Black, Boot Brown"
    And the pagination should offer the pages "1, 2"
    When I go to the next page of the pagination
    Then the listing should show the products "Sneaker Blue, Sneaker Red"

  Scenario Outline: A user condition offers the values of the index and narrows the products
    Given the filter has these conditions:
      | kind   | type   | label   | configuration   |
      | <kind> | <type> | <label> | <configuration> |
    And I generate index "behat_filter_os" for products
    When I open the category "Shoes" in the storefront
    Then the filter should show the condition "<condition>" as "<shown as>"
    And the filter "<condition>" should offer "<offered>"
    And the filter "<condition>" should have "<initially>" chosen
    When I filter the products by "<choice>" in the filter "<condition>"
    Then the listing should show the products "<products>" in any order
    And the storefront address should have the query "<query>"
    And the filter "<condition>" should have "<chosen>" chosen
    And the index should return the products "<products>" for the filter of category "Shoes" with "<query>"
    And the index should offer "<index offers>" for the condition "<condition>" of the filter of category "Shoes" with "<query>"

    Examples:
      | kind | type                         | label         | configuration                                                                           | condition         | offered                    | shown as               | initially     | choice          | chosen           | query                                                            | products                                          | index offers                               |
      | user | select                       | SKU           | {"field": "sku"}                                                                        | sku               | SKU-1, SKU-2, SKU-3, SKU-4 | select                 |               | SKU-3           | SKU-3            | sku=SKU-3                                                        | Boot Black                                        | SKU-1 (1), SKU-2 (1), SKU-3 (1), SKU-4 (1) |
      | user | multiselect                  | SKUs          | {"field": "sku"}                                                                        | sku               | SKU-1, SKU-2, SKU-3, SKU-4 | multiselect            |               | SKU-1, SKU-3    | SKU-1, SKU-3     | sku[]=SKU-1&sku[]=SKU-3                                          | Sneaker Red, Boot Black                           | SKU-1 (1), SKU-2 (1), SKU-3 (1), SKU-4 (1) |
      | user | select_from_multiselect      | Color         | {"field": "colors"}                                                                     | colors            | black, blue, brown, red    | select                 |               | black           | black            | colors=black                                                     | Boot Black, Boot Brown                            | black (2), blue (1), brown (1), red (2)    |
      | user | multiselect_from_multiselect | Colors        | {"field": "colors"}                                                                     | colors            | black, blue, brown, red    | multiselect            |               | blue, brown     | blue, brown      | colors[]=blue&colors[]=brown                                     | Sneaker Blue, Boot Brown                          | black (2), blue (1), brown (1), red (2)    |
      | user | boolean                      | In stock      | {"field": "tracked"}                                                                    | tracked           | filter.tracked_1           | boolean                |               | 1               | filter.tracked_1 | tracked=1                                                        | Sneaker Red, Boot Black                           | (2), 1 (2)                                 |
      | user | category_select              | Category      | {"includeSubCategories": false}                                                         | categoryIds       | Boots, Sneakers            | category_select        |               | Boots           | Boots            | categoryIds={category:Boots}                                     | Boot Black, Boot Brown                            | Boots (2), Sneakers (3)                    |
      | user | category_select              | Category      | {"includeSubCategories": true}                                                          | parentCategoryIds | Boots, Shoes, Sneakers     | category_select        |               | Sneakers        | Sneakers         | parentCategoryIds={category:Sneakers}                            | Sneaker Red, Sneaker Blue, Boot Brown             | Boots (2), Shoes (4), Sneakers (3)         |
      | user | category_multiselect         | Categories    | {"includeSubCategories": false, "concatenator": "OR"}                                   | categoryIds       | Boots, Sneakers            | category_multiselect   |               | Boots, Sneakers | Boots, Sneakers  | categoryIds[]={category:Boots}&categoryIds[]={category:Sneakers} | Sneaker Red, Sneaker Blue, Boot Black, Boot Brown | Boots (2), Sneakers (3)                    |
      | user | category_multiselect         | Categories    | {"includeSubCategories": false, "concatenator": "AND"}                                  | categoryIds       | Boots, Sneakers            | category_multiselect   |               | Boots, Sneakers | Boots, Sneakers  | categoryIds[]={category:Boots}&categoryIds[]={category:Sneakers} | Boot Brown                                        | Boots (1), Sneakers (1)                    |
      | user | relational_select            | Manufacturer  | {"field": "producer"}                                                                   | producer          | Adidas (1), Nike (2)       | relational_select      |               | Nike            | Nike (2)         | producer={manufacturer:Nike}                                     | Sneaker Red, Boot Black                           | Adidas (1), Nike (2)                       |
      | user | relational_multiselect       | Manufacturers | {"field": "producer"}                                                                   | producer          | Adidas, Nike               | relational_multiselect |               | Adidas, Nike    | Adidas, Nike     | producer[]={manufacturer:Adidas}&producer[]={manufacturer:Nike}  | Sneaker Red, Sneaker Blue, Boot Black             | Adidas (1), Nike (2)                       |
      | user | range                        | Weight        | {"field": "weight", "stepCount": 10}                                                    | weight            | 10.00 - 40.00              | range                  | 10.00 - 40.00 | 15 - 35         | 15 - 35          | weight-min=15&weight-max=35                                      | Sneaker Blue, Boot Black                          | 10.00 (1), 20.00 (1), 30.00 (1), 40.00 (1) |
      | user | search                       | Search        | {"name": "q", "fields": ["internalName"], "concatenator": "OR", "pattern": "both"}      | q                 |                            | search                 |               | boot            | boot             | q=boot                                                           | Boot Black, Boot Brown                            |                                            |
      | user | nested                       | Group         | {"conditions": [{"type": "select", "label": "SKU", "configuration": {"field": "sku"}}]} | sku               | SKU-1, SKU-2, SKU-3, SKU-4 | select                 |               | SKU-2           | SKU-2            | sku=SKU-2                                                        | Sneaker Blue                                      | SKU-1 (1), SKU-2 (1), SKU-3 (1), SKU-4 (1) |

  Scenario Outline: A pre-condition narrows the products without being shown
    Given the filter has these conditions:
      | kind   | type   | label   | configuration   |
      | <kind> | <type> | <label> | <configuration> |
    And I generate index "behat_filter_os" for products
    When I open the category "Shoes" in the storefront
    Then the storefront should show no filter
    And the listing should show the products "<products>" in any order
    And the index should return the products "<products>" for the filter of category "Shoes"

    Examples:
      | kind | type                         | label         | configuration                                                                                                 | products                              |
      | pre  | select                       | SKU           | {"field": "sku", "preSelect": "SKU-1"}                                                                        | Sneaker Red                           |
      | pre  | multiselect                  | SKUs          | {"field": "sku", "preSelects": ["SKU-1", "SKU-4"]}                                                            | Sneaker Red, Boot Brown               |
      | pre  | select_from_multiselect      | Color         | {"field": "colors", "preSelect": "red"}                                                                       | Sneaker Red, Sneaker Blue             |
      | pre  | multiselect_from_multiselect | Colors        | {"field": "colors", "preSelects": ["blue", "brown"]}                                                          | Sneaker Blue, Boot Brown              |
      | pre  | boolean                      | In stock      | {"field": "tracked", "preSelect": true}                                                                       | Sneaker Red, Boot Black               |
      | pre  | category_select              | Category      | {"includeSubCategories": false, "preSelect": {category:Boots}}                                                | Boot Black, Boot Brown                |
      | pre  | category_multiselect         | Categories    | {"includeSubCategories": false, "concatenator": "AND", "preSelects": [{category:Boots}, {category:Sneakers}]} | Boot Brown                            |
      | pre  | relational_select            | Manufacturer  | {"field": "producer", "preSelect": {manufacturer:Adidas}}                                                     | Sneaker Blue                          |
      | pre  | relational_multiselect       | Manufacturers | {"field": "producer", "preSelects": [{manufacturer:Adidas}, {manufacturer:Nike}]}                             | Sneaker Red, Sneaker Blue, Boot Black |
      | pre  | range                        | Weight        | {"field": "weight", "preSelectMin": 15, "preSelectMax": 45}                                                   | Sneaker Blue, Boot Black, Boot Brown  |
      | pre  | search                       | Search        | {"name": "q", "fields": ["internalName"], "concatenator": "OR", "pattern": "both", "searchTerm": "sneaker"}   | Sneaker Red, Sneaker Blue             |
      | pre  | nested                       | Group         | {"conditions": [{"type": "select", "label": "SKU", "configuration": {"field": "sku", "preSelect": "SKU-4"}}]} | Boot Brown                            |

  Scenario: The address cannot lift a pre-condition
    Given the filter has these conditions:
      | kind | type   | label | configuration                          |
      | pre  | select | SKU   | {"field": "sku", "preSelect": "SKU-1"} |
    And I generate index "behat_filter_os" for products
    When I open the category "Shoes" in the storefront with "sku=SKU-2"
    Then the listing should show the products "Sneaker Red"
    And the index should return the products "Sneaker Red" for the filter of category "Shoes" with "sku=SKU-2"

  Scenario: A user condition and a pre-condition on different fields narrow the products together
    Given the filter has these conditions:
      | kind | type              | label        | configuration                                                     |
      | pre  | category_select   | Category     | {"includeSubCategories": false, "preSelect": {category:Sneakers}} |
      | user | relational_select | Manufacturer | {"field": "producer"}                                             |
    And I generate index "behat_filter_os" for products
    When I open the category "Shoes" in the storefront
    Then the filter should show the condition "producer" as "relational_select"
    And the filter "producer" should offer "Adidas (1), Nike (1)"
    And the listing should show the products "Sneaker Red, Sneaker Blue, Boot Brown" in any order
    When I filter the products by "Nike" in the filter "producer"
    Then the listing should show the products "Sneaker Red"
    And the index should return the products "Sneaker Red" for the filter of category "Shoes" with "producer={manufacturer:Nike}"

  Scenario: Every condition type is covered by the examples
    Then every filter condition type should be covered by the examples of this feature

  Scenario: The examples are those of the MySQL worker
    Then the examples of this feature should be the same as those of "filter_conditions.feature"
