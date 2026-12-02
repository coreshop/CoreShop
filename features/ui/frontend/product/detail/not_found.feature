@ui @product
Feature: Product pages that are not for sale answer 404
    A product page exists for products that are published, active and available in the current
    store; variants inherit the active flag of their parent. Everything else is not found, through the
    slug and through the legacy link.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a store "Germany" with country "Austria" and currency "EUR"

    Scenario Outline: The page of a product answers <status> when <case>
        Given the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "<store>"
        And <fixture>
        When I open the product in the storefront <link>
        Then the storefront should answer with status <status>

        Examples:
            | case                                                | store   | fixture                      | link                    | status |
            | it is for sale                                      | Austria | the product is published     | through its slug        | 200    |
            | it is for sale (legacy link)                        | Austria | the product is published     | through its legacy link | 200    |
            | it is not published                                 | Austria | the product is not published | through its slug        | 404    |
            | it is not published (legacy link)                   | Austria | the product is not published | through its legacy link | 404    |
            | it is not active                                    | Austria | the product is not active    | through its slug        | 404    |
            | it is not active (legacy link)                      | Austria | the product is not active    | through its legacy link | 404    |
            | it is only available in another store               | Germany | the product is published     | through its slug        | 404    |
            | it is only available in another store (legacy link) | Germany | the product is published     | through its legacy link | 404    |

    Scenario: A product of another store is found in that store
        Given the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Germany"
        When I change my current store to "Germany"
        And I open the product in the storefront
        Then the storefront should answer with status 200
        And the product page should show the product "T-Shirt"
        When I change my current store to "Austria"
        And I open the product in the storefront
        Then the storefront should answer with status 404

    Scenario: Unknown products answer 404
        Given the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        When I open the storefront path "/en/t-shirt-that-does-not-exist"
        Then the storefront should answer with status 404
        When I open the storefront path "/en/shop/t-shirt~p999999"
        Then the storefront should answer with status 404

    Scenario: The legacy link of something that is not a product answers 404
        Given the site has a category "Shirts"
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        When I open the storefront route "coreshop_product_detail" with "name=shirts&product={category:Shirts}"
        Then the storefront should answer with status 404

    Scenario Outline: The page of a variant answers <status> when <case>
        Given the site has a attribute group "Color"
        And the site has a color attribute "red" with hex code "#FF0000" in attribute group
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        And the product is allowed attribute group "Color"
        And the product has a variant "T-Shirt red"
        And the variant uses attribute color "red"
        And the variant is published
        And <fixture>
        When I open the variant in the storefront
        Then the storefront should answer with status <status>

        Examples:
            | case                          | fixture                            | status |
            | it is for sale                | the variant is published           | 200    |
            | it is not published           | the variant is not published       | 404    |
            | its parent is not active      | the product "T-Shirt" is not active | 404   |
