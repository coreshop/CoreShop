@ui_studio @customer
Feature: Seeing the customers in Pimcore Studio
    In order to find my customers
    As an administrator
    I want to see the customers of the customer folder

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: The panel says when there is no customer folder yet
        When I open the CoreShop customers panel
        Then the CoreShop customers panel should say that its folder is missing

    Scenario: Seeing the customers
        Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" is in the folder "coreshop/customers"
        And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
        And the customer "jane@example.com" is in the folder "coreshop/customers"
        When I open the CoreShop customers panel
        Then the CoreShop customers panel should list the object "john-example.com"
        And the CoreShop customers panel should list the object "jane-example.com"
