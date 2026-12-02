@ui_studio @variant
Feature: Generating the variants of a product in the object editor of Pimcore Studio
    In order to sell a product in several colours and sizes
    As an administrator
    I want to generate a variant for every combination of attributes

    # The generator lists the attribute groups and attributes by the key of their object
    # ("color", "red"), sorted by key.

    Background:
        Given the site operates on a store in "Austria"
        And the site has a attribute group "Color"
        And the site has a color attribute "Red" with hex code "#FF0000" in attribute group "Color"
        And the site has a color attribute "Blue" with hex code "#0000FF" in attribute group "Color"
        And the site has a attribute group "Size"
        And the site has a value attribute "S" in attribute group "Size"
        And the site has a value attribute "M" in attribute group "Size"
        And the site has a product "Shoe" with key "shoe"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: The variant generator lists the attribute groups of the product
        Given the product "Shoe" is allowed attribute group "Color"
        And the product "Shoe" is allowed attribute group "Size"
        When I open the product "Shoe" in the object editor
        Then the object editor should offer the variant generator
        When I open the variant generator
        Then the variant generator should list the attribute groups "color, size"
        And the variant generator should list the attributes "blue, red, m, s"
        And it should not be possible to generate the variants

    Scenario: Generating a variant for every combination of the chosen attributes
        Given the product "Shoe" is allowed attribute group "Color"
        And the product "Shoe" is allowed attribute group "Size"
        When I open the product "Shoe" in the object editor
        And I open the variant generator
        And I choose the attributes "red, blue, s, m" in the variant generator
        Then it should be possible to generate the variants
        When I generate the variants
        Then the product "Shoe" should have 4 variants
        And the "variants" tab of the object editor should list 4 objects
        And the stored product "Shoe" should have variants for the attributes:
            | Red, S  |
            | Red, M  |
            | Blue, S |
            | Blue, M |

    Scenario: Generating variants for some of the attributes
        Given the product "Shoe" is allowed attribute group "Color"
        And the product "Shoe" is allowed attribute group "Size"
        When I open the product "Shoe" in the object editor
        And I open the variant generator
        And I choose the attributes "red, s, m" in the variant generator
        And I generate the variants
        Then the product "Shoe" should have 2 variants
        And the "variants" tab of the object editor should list 2 objects
        And the stored product "Shoe" should have variants for the attributes:
            | Red, S |
            | Red, M |

    Scenario: Every attribute group needs an attribute
        Given the product "Shoe" is allowed attribute group "Color"
        And the product "Shoe" is allowed attribute group "Size"
        When I open the product "Shoe" in the object editor
        And I open the variant generator
        And I choose the attributes "red" in the variant generator
        Then the variant generator should ask for an attribute of every group
        And it should not be possible to generate the variants
        When I close the variant generator
        Then the product "Shoe" should have 0 variants

    Scenario: A product with one attribute group gets one variant per attribute
        Given the product "Shoe" is allowed attribute group "Size"
        When I open the product "Shoe" in the object editor
        And I open the variant generator
        Then the variant generator should list the attribute groups "size"
        When I choose the attributes "s, m" in the variant generator
        And I generate the variants
        Then the product "Shoe" should have 2 variants
        And the "variants" tab of the object editor should list 2 objects
        And the stored product "Shoe" should have variants for the attributes:
            | S |
            | M |

    Scenario: A product without attribute groups has nothing to generate
        When I open the product "Shoe" in the object editor
        And I open the variant generator
        Then the variant generator should say that the product has no attributes
        And it should not be possible to generate the variants

    Scenario: The variant generator is only offered for products
        Given the site has a category "Shoes"
        When I open the category "Shoes" in the object editor
        Then the object editor should not offer the variant generator

    Scenario: The variant generator is not offered for a variant
        Given the product "Shoe" has a variant "Red Shoe"
        When I open the variant "Red Shoe" in the object editor
        Then the object editor should not offer the variant generator
