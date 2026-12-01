@ui_studio @customer
Feature: Managing customer groups in Pimcore Studio
    In order to treat groups of customers differently
    As an administrator
    I want to see my customer groups in Pimcore Studio

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: The panel says when there is no customer group folder yet
        When I open the CoreShop customer groups panel
        Then the CoreShop customer groups panel should say that its folder is missing

    Scenario: Seeing the customer groups
        Given the site has a customer-group "VIP" in the folder "coreshop/customer_groups"
        And the site has a customer-group "Wholesale" in the folder "coreshop/customer_groups"
        When I open the CoreShop customer groups panel
        Then the CoreShop customer groups panel should list the object "VIP"
        And the CoreShop customer groups panel should list the object "Wholesale"
