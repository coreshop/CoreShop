@ui_studio @object_fields
Feature: The other CoreShop field types in the object editor of Pimcore Studio
    In order to use the CoreShop field types in my own classes
    As an administrator
    I want money, relations and the dynamic selects to show, change and store their values

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a currency "US Dollar" with iso "USD"
        And the site has a product "Shoe" with key "shoe"
        And the product "Shoe" is published
        And the site has a product "Hat" with key "hat"
        And the product "Hat" is published
        And there is a pimcore class "Fields"
        And the definition has the CoreShop fields:
            | money          | coreShopMoney                   |                               |
            | moneyCurrency  | coreShopMoneyCurrency           |                               |
            | serialized     | coreShopSerializedData          |                               |
            | unitDefinition | coreShopProductUnitDefinition   |                               |
            | relation       | coreShopRelation                | {"stack": "coreshop.product"} |
            | relations      | coreShopRelations               | {"stack": "coreshop.product"} |
            | dropdown       | coreShopDynamicDropdown         | {"folderName": "/", "className": "CoreShopProduct", "methodName": "getName", "recursive": true, "sortBy": "byid"} |
            | dropdowns      | coreShopDynamicDropdownMultiple | {"folderName": "/", "className": "CoreShopProduct", "methodName": "getName", "recursive": true, "sortBy": "byid"} |
            | itemSelector   | coreShopItemSelector            | {"folderName": "/", "className": "CoreShopProduct", "methodName": "getName", "recursive": true, "sortBy": "byid"} |
            | superBox       | coreShopSuperBoxSelect          | {"folderName": "/", "className": "CoreShopProduct", "methodName": "getName", "recursive": true, "sortBy": "byid"} |
        And there is an instance of behat-class "Fields" with key "fields"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: An object with the other CoreShop field types opens without errors
        When I open the object-instance in the object editor
        Then the object editor should show no errors
        And there should be an object field "serialized"
        And the object field "unitDefinition" should be read-only

    Scenario: A money field stores an integer
        When I open the object-instance in the object editor
        And I set the object field "money" to "383.12"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | money | 38312 |
        When I reload the object
        Then the object field "money" should be "383.12"

    Scenario: A money field with a currency stores an integer and the currency
        When I open the object-instance in the object editor
        And I set "value" of the object field "moneyCurrency" to "19.99"
        And I set "currency" of the object field "moneyCurrency" to "US Dollar"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | moneyCurrency.value         | 1999      |
            | moneyCurrency.currency.name | US Dollar |
        When I reload the object
        Then "value" of the object field "moneyCurrency" should be "19.99"
        And "currency" of the object field "moneyCurrency" should be "US Dollar"

    Scenario: A relation field references one object
        When I open the object-instance in the object editor
        And I set the object field "relation" to "/shoe"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | relation.key | shoe |
        When I reload the object
        Then the object field "relation" should be "/shoe"
        When I set the object field "relation" to "/hat"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | relation.key | hat |

    Scenario: A relation field can be emptied
        When I open the object-instance in the object editor
        And I set the object field "relation" to "/shoe"
        And I save and publish the object
        And I set the object field "relation" to ""
        And I save and publish the object
        Then the stored object "/fields" should have:
            | relation |  |
        When I reload the object
        Then the object field "relation" should be empty

    Scenario: A relations field references several objects
        When I open the object-instance in the object editor
        And I set the object field "relations" to "/shoe, /hat"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | relations | Shoe, Hat |
        When I reload the object
        Then the object field "relations" should be "/shoe, /hat"
        When I set the object field "relations" to "/hat"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | relations | Hat |

    Scenario: The dynamic selects offer the objects of their class
        When I open the object-instance in the object editor
        Then the object field "dropdown" should offer "Shoe"
        And the object field "dropdown" should offer "Hat"
        And the object field "dropdowns" should offer "Shoe"
        And the object field "superBox" should offer "Hat"

    Scenario: The item selector lists the objects of its class as available
        When I open the object-instance in the object editor
        And I set the object field "itemSelector" to "Shoe"
        Then the object field "itemSelector" should be "Shoe"

    Scenario: A dynamic dropdown stores the chosen object
        When I open the object-instance in the object editor
        And I select "Shoe" in the object field "dropdown"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | dropdown.key | shoe |
        When I reload the object
        Then the object field "dropdown" should be "Shoe"

    Scenario: A multiple dynamic dropdown stores the chosen objects
        When I open the object-instance in the object editor
        And I set the object field "dropdowns" to "Shoe, Hat"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | dropdowns | Shoe, Hat |
        When I reload the object
        Then the object field "dropdowns" should be "Shoe, Hat"

    Scenario: An item selector stores the chosen objects
        When I open the object-instance in the object editor
        And I set the object field "itemSelector" to "Shoe, Hat"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | itemSelector | Shoe, Hat |
        When I reload the object
        Then the object field "itemSelector" should be "Shoe, Hat"

    Scenario: A super box select stores the chosen objects
        When I open the object-instance in the object editor
        And I set the object field "superBox" to "Hat"
        And I save and publish the object
        Then the stored object "/fields" should have:
            | superBox | Hat |
        When I reload the object
        Then the object field "superBox" should be "Hat"
