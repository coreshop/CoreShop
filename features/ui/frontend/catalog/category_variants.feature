@ui @catalog
Feature: Variants in the listing of a category
  The configuration "system.category.variant_mode" decides whether the variants of a product are listed next to it:
  "hide" lists only the products, "include" and "include_parent_object" list the variants as well.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a category "Sneakers"
    And the site has a product "Air Max" priced at 12000
    And the product is active and published and available for store "Austria"
    And the product "Air Max" is in category "Sneakers"
    And the product "Air Max" has a variant "Air Max 42" priced at 13000
    And the variant is published
    And the product "Air Max 42" is in category "Sneakers"

  Scenario Outline: The variant mode of the configuration decides whether variants are listed
    Given the site has the configuration:
      | system.category.variant_mode | <mode> |
    When I open the category "Sneakers" in the storefront
    Then the listing should show the products "<products>"

    Examples:
      | mode                  | products            |
      | hide                  | Air Max             |
      | include               | Air Max, Air Max 42 |
      | include_parent_object | Air Max, Air Max 42 |

  Scenario: A listed variant shows its own price and leads to its page
    Given the site has the configuration:
      | system.category.variant_mode | include |
    When I open the category "Sneakers" in the storefront
    Then the product tile "Air Max 42" should show the price "€130.00"
    When I open the product tile "Air Max 42"
    Then the storefront page should show "product-name=Air Max 42"
