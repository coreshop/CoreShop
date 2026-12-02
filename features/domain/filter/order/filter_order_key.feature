# Requires 2027.1 (BC break, see branch 2027.x): order keys with underscores, default order key name and the filter sort migration
@domain @filter @wip
Feature: The order key of a filter
  New filters sort by the name. Filters had the order key "o_id" by default, which the storefront never applied
  (it fell back to the name); the migration moves those filters to "name", so their order stays the same now that
  order keys with underscores are applied.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a index "myindex" for class "CoreShopProduct" with type "mysql"
    And the index has following fields:
      | key  | name         | type            | getter         | interpreter   | columnType |
      | sku  | sku          | object          |                |               | STRING     |
      | name | internalName | localizedfields | localizedfield | localeMapping | STRING     |

  Scenario: A new filter sorts by the name
    Given the site has a filter "new" for index "myindex"
    Then the stored filter "new" should have:
      | orderKey       | name |
      | orderDirection | asc  |

  Scenario: The migration moves the order key "o_id" to "name" and keeps every other order key
    Given the site has a filter "by-id" for index "myindex"
    And the filter is sorted by "o_id" "desc"
    And the site has a filter "by-sku" for index "myindex"
    And the filter is sorted by "sku" "desc"
    When the migration "CoreShop\Bundle\IndexBundle\Migrations\Version20261129100000" runs
    Then the stored filter "by-id" should have:
      | orderKey       | name |
      | orderDirection | desc |
    And the stored filter "by-sku" should have:
      | orderKey       | sku  |
      | orderDirection | desc |
