@ui_studio @product
Feature: Managing product units in Pimcore Studio
    In order to sell products by piece, box or pallet
    As an administrator
    I want to create, edit and delete product units in Pimcore Studio

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a product unit
        When I open the CoreShop product units panel
        And I create "Piece" in the CoreShop product units panel
        Then the CoreShop product units panel should have "Piece" opened
        And the CoreShop product units panel should list "Piece"
        And the "name" field should be "Piece"
        And there should be a unit "Piece"

    Scenario: A product unit needs a name
        When I open the CoreShop product units panel
        And I try to create an entry without a name in the CoreShop product units panel
        Then the dialog should tell me "Name is required"

    Scenario: Seeing the data of an existing product unit
        Given the site has a product-unit "Piece"
        When I open the CoreShop product units panel
        And I open "Piece" in the CoreShop product units panel
        Then the "name" field should be "Piece"
        And the "fullLabel" field should be "Piece"
        And the "fullPluralLabel" field should be "Piece"
        And the "shortLabel" field should be "Piece"
        And the "shortPluralLabel" field should be "Piece"

    Scenario: Editing the labels of a product unit
        Given the site has a product-unit "Piece"
        When I open the CoreShop product units panel
        And I open "Piece" in the CoreShop product units panel
        And I set the "fullLabel" field to "Piece"
        And I set the "fullPluralLabel" field to "Pieces"
        And I set the "shortLabel" field to "pc"
        And I set the "shortPluralLabel" field to "pcs"
        And I save the opened entry
        And I reload the opened entry
        Then the "fullLabel" field should be "Piece"
        And the "fullPluralLabel" field should be "Pieces"
        And the "shortLabel" field should be "pc"
        And the "shortPluralLabel" field should be "pcs"
        And the stored product unit "Piece" should have:
            | translations[en].fullLabel        | Piece  |
            | translations[en].fullPluralLabel  | Pieces |
            | translations[en].shortLabel       | pc     |
            | translations[en].shortPluralLabel | pcs    |

    Scenario: Translating the labels of a product unit
        Given the site has a product-unit "Piece"
        When I open the CoreShop product units panel
        And I open "Piece" in the CoreShop product units panel
        And I switch the editing language to "de"
        Then the "fullLabel" field should be empty
        When I set the "fullLabel" field to "Stück"
        And I set the "fullPluralLabel" field to "Stücke"
        And I set the "shortLabel" field to "Stk"
        And I set the "shortPluralLabel" field to "Stk"
        And I save the opened entry
        And I reload the opened entry
        Then the "fullLabel" field should be "Stück"
        When I switch the editing language to "en"
        Then the "fullLabel" field should be "Piece"
        And the stored product unit "Piece" should have:
            | translations[en].fullLabel       | Piece  |
            | translations[de].fullLabel       | Stück  |
            | translations[de].fullPluralLabel | Stücke |
            | translations[de].shortLabel      | Stk    |

    Scenario: Renaming a product unit
        Given the site has a product-unit "Piece"
        When I open the CoreShop product units panel
        And I open "Piece" in the CoreShop product units panel
        And I set the "name" field to "Item"
        And I save the opened entry
        Then the CoreShop product units panel should list "Item"
        And the CoreShop product units panel should not list "Piece"
        And there should be a stored product unit "Item"
        And there should be no stored product unit "Piece"

    Scenario: Deleting a product unit
        Given the site has a product-unit "Piece"
        And the site has a product-unit "Box"
        When I open the CoreShop product units panel
        And I delete "Piece" in the CoreShop product units panel
        Then the CoreShop product units panel should not list "Piece"
        And the CoreShop product units panel should list "Box"
        And there should be no stored product unit "Piece"
        And there should be a stored product unit "Box"
