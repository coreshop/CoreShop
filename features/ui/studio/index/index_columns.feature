@ui_studio @index
Feature: Configuring the columns of a product index in Pimcore Studio
    In order to index exactly the data my filters need
    As an administrator
    I want to pick fields of the class of an index and configure them as columns

    Background:
        Given there is a pimcore field-collection "IndexCollection"
        And the definition has a input field "label"
        And there is a pimcore class "IndexColumns"
        And the definition has a input field "sku"
        And the definition has a numeric field "weight"
        And the definition has a checkbox field "enabled"
        And the definition has a relation field "related"
        And the definition has a localized input field "name"
        And the definition has a brick field "attributes"
        And the definition has a field-collection field "collection" for field-collection "IndexCollection"
        And the definitions parent class is set to "\CoreShop\Behat\Model\Index\TestIndex"
        And there is a pimcore brick "IndexBrick"
        And the definition has a input field "color"
        And the definition is allowed for behat-class "IndexColumns" in field "attributes"
        And the site has a index "catalog" for behat-class "IndexColumns" with type "mysql"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The class tree lists the fields of the class by section
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        Then the class tree of the opened index should offer exactly:
            | section         | fields                                        |
            | fields          | sku, weight, enabled, related                 |
            | systemfields    | id, key, path, creationDate, modificationDate |
            | localizedfields | name                                          |
            | IndexBrick      | color                                         |
            | IndexCollection | label                                         |

    # The getters and interpreters are shown by their names (coreshop_index_getter_type_<type>,
    # coreshop_index_interpreter_type_<type>), a type without a name by its identifier (custom_relational
    # of the test suite); the column stores the identifier.
    Scenario: The column dialog offers the column types of the worker, the getters and the interpreters the backend registers
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        And I add the class field "fields > sku" to the index columns
        Then the "columnType" field should offer exactly "Integer, Double, String, Text, Boolean, Date"
        And the "getter" field should offer exactly:
            | Object Brick         |
            | Classification Store |
            | Field Collection     |
            | Localized Field      |
        And the "interpreter" field should offer exactly:
            | custom_relational   |
            | Soundex             |
            | Object ID           |
            | Sum of Object IDs   |
            | Object              |
            | Object Property     |
            | Quantity Value      |
            | Locale Mapping      |
            | Timestamp           |
            | Expression          |
            | Nested              |
            | Nested (Localized)  |
            | Nested (Relational) |
            | Iterator            |

    Scenario: Adding a column of every section of the class
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        And I add these index columns:
            | field                   | name       | columnType | settings                                                         |
            | fields > sku            | sku        | String     |                                                                  |
            | fields > weight         | weight     | Double     |                                                                  |
            | fields > enabled        | enabled    | Boolean    |                                                                  |
            | systemfields > id       | objectId   | Integer    |                                                                  |
            | localizedfields > name  | title      | String     | getter = Localized Field; interpreter = Locale Mapping           |
            | IndexBrick > color      | color      | String     | getter = Object Brick; getterConfig.brickField = attributes      |
            | IndexCollection > label | labels     | Text       | getter = Field Collection; getterConfig.collectionField = collection |
        Then the opened index should have these columns:
            | name     | columnType |
            | sku      | STRING     |
            | weight   | DOUBLE     |
            | enabled  | BOOLEAN    |
            | objectId | INTEGER    |
            | title    | STRING     |
            | color    | STRING     |
            | labels   | TEXT       |
        When I save the opened entry
        And I reload the opened entry
        Then the opened index should have these columns:
            | name     | columnType |
            | color    | STRING     |
            | enabled  | BOOLEAN    |
            | labels   | TEXT       |
            | objectId | INTEGER    |
            | sku      | STRING     |
            | title    | STRING     |
            | weight   | DOUBLE     |
        And the index column "color" should be configured with:
            | objectKey               | color        |
            | getter                  | Object Brick |
            | getterConfig.brickField | attributes   |
        And the stored index "catalog" should have these columns:
            | name     | objectKey | objectType       | columnType | getter          | getterConfig                      | interpreter   | configuration                                |
            | color    | color     | objectbricks     | STRING     | brick           | {"brickField": "attributes"}      |               | {"className": "IndexBrick", "key": "color"}  |
            | enabled  | enabled   | object           | BOOLEAN    |                 |                                   |               |                                              |
            | labels   | label     | fieldcollections | TEXT       | fieldcollection | {"collectionField": "collection"} |               | {"className": "IndexCollection"}             |
            | objectId | id        | system           | INTEGER    |                 |                                   |               |                                              |
            | sku      | sku       | object           | STRING     |                 |                                   |               |                                              |
            | title    | name      | localizedfields  | STRING     | localizedfield  |                                   | localeMapping |                                              |
            | weight   | weight    | object           | DOUBLE     |                 |                                   |               |                                              |
        And the worker of the stored index "catalog" should have created its structures

    Scenario: Configuring the interpreters of columns
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        And I add these index columns:
            | field           | name             | columnType | settings                                                           |
            | fields > sku    | skuProperty      | String     | interpreter = Object Property; interpreterConfig.property = sku    |
            | fields > weight | weightExpression | Double     | interpreter = Expression; interpreterConfig.expression = value * 2 |
        And I add the class field "fields > related" to the index columns
        And I fill in the form with:
            | name        | relatedIds |
            | columnType  | Text       |
            | interpreter | Iterator   |
        # The nested interpreters offer the same names as the interpreter of the column.
        Then the "interpreterConfig.interpreter.type" field should offer exactly:
            | custom_relational   |
            | Soundex             |
            | Object ID           |
            | Sum of Object IDs   |
            | Object              |
            | Object Property     |
            | Quantity Value      |
            | Locale Mapping      |
            | Timestamp           |
            | Expression          |
            | Nested              |
            | Nested (Localized)  |
            | Nested (Relational) |
            | Iterator            |
        When I select "Object Property" in the "interpreterConfig.interpreter.type" field
        And I set the "interpreterConfig.interpreter.interpreterConfig.property" field to "key"
        And I apply the column dialog
        And I add the class field "fields > sku" to the index columns
        And I fill in the form with:
            | name        | skuSoundex |
            | columnType  | String     |
            | interpreter | Nested     |
        And I add a row to the "interpreterConfig.interpreters" field
        And I select "Object Property" in the "interpreterConfig.interpreters[1].type" field
        And I set the "interpreterConfig.interpreters[1].interpreterConfig.property" field to "sku"
        And I add a row to the "interpreterConfig.interpreters" field
        And I select "Soundex" in the "interpreterConfig.interpreters[2].type" field
        And I apply the column dialog
        And I save the opened entry
        And I reload the opened entry
        Then the index column "skuProperty" should be configured with:
            | interpreter                | Object Property |
            | interpreterConfig.property | sku             |
        And the index column "weightExpression" should be configured with:
            | interpreter                  | Expression |
            | interpreterConfig.expression | value * 2  |
        And the index column "relatedIds" should be configured with:
            | interpreter                                              | Iterator        |
            | interpreterConfig.interpreter.type                       | Object Property |
            | interpreterConfig.interpreter.interpreterConfig.property | key             |
        And the index column "skuSoundex" should be configured with:
            | interpreter                                                  | Nested          |
            | interpreterConfig.interpreters[1].type                       | Object Property |
            | interpreterConfig.interpreters[1].interpreterConfig.property | sku             |
            | interpreterConfig.interpreters[2].type                       | Soundex         |
        And the stored index "catalog" should have these columns:
            | name             | interpreter    | interpreterConfig                                                                                   |
            | relatedIds       | iterator       | {"interpreter": {"type": "objectProperty", "interpreterConfig": {"property": "key"}}}                 |
            | skuProperty      | objectProperty | {"property": "sku"}                                                                                 |
            | skuSoundex       | nested         | {"interpreters": [{"type": "objectProperty", "interpreterConfig": {"property": "sku"}}, {"type": "soundex", "interpreterConfig": []}]} |
            | weightExpression | expression     | {"expression": "value * 2"}                                                                         |
        And the worker of the stored index "catalog" should have created its structures

    Scenario: Changing and removing columns
        Given the index has following fields:
            | key    | name   | type   | getter | columnType |
            | sku    | sku    | object |        | STRING     |
            | weight | weight | object |        | DOUBLE     |
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        Then the opened index should have these columns:
            | name   | columnType |
            | sku    | STRING     |
            | weight | DOUBLE     |
        And the index column "sku" should be configured with:
            | objectKey  | sku    |
            | name       | sku    |
            | columnType | String |
        When I change the index column "sku" to:
            | name       | articleNumber |
            | columnType | Text          |
        And I remove the index column "weight"
        And I save the opened entry
        And I reload the opened entry
        Then the opened index should have these columns:
            | name          | columnType |
            | articleNumber | TEXT       |
        And the stored index "catalog" should have these columns:
            | name          | objectKey | objectType | columnType |
            | articleNumber | sku       | object     | TEXT       |
        And the worker of the stored index "catalog" should have created its structures

    Scenario: The names of the columns are unique
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        And I add the class field "fields > sku" as an index column with:
            | columnType | String |
        And I add the class field "fields > sku" to the index columns
        Then the "name" field should be "sku_2"
        When I set the "name" field to "SKU"
        And I select "String" in the "columnType" field
        And I try to apply the column dialog
        Then the column dialog should not have been applied
        And the column dialog should show the error 'Column name "SKU" is already used in this index'
        When I set the "name" field to "sku_2"
        And I apply the column dialog
        Then the opened index should have the columns "sku, sku_2"

    Scenario: A column needs a type
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        And I add the class field "fields > sku" to the index columns
        And I try to apply the column dialog
        Then the column dialog should not have been applied
        And the column dialog should show the error "Please select a type"
        When I close the column dialog
        Then the opened index should have no columns

    Scenario: A column cannot use a name the worker reserves
        When I open the CoreShop indices panel
        And I open "catalog" in the CoreShop indices panel
        And I add the class field "localizedfields > name" as an index column with:
            | columnType  | String          |
            | getter      | Localized Field |
            | interpreter | Locale Mapping  |
        And I try to save the opened entry
        Then the opened entry should not have been saved
        # The form matches the submitted columns to the stored ones by name (new ones get keys of their own), so
        # the error of a new column is shown for the columns, not for the name field of the column.
        And I should see the error "This column name is reserved by the worker."
