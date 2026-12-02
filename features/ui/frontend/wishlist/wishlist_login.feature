@ui @wishlist
Feature: The wishlist of a customer
    In order to find my wishlist on every device
    As a customer
    I want the wishlist I started as a visitor to become mine when I log in

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the site has a product "T-Shirt" priced at 1000
        And the product is active and published and available for store "Austria"

    Scenario: The wishlist of the visitor belongs to the customer after the login
        Given I start my visit with "the product in my wishlist"
        When I sign in with email "john@example.com" and password "secret"
        Then the wishlist should show the products "T-Shirt"
        And the stored wishlist of "john@example.com" should have the products "T-Shirt"

    Scenario: The customer finds the wishlist in another browser
        Given I am logged in as "john@example.com"
        And I start my visit with "the product in my wishlist"
        When I switch to the browser session "other device"
        And I browse the storefront as "john@example.com"
        Then the wishlist should show the products "T-Shirt"
        And there should be 1 stored wishlist in total
