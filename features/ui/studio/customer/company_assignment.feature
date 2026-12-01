@ui_studio @customer_company
Feature: Assigning customers to companies in Pimcore Studio
    In order to serve business customers
    As an administrator
    I want to turn a customer into a member of a new or an existing company

    Background:
        Given the site operates on a store in "Austria"
        And the site operates on locale "en"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Assigning a customer to a new company
        When I open "CoreShop > Customer > Assign Customer to new Company" in the main navigation
        And I pick "/john-example.com" in the element selector
        Then the company assignment should be ready
        When I set the "newCompanyName" field to "Doe Industries"
        And I select "Move Addresses to company object" in the "addressAssignmentType" field
        And I select "Own & Company" in the "addressAccessType" field
        And I submit the company assignment
        Then the company assignment should have succeeded
        And there should be a stored company "Doe Industries"
        And the stored customer "john@example.com" should have:
            | company.name      | Doe Industries  |
            | addressAccessType | own_and_company |

    Scenario: A new company with the name of an existing one is reported as a possible duplicate
        Given the site has a company "Doe Industries"
        When I open "CoreShop > Customer > Assign Customer to new Company" in the main navigation
        And I pick "/john-example.com" in the element selector
        And I set the "newCompanyName" field to "Doe Industries"
        Then the company assignment should warn about the possible duplicates "Doe Industries"

    Scenario: Assigning a customer to an existing company
        Given the site has a company "ACME"
        When I open "CoreShop > Customer > Assign Customer to existing Company" in the main navigation
        And I pick "/john-example.com" in the element selector
        And I pick "/acme" in the element selector
        Then the company assignment should be ready
        When I select "Retain addresses at customer" in the "addressAssignmentType" field
        And I select "Own Only" in the "addressAccessType" field
        And I submit the company assignment
        Then the company assignment should have succeeded
        And the stored customer "john@example.com" should have:
            | company.name      | ACME     |
            | addressAccessType | own_only |

    Scenario: A customer that belongs to a company cannot be assigned again
        Given the site has a company "ACME"
        And the customer "john@example.com" belongs to the company
        And the site has a company "Other Corp"
        When I open "CoreShop > Customer > Assign Customer to existing Company" in the main navigation
        And I pick "/john-example.com" in the element selector
        And I pick "/other-corp" in the element selector
        Then the company assignment should say that the customer cannot be assigned
        And the stored customer "john@example.com" should have:
            | company.name | ACME |
