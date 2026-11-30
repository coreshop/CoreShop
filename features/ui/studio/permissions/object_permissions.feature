@ui_studio @permissions
Feature: CoreShop's actions on data objects follow the permissions of Pimcore's workspaces
    In order to keep products away from users who must not see or change them
    As an administrator
    I want CoreShop's endpoints for products to ask the same permissions as Pimcore's object editor

    # The variant generator, the unit definitions, the store values, the dynamic dropdown, the grid
    # actions and the paths of elements act on data objects, not on a CoreShop area: they ask
    # Pimcore's permissions of the user for the object (workspaces, "view", "save", "create").
    # The requests are sent from the browser with the session of the user who is logged in.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a product-unit "Piece"
        And the site has a product "Shirt" with key "shirt"
        And the product "Shirt" is priced at 2000 for store "Austria"
        And the product "Shirt" has a variant "Shirt Blue"
        And the site has a attribute group "Size"
        And the site has a value attribute "S" in attribute group "Size"
        And the product "Shirt" is allowed attribute group "Size"

    Scenario: A user who may only view a product reads it but changes nothing of it
        Given there is a Pimcore Studio user "clerk" with the permission "objects"
        And the Pimcore Studio user "clerk" may "list, view" the data objects in "/"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                                               | body                                                                                                          |
            | PUT    | coreshop/product-variant-solidifier/apply/{id:object:/shirt}       |                                                                                                               |
            | POST   | coreshop/variant/generate                                          | {"id": {id:object:/shirt}, "attributes": {"{id:object:/attributes/size}": [{id:object:/attributes/size/s}]}} |
            | POST   | coreshop/products/remove-store-values                              | id={id:object:/shirt}&storeValuesId={id:store values:Shirt in Austria}                                        |
            | POST   | coreshop/grid/apply-action                                         | ids=[{id:object:/shirt}]&actionId=any                                                                         |
            | GET    | coreshop/dynamic-dropdown/methods?className=CoreShopProduct        |                                                                                                               |
        And the Studio API should accept these requests:
            | method | path                                                                                                  |
            | GET    | coreshop/product-variant-solidifier/check/{id:object:/shirt}                                          |
            | GET    | coreshop/variant/attributes?id={id:object:/shirt}                                                     |
            | GET    | coreshop/product_unit_definitions/get-product-unit-definitions?productId={id:object:/shirt}           |
            | GET    | coreshop/product_unit_definitions/get-product-additional-unit-definitions?productId={id:object:/shirt} |
            | GET    | coreshop/product/validation/unit-definitions-deletion?id={id:object:/shirt}&unitDefinitionId=1        |
        And the Studio API should answer these requests with "Shirt":
            | method | path                                                                                        |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=getName |
        And the Studio API should answer these requests with "/shirt":
            | method | path                          | body                                                   |
            | POST   | coreshop/helper/get-nice-path | targets=[{"type": "object", "id": {id:object:/shirt}}] |
        And the stored product "Shirt" should have the price 2000 in the store "Austria"
        And the stored product "Shirt" should have variants for the attributes:
            |  |

    Scenario: A user who may save a product and create objects in it changes it
        Given there is a Pimcore Studio user "clerk" with the permission "objects"
        And the Pimcore Studio user "clerk" may "list, view, save, publish, create" the data objects in "/"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should answer these requests with success:
            | method | path                                                         | body                                                                                                          |
            | PUT    | coreshop/product-variant-solidifier/apply/{id:object:/shirt} |                                                                                                               |
            | POST   | coreshop/variant/generate                                    | {"id": {id:object:/shirt}, "attributes": {"{id:object:/attributes/size}": [{id:object:/attributes/size/s}]}} |
            | POST   | coreshop/products/remove-store-values                        | id={id:object:/shirt}&storeValuesId={id:store values:Shirt in Austria}                                        |
        # No grid action is registered: accepted, the answer says that the action does not exist
        And the Studio API should accept these requests:
            | method | path                       | body                                  |
            | POST   | coreshop/grid/apply-action | ids=[{id:object:/shirt}]&actionId=any |
        And the stored product "Shirt" should have variants for the attributes:
            |   |
            | S |

    Scenario: A user who may not see a product reads nothing of it
        Given there is a Pimcore Studio user "clerk" with the permission "objects"
        And I am logged in to Pimcore Studio as "clerk"
        Then the Studio API should refuse these requests:
            | method | path                                                                                           |
            | GET    | coreshop/product-variant-solidifier/check/{id:object:/shirt}                                   |
            | GET    | coreshop/variant/attributes?id={id:object:/shirt}                                              |
            | GET    | coreshop/product_unit_definitions/get-product-unit-definitions?productId={id:object:/shirt}    |
            | GET    | coreshop/product/validation/unit-definitions-deletion?id={id:object:/shirt}&unitDefinitionId=1 |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=getName   |
        And the Studio API should answer these requests without "/shirt":
            | method | path                          | body                                                   |
            | POST   | coreshop/helper/get-nice-path | targets=[{"type": "object", "id": {id:object:/shirt}}] |

    # The dynamic dropdown calls the method it is given on every object of the folder: only the
    # getter of the key and the getters of the fields of the class, nothing static, nothing that
    # needs an argument.
    Scenario: The dynamic dropdown calls nothing but the getters of the fields
        Given I am logged in to Pimcore Studio as an administrator
        Then the Studio API should accept these requests:
            | method | path                                                                                    |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=getName |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=getKey  |
        When I send these requests to the Studio API:
            | method | path                                                                                           |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=delete     |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=getNothing |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=getById    |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=getList    |
            | GET    | coreshop/dynamic-dropdown/options?folderName=/&className=CoreShopProduct&methodName=getChildren |
        Then the Studio API should have answered every request with 400
        And there should be a stored product "Shirt"
