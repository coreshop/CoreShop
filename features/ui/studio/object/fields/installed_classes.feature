@ui_studio @object_fields
Feature: The CoreShop fields of the installed classes in the object editor of Pimcore Studio
    In order to maintain addresses, categories and products
    As an administrator
    I want the CoreShop fields of the classes CoreShop installs to work in the data object editor

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a country "Germany" with currency "EUR"
        And the site has a store "Germany" with country "Germany" and currency "EUR"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The country, state and address identifier of an address
        Given the site has a state "Tyrol" in country "Austria"
        And the site has a state "Bavaria" in country "Germany"
        And the site has an address identifier "billing"
        And the site has an address identifier "delivery"
        And there is an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And the address has the key "address-wels"
        And the address is in the state "Tyrol"
        And the address has the address identifier "billing"
        When I open the object "/address-wels" in the object editor
        Then the object editor should show no errors
        And the object field "country" should be "Austria"
        And the object field "state" should be "Tyrol (Austria)"
        And the object field "addressIdentifier" should be "billing"
        And the object field "city" should be "Wels"
        When I select "Germany" in the object field "country"
        And I select "Bavaria (Germany)" in the object field "state"
        And I select "delivery" in the object field "addressIdentifier"
        And I save and publish the object
        Then the stored object "/address-wels" should have:
            | country           | Germany  |
            | state             | Bavaria  |
            | addressIdentifier | delivery |
        When I reload the object
        Then the object field "country" should be "Germany"
        And the object field "state" should be "Bavaria (Germany)"
        And the object field "addressIdentifier" should be "delivery"

    Scenario: The stores of a category
        # The fixture puts a category into the store that has been created last.
        Given the site has a category "Shoes"
        When I open the category "Shoes" in the object editor
        Then the object editor should show no errors
        And the object field "stores" should be "Germany"
        And the object field "parentCategory" should be read-only
        When I select "Austria" in the object field "stores"
        And I save and publish the object
        Then the stored category "Shoes" should have:
            | stores | Germany, Austria |
        When I reload the object
        Then the object field "stores" should be "Germany, Austria"
        When I deselect "Germany" in the object field "stores"
        And I save and publish the object
        Then the stored category "Shoes" should have:
            | stores | Austria |

    Scenario: The stores of a product
        Given the site has a product "Shoe" priced at 1000 for store "Austria"
        When I open the product "Shoe" in the object editor
        Then the object field "stores" should be "Austria"
        And the object field "stores" should offer "Germany"
        When I select "Germany" in the object field "stores"
        And I save and publish the object
        Then the stored product "Shoe" should have:
            | stores | Austria, Germany |
        When I reload the object
        Then the object field "stores" should be "Austria, Germany"

    Scenario: The categories of a product
        Given the site has a product "Shoe" priced at 1000 for store "Austria"
        And the site has two categories "Shoes" and "Sale"
        When I open the product "Shoe" in the object editor
        Then the object field "categories" should be empty
        When I set the object field "categories" to "/shoes, /sale"
        And I save and publish the object
        Then the stored product "Shoe" should have:
            | categories | Shoes, Sale |
        When I reload the object
        Then the object field "categories" should be "/shoes, /sale"
        When I set the object field "categories" to "/sale"
        And I save and publish the object
        Then the stored product "Shoe" should have:
            | categories | Sale |

    Scenario: The manufacturer of a product is shown but cannot be changed
        Given the site has a manufacturer "Acme"
        And the site has a product "Shoe" priced at 1000 for store "Austria"
        And the product "Shoe" has manufacturer "Acme"
        When I open the product "Shoe" in the object editor
        Then the object field "manufacturer" should be "/manufacturer/acme"
        And the object field "manufacturer" should be read-only

    Scenario: A product is opened from the data object tree
        Given the site has a product "Shoe" with key "shoe"
        When I open the product "Shoe" in the data object tree
        Then the object editor should be open
        And the object field "name" should be "Shoe"

    Scenario: The object editor of a product has the tabs of Studio and the layout of the class
        Given the site has a product "Shoe" with key "shoe"
        When I open the product "Shoe" in the object editor
        Then the object editor should have the tab "edit"
        And the object editor should have the tab "versions"
        And the object editor should have the layout tabs "Information, Price & Units, Price Rules"
        When I open the "Price & Units" layout tab of the object editor
        Then the object field "wholesalePrice" should be labelled "Wholesale Price"
