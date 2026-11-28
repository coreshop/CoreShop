@ui_studio @filter
Feature: Choosing the filter of a category in Pimcore Studio
    In order to show the right filter on a category page
    As an administrator
    I want to assign a product filter to a category in the object editor

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a index "catalog" for class "CoreShopProduct" with type "mysql"
        And the site has a filter "Shoe filter" for index "catalog"
        And the site has a filter "Boot filter" for index "catalog"
        And the site has a category "Shoes"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Assigning a filter to a category and changing it
        When I open the category "Shoes" in the object editor
        Then the object editor should show no errors
        And the object field "filter" should offer "Shoe filter"
        And the object field "filter" should offer "Boot filter"
        When I select "Shoe filter" in the object field "filter"
        And I save and publish the object
        Then the stored category "Shoes" should have:
            | filter.name | Shoe filter |
        When I reload the object
        Then the object field "filter" should be "Shoe filter"
        When I select "Boot filter" in the object field "filter"
        And I save and publish the object
        Then the stored category "Shoes" should have:
            | filter.name | Boot filter |

    Scenario: Removing the filter of a category
        Given the filter gets added to category "Shoes"
        When I open the category "Shoes" in the object editor
        Then the object field "filter" should be "Boot filter"
        When I clear the object field "filter"
        And I save and publish the object
        Then the stored category "Shoes" should have:
            | filter.name | |
