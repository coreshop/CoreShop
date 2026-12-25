@ui_studio @index
Feature: Managing product indices in Pimcore Studio
    In order to make my catalog searchable and filterable
    As an administrator
    I want to create, configure and delete product indices in Pimcore Studio

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: Creating an index
        When I open the CoreShop indices panel
        And I create "products" in the CoreShop indices panel
        Then the CoreShop indices panel should have "products" opened
        And the CoreShop indices panel should list "products"
        And the "name" field should be "products"
        And there should be a stored index "products"

    Scenario: The name of an index is required and can only have letters and digits
        When I open the CoreShop indices panel
        And I try to create an entry without a name in the CoreShop indices panel
        Then the dialog should tell me "Name is required"
        When I cancel the dialog
        And I try to create "my products" in the CoreShop indices panel
        Then the dialog should tell me "Name is required"
        And there should be no stored index "my products"

    Scenario: The settings offer the workers and the indexable classes the backend registers
        When I open the CoreShop indices panel
        And I create "products" in the CoreShop indices panel
        Then the "worker" field should offer exactly "MySQL, OpenSearch"
        And the "class" field should offer exactly "Product"

    Scenario: Configuring a MySQL index
        When I open the CoreShop indices panel
        And I create "products" in the CoreShop indices panel
        And I fill in the form with:
            | worker           | MySQL   |
            | class            | Product |
            | indexLastVersion | on      |
        And I save the opened entry
        And I reload the opened entry
        Then the form should show:
            | name             | products |
            | worker           | MySQL    |
            | class            | Product  |
            | indexLastVersion | on       |
        And the stored index "products" should have:
            | worker           | mysql           |
            | class            | CoreShopProduct |
            | indexLastVersion | true            |
        And the worker of the stored index "products" should have created its structures

    Scenario: Adding table indexes to a MySQL index
        Given the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
        And the index has following fields:
            | key  | name         | type            | getter         | interpreter   | columnType |
            | sku  | sku          | object          |                |               | STRING     |
            | ean  | ean          | object          |                |               | STRING     |
            | name | internalName | localizedfields | localizedfield | localeMapping | STRING     |
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        And I add a row to the "indexes" field
        And I select "INDEX" in the "indexes[1].type" field
        And I add a row to the "indexes[1].columns" field
        And I set the "indexes[1].columns[1]" field to "sku"
        And I add a row to the "localizedIndexes" field
        And I add a row to the "localizedIndexes[1].columns" field
        And I set the "localizedIndexes[1].columns[1]" field to "internalName"
        And I save the opened entry
        And I reload the opened entry
        Then the "indexes" field should have 1 row
        And the "indexes[1].type" field should be "INDEX"
        And the "indexes[1].columns[1]" field should be "sku"
        And the "localizedIndexes[1].columns[1]" field should be "internalName"
        And the stored index "catalog" should have:
            | configuration[indexes][0][type]                | INDEX        |
            | configuration[indexes][0][columns][0]          | sku          |
            | configuration[localizedIndexes][0][columns][0] | internalName |
        And the worker of the stored index "catalog" should have created its structures

    Scenario: Configuring an OpenSearch index and its columns
        When I open the CoreShop indices panel
        And I create "osproducts" in the CoreShop indices panel
        And I fill in the form with:
            | worker | OpenSearch |
            | class  | Product    |
        Then the "client" field should offer exactly "default, elasticsearch_default"
        When I fill in the form with:
            | client           | default |
            | numberOfShards   | 2       |
            | numberOfReplicas | 0       |
        And I save the opened entry
        And I reload the opened entry
        Then the form should show:
            | worker           | OpenSearch |
            | client           | default    |
            | numberOfShards   | 2          |
            | numberOfReplicas | 0          |
        And the stored index "osproducts" should have:
            | worker                            | opensearch |
            | configuration[client]             | default    |
            | configuration[numberOfShards]     | 2          |
            | configuration[numberOfReplicas]   | 0          |
        When I open the fields of the opened index
        And I add the class field "fields > sku" to the index columns
        Then the "columnType" field should offer exactly "Null, Boolean, Float, Double, Integer, Object, Nested, Text, Keyword"
        When I select "Keyword" in the "columnType" field
        And I apply the column dialog
        And I save the opened entry
        Then the stored index "osproducts" should have these columns:
            | name | objectKey | objectType | columnType |
            | sku  | sku       | object     | keyword    |
        And the worker of the stored index "osproducts" should have created its structures

    Scenario: Renaming an index
        Given the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        And I set the "name" field to "shop"
        And I save the opened entry
        And I reload the list of the CoreShop indices panel
        Then the CoreShop indices panel should list "shop"
        And the CoreShop indices panel should not list "catalog"
        And there should be a stored index "shop"
        And there should be no stored index "catalog"

    Scenario: Deleting an index
        Given the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
        When I open the CoreShop indices panel
        And I delete "catalog" in the CoreShop indices panel
        Then the CoreShop indices panel should not list "catalog"
        And there should be no stored index "catalog"

    Scenario: An index without a class has no fields to choose from
        When I open the CoreShop indices panel
        And I create "products" in the CoreShop indices panel
        And I open the fields of the opened index
        Then the fields of the opened index should say "Please select a class in the Settings tab first"
