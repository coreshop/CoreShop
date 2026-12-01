@ui_studio @login
Feature: Signing in to Pimcore Studio
    In order to manage my shop
    As an administrator
    I want to sign in to Pimcore Studio

    Background:
        Given there is a Pimcore Studio administrator "studio-admin" identified by "coreshop"

    Scenario: Sign in with username and password
        When I want to log in to Pimcore Studio
        And I specify the Studio username as "studio-admin"
        And I specify the Studio password as "coreshop"
        And I log in to Pimcore Studio
        Then I should be logged in to Pimcore Studio

    Scenario: Sign in with a wrong password
        When I want to log in to Pimcore Studio
        And I specify the Studio username as "studio-admin"
        And I specify the Studio password as "wrong-password"
        And I try to log in to Pimcore Studio
        Then I should not be logged in to Pimcore Studio
