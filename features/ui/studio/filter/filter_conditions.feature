@ui_studio @filter
Feature: Configuring the conditions of a product filter in Pimcore Studio
    In order to offer the right filters on my product lists
    As an administrator
    I want to configure the pre-conditions and the user conditions of a filter

    Background:
        Given the site operates on a store in "Austria"
        And the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
        And the index has following fields:
            | key    | name   | type   | getter | interpreter | columnType |
            | sku    | sku    | object |        |             | STRING     |
            | ean    | ean    | object |        |             | STRING     |
            | weight | weight | object |        |             | DOUBLE     |
        And the site has a product "Shoe" priced at 100
        And the products sku is "SHOE-1"
        And the products ean is "111"
        And the product is active
        And the product is published
        And the site has a product "Boot" priced at 200
        And the products sku is "BOOT-1"
        And the products ean is "222"
        And the product is active
        And the product is published
        And the site has a filter "Shoes" for index "catalog"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The condition lists offer the condition types the backend registers
        When I open the CoreShop filters panel
        And I open "Shoes" in the CoreShop filters panel
        Then the opened filter should offer exactly these pre-conditions:
            | boolean                      |
            | select                       |
            | select_from_multiselect      |
            | range                        |
            | multiselect                  |
            | multiselect_from_multiselect |
            | nested                       |
            | relational_multiselect       |
            | relational_select            |
            | category_select              |
            | category_multiselect         |
            | search                       |
        And the opened filter should offer exactly these conditions:
            | boolean                      |
            | select                       |
            | select_from_multiselect      |
            | range                        |
            | multiselect                  |
            | multiselect_from_multiselect |
            | nested                       |
            | relational_multiselect       |
            | relational_select            |
            | category_select              |
            | category_multiselect         |
            | search                       |

    # The menus list the types by their identifiers (data-coreshop-type), the titles show their names
    # (coreshop_filter_condition_type_<type>).
    Scenario: The filter editor names the conditions instead of showing their identifiers
        When I open the CoreShop filters panel
        And I open "Shoes" in the CoreShop filters panel
        And I add the pre-condition "range"
        And I add the condition "select"
        And I add the condition "category_multiselect"
        Then pre-condition 1 should be titled "Filter: Range"
        And condition 1 should be titled "Filter: Select"
        And condition 2 should be titled "Filter: Category Multiselect"

    Scenario: The fields of a condition are the columns of the index of the filter
        Given the site has a index "outlet" for class "CoreShopProduct" with type "mysql"
        And the index has following fields:
            | key   | name     | type   | getter | interpreter | columnType |
            | width | width    | object |        |             | DOUBLE     |
        When I open the CoreShop filters panel
        And I open "Shoes" in the CoreShop filters panel
        And I add the condition "select"
        Then the "field" field of condition 1 should offer exactly "ean, sku, weight"
        When I open the "settings" tab of the form
        And I select "outlet" in the "index" field
        Then the "field" field of condition 1 should offer exactly "width"

    Scenario: Adding every type of user condition
        When I open the CoreShop filters panel
        And I open "Shoes" in the CoreShop filters panel
        And I add these conditions:
            | type                         | mandatory fields                                                                        |
            | boolean                      | label = Has EAN; field = ean                                                            |
            | select                       | label = SKU; field = sku; preSelect = SHOE-1                                            |
            | select_from_multiselect      | label = SKU from list; field = sku                                                      |
            | range                        | label = Weight; field = weight; stepCount = 5                                           |
            | multiselect                  | label = EANs; field = ean; preSelects = 111, 222                                        |
            | multiselect_from_multiselect | label = EANs from list; field = ean                                                     |
            | nested                       | label = Group                                                                           |
            | relational_multiselect       | label = Related; field = sku                                                            |
            | relational_select            | label = One related; field = sku                                                        |
            | category_select              | label = Category; field = sku; includeSubCategories = on                                |
            | category_multiselect         | label = Categories; field = sku; concatenator = AND                                     |
            | search                       | label = Search; name = q; fields = sku, ean; concatenator = OR; pattern = Contains      |
        And I add these conditions to condition 7:
            | type   | mandatory fields          |
            | select | label = Inner; field = ean |
        And I save the opened entry
        And I reload the opened entry
        Then the opened filter should have these conditions:
            | type                         |
            | boolean                      |
            | select                       |
            | select_from_multiselect      |
            | range                        |
            | multiselect                  |
            | multiselect_from_multiselect |
            | nested                       |
            | relational_multiselect       |
            | relational_select            |
            | category_select              |
            | category_multiselect         |
            | search                       |
        And condition 7 should have these conditions:
            | type   |
            | select |
        And condition 2 should be configured with:
            | label     | SKU    |
            | field     | sku    |
            | preSelect | SHOE-1 |
        And condition 5 should be configured with:
            | preSelects | 111, 222 |
        And condition 12 should be configured with:
            | name        | q        |
            | fields      | sku, ean |
            | concatenator | OR      |
            | pattern     | Contains |
        And the stored filter "Shoes" should have these conditions:
            | type                         |
            | boolean                      |
            | select                       |
            | select_from_multiselect      |
            | range                        |
            | multiselect                  |
            | multiselect_from_multiselect |
            | nested                       |
            | relational_multiselect       |
            | relational_select            |
            | category_select              |
            | category_multiselect         |
            | search                       |
        And condition 7 of the stored filter "Shoes" should have these conditions:
            | type   |
            | select |
        And the stored filter "Shoes" should have:
            | conditions[0].label | Has EAN |
            | conditions[1].label | SKU     |
            | conditions[6].label | Group   |
        And condition 2 of the stored filter "Shoes" should be configured with:
            | field     | sku    |
            | preSelect | SHOE-1 |
        And condition 4 of the stored filter "Shoes" should be configured with:
            | field     | weight |
            | stepCount | 5      |
        And condition 5 of the stored filter "Shoes" should be configured with:
            | preSelects | 111, 222 |
        And condition 10 of the stored filter "Shoes" should be configured with:
            | includeSubCategories | true |
        And condition 12 of the stored filter "Shoes" should be configured with:
            | name         | q        |
            | fields       | sku, ean |
            | concatenator | OR       |
            | pattern      | both     |
        And condition 1 of condition 7 of the stored filter "Shoes" should be configured with:
            | field | ean |

    Scenario: Adding every type of pre-condition
        When I open the CoreShop filters panel
        And I open "Shoes" in the CoreShop filters panel
        And I add these pre-conditions:
            | type                         | mandatory fields                                                                     |
            | boolean                      | label = Has EAN; field = ean                                                         |
            | select                       | label = SKU; field = sku; preSelect = BOOT-1                                         |
            | select_from_multiselect      | label = SKU from list; field = sku                                                   |
            | range                        | label = Weight; field = weight; stepCount = 10                                       |
            | multiselect                  | label = EANs; field = ean; preSelects = 222                                          |
            | multiselect_from_multiselect | label = EANs from list; field = ean                                                  |
            | nested                       | label = Group                                                                        |
            | relational_multiselect       | label = Related; field = sku                                                         |
            | relational_select            | label = One related; field = sku                                                     |
            | category_select              | label = Category; field = sku                                                        |
            | category_multiselect         | label = Categories; field = sku; concatenator = OR                                   |
            | search                       | label = Search; name = term; fields = sku; concatenator = AND; pattern = Begins with |
        And I add these pre-conditions to pre-condition 7:
            | type        | mandatory fields           |
            | multiselect | label = Inner; field = sku |
        And I save the opened entry
        And I reload the opened entry
        Then the opened filter should have these pre-conditions:
            | type                         |
            | boolean                      |
            | select                       |
            | select_from_multiselect      |
            | range                        |
            | multiselect                  |
            | multiselect_from_multiselect |
            | nested                       |
            | relational_multiselect       |
            | relational_select            |
            | category_select              |
            | category_multiselect         |
            | search                       |
        And pre-condition 7 should have these pre-conditions:
            | type        |
            | multiselect |
        And the opened filter should have no conditions
        And pre-condition 2 should be configured with:
            | field     | sku    |
            | preSelect | BOOT-1 |
        And pre-condition 12 should be configured with:
            | pattern | Begins with |
        And the stored filter "Shoes" should have these pre-conditions:
            | type                         |
            | boolean                      |
            | select                       |
            | select_from_multiselect      |
            | range                        |
            | multiselect                  |
            | multiselect_from_multiselect |
            | nested                       |
            | relational_multiselect       |
            | relational_select            |
            | category_select              |
            | category_multiselect         |
            | search                       |
        And pre-condition 7 of the stored filter "Shoes" should have these pre-conditions:
            | type        |
            | multiselect |
        And the stored filter "Shoes" should have no conditions
        And pre-condition 2 of the stored filter "Shoes" should be configured with:
            | field     | sku    |
            | preSelect | BOOT-1 |
        And pre-condition 4 of the stored filter "Shoes" should be configured with:
            | stepCount | 10 |
        And pre-condition 12 of the stored filter "Shoes" should be configured with:
            | name    | term  |
            | fields  | sku   |
            | pattern | right |
        And pre-condition 1 of pre-condition 7 of the stored filter "Shoes" should be configured with:
            | field | sku |

    Scenario: Moving and removing conditions
        When I open the CoreShop filters panel
        And I open "Shoes" in the CoreShop filters panel
        And I add these pre-conditions and conditions:
            | kind          | type        | mandatory fields               |
            | pre-condition | select      | field = sku                    |
            | condition     | select      | label = SKU; field = sku       |
            | condition     | multiselect | label = EAN; field = ean       |
            | condition     | range       | label = Weight; field = weight |
        And I move condition 3 up
        And I remove condition 1
        And I save the opened entry
        And I reload the opened entry
        Then the opened filter should have these pre-conditions and conditions:
            | kind          | type        |
            | pre-condition | select      |
            | condition     | range       |
            | condition     | multiselect |
        And condition 1 should be configured with:
            | label | Weight |
            | field | weight |
        And the stored filter "Shoes" should have these conditions:
            | type        |
            | range       |
            | multiselect |
        And the stored filter "Shoes" should have these pre-conditions:
            | type   |
            | select |
        And the stored filter "Shoes" should have:
            | conditions[0].label | Weight |
            | conditions[1].label | EAN    |

    Scenario: A boolean condition preselects yes or no
        When I open the CoreShop filters panel
        And I open "Shoes" in the CoreShop filters panel
        And I add the condition "boolean"
        Then the "preSelect" field of condition 1 should offer exactly "Yes, No"
