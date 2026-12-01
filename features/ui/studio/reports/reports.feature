@ui_studio @reports
Feature: The CoreShop reports in Pimcore Studio
    In order to know how my shop is doing
    As an administrator
    I want to open the CoreShop reports and see every report without errors

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Opening the reports from the main navigation
        Then the main navigation should have an entry "CoreShop > Reports"

    Scenario: Opening the reports
        When I open the CoreShop reports
        Then the CoreShop reports should offer exactly these reports:
            | sales             |
            | products          |
            | categories        |
            | customers         |
            | carriers          |
            | payment providers |
            | carts             |
            | abandoned carts   |
            | vouchers          |
            | manufacturers     |
        And the report should show no errors

    Scenario Outline: A report without data says so
        When I open the CoreShop reports
        And I open the "<report>" report
        Then the report should say that there is no data
        And the report should offer the filters "<filters>"
        And the report should show no errors

        Examples:
            | report            | filters                   |
            | sales             | from, to, store, groupBy  |
            | products          | from, to, store           |
            | categories        | from, to, store           |
            | customers         | from, to                  |
            | carriers          | from, to, store           |
            | payment providers | from, to, store           |
            | carts             | from, to, store           |
            | abandoned carts   | from, to, store           |
            | vouchers          | from, to, store           |
            | manufacturers     | from, to, store           |
