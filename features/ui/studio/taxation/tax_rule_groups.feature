@ui_studio @taxation
Feature: Managing tax rule groups in Pimcore Studio
    In order to tax products differently per country
    As an administrator
    I want to create tax rule groups and maintain their rules in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the site has a currency "Euro" with iso "EUR"
        And the site has a country "Germany" with currency "EUR"
        And the site has a tax rate "VAT 20" with "20%" rate
        And the site has a tax rate "VAT 19" with "19%" rate
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a tax rule group
        When I open the CoreShop tax rule groups panel
        And I create "Standard" in the CoreShop tax rule groups panel
        Then the CoreShop tax rule groups panel should have "Standard" opened
        And the CoreShop tax rule groups panel should list "Standard"
        And the "name" field should be "Standard"
        And the "taxRules" field should have 0 rows
        And there should be a tax rule group "Standard" with "0" rules

    Scenario: A tax rule group needs a name
        When I open the CoreShop tax rule groups panel
        And I try to create an entry without a name in the CoreShop tax rule groups panel
        Then the dialog should tell me "Name is required"

    Scenario: Seeing the rules of an existing tax rule group
        Given the site has a tax rule group "Standard"
        And the tax rule group "Standard" has a tax rule for country "Austria" with tax rate "VAT 20"
        When I open the CoreShop tax rule groups panel
        And I open "Standard" in the CoreShop tax rule groups panel
        Then the "name" field should be "Standard"
        And the "taxRules" field should have 1 row
        And the "taxRules[1].taxRate" field should be "VAT 20"
        And the "taxRules[1].country" field should be "Austria"
        And the "taxRules[1].behavior" field should be "This Tax only"

    Scenario: Adding tax rules to a tax rule group
        Given the site has a tax rule group "Standard"
        When I open the CoreShop tax rule groups panel
        And I open "Standard" in the CoreShop tax rule groups panel
        And I switch on the "active" field
        And I add a row to the "taxRules" field
        And I select "VAT 20" in the "taxRules[1].taxRate" field
        And I select "This Tax only" in the "taxRules[1].behavior" field
        And I select "Austria" in the "taxRules[1].country" field
        And I add a row to the "taxRules" field
        And I select "VAT 19" in the "taxRules[2].taxRate" field
        And I select "Combine" in the "taxRules[2].behavior" field
        And I select "Germany" in the "taxRules[2].country" field
        And I save the opened entry
        And I reload the opened entry
        Then the "active" field should be switched on
        And the "taxRules" field should have 2 rows
        And the "taxRules[1].taxRate" field should be "VAT 20"
        And the "taxRules[1].country" field should be "Austria"
        And the "taxRules[2].taxRate" field should be "VAT 19"
        And the "taxRules[2].behavior" field should be "Combine"
        And the "taxRules[2].country" field should be "Germany"
        And there should be a tax rule group "Standard" with "2" rules
        And the stored tax rule group "Standard" should have:
            | active                   | true    |
            | taxRules[0].taxRate.rate | 20      |
            | taxRules[0].country.name | Austria |
            | taxRules[0].behavior     | 0       |
            | taxRules[1].taxRate.rate | 19      |
            | taxRules[1].country.name | Germany |
            | taxRules[1].behavior     | 1       |

    Scenario: Removing a tax rule from a tax rule group
        Given the site has a tax rule group "Standard"
        And the tax rule group "Standard" has a tax rule for country "Austria" with tax rate "VAT 20"
        And the tax rule group "Standard" has a tax rule for country "Germany" with tax rate "VAT 19"
        When I open the CoreShop tax rule groups panel
        And I open "Standard" in the CoreShop tax rule groups panel
        Then the "taxRules" field should have 2 rows
        When I remove row 1 from the "taxRules" field
        And I save the opened entry
        And I reload the opened entry
        Then the "taxRules" field should have 1 row
        And the "taxRules[1].country" field should be "Germany"
        And there should be a tax rule group "Standard" with "1" rule

    Scenario: Deleting a tax rule group
        Given the site has a tax rule group "Standard"
        And the site has a tax rule group "Reduced"
        When I open the CoreShop tax rule groups panel
        And I delete "Standard" in the CoreShop tax rule groups panel
        Then the CoreShop tax rule groups panel should not list "Standard"
        And the CoreShop tax rule groups panel should list "Reduced"
        And there should be no stored tax rule group "Standard"
        And there should be a stored tax rule group "Reduced"
