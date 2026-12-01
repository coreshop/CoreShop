@ui_studio @navigation
Feature: About CoreShop in Pimcore Studio
    In order to know which CoreShop my shop runs on
    As an administrator
    I want to see the version of CoreShop

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: Seeing the version of CoreShop
        When I open "CoreShop > About CoreShop" in the main navigation
        Then the about dialog should show the version of CoreShop
        When I close the about dialog
        Then the about dialog should be closed
