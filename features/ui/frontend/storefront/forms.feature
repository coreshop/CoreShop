@ui @storefront
Feature: Filling in the forms of the storefront
  Any Symfony form of the storefront is filled in by its form name and the paths of its fields; validation errors
  are read per field, the result is checked in the database.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store

  Scenario: The registration form shows the error of every invalid field
    When I open the storefront route "coreshop_register"
    And I fill in the storefront form "customer" with:
      | firstname        | John                 |
      | email.first      | john@example.com     |
      | email.second     | jane@example.com     |
    And I submit the storefront form "customer"
    Then I should be on the storefront route "coreshop_register"
    And the field "lastname" of the storefront form "customer" should show the error "This value should not be blank."
    And the field "email.first" of the storefront form "customer" should show the error "The email fields must match."
    And the field "firstname" of the storefront form "customer" should show no error
    And the field "firstname" of the storefront form "customer" should have the value "John"
    And there should be no stored customer "john@example.com"

  Scenario: Registering a customer stores the customer, the user and the address
    When I open the storefront route "coreshop_register"
    Then the field "address.country" of the storefront form "customer" should offer "Austria"
    When I fill in the storefront form "customer" with:
      | firstname                 | John             |
      | lastname                  | Doe              |
      | email.first               | john@example.com |
      | email.second              | john@example.com |
      | user.plainPassword.first  | secret123        |
      | user.plainPassword.second | secret123        |
      | newsletterActive          | true             |
      | address.firstname         | John             |
      | address.lastname          | Doe              |
      | address.street            | Freiung          |
      | address.number            | 9-11             |
      | address.postcode          | 4600             |
      | address.city              | Wels             |
      | address.country           | Austria          |
      | termsAccepted             | true             |
    And I submit the storefront form "customer"
    Then I should be logged in to the storefront
    And the storefront form "customer" should not have the field "firstname"
    And the stored customer "john@example.com" should have:
      | firstname        | John |
      | lastname         | Doe  |
      | newsletterActive | true |
    And there should be a stored user "john@example.com"
    And the stored user "john@example.com" should have the password "secret123"
    And the stored user "john@example.com" should belong to the stored customer "john@example.com"
    And the stored customer "john@example.com" should have the addresses:
      | firstname | lastname | street  | number | postcode | city | country |
      | John      | Doe      | Freiung | 9-11   | 4600     | Wels | AT      |

  Scenario: Adding an address in the address book
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And I am logged in as "john@example.com"
    When I open the storefront route "coreshop_customer_address_new"
    And I fill in the storefront form "coreshop" with:
      | firstname | John       |
      | lastname  | Doe        |
      | street    | Herrengasse |
      | number    | 1          |
      | postcode  | 1010       |
      | city      | Wien       |
      | country   | Austria    |
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_addresses"
    And I should see the success message "New Address has been successfully created"
    And the storefront page should show "address-row=Herrengasse"
    And the stored customer "john@example.com" should have the addresses:
      | street      | number | postcode | city | country |
      | Herrengasse | 1      | 1010     | Wien | AT      |

  Scenario: Changing the password
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And I am logged in as "john@example.com"
    When I open the storefront route "coreshop_customer_change_password"
    And I fill in the storefront form "coreshop" with:
      | current_password | secret      |
      | password.first   | newsecret12 |
      | password.second  | newsecret12 |
    And I submit the storefront form "coreshop"
    Then I should see the success message "Password has been successfully changed"
    And the stored user "john@example.com" should have the password "newsecret12"

  Scenario: A wrong current password is reported at its field
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And I am logged in as "john@example.com"
    When I open the storefront route "coreshop_customer_change_password"
    And I fill in the storefront form "coreshop" with:
      | current_password | wrong       |
      | password.first   | newsecret12 |
      | password.second  | newsecret12 |
    And I submit the storefront form "coreshop"
    Then the field "current_password" of the storefront form "coreshop" should show the error "This value should be the user's current password."
    And the stored user "john@example.com" should have the password "secret"

  Scenario: A failed login shows an error message
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    When I open the storefront route "coreshop_login"
    And I fill in the storefront form "" with:
      | _username | john@example.com |
      | _password | wrong            |
    And I submit the storefront form ""
    Then I should be on the storefront route "coreshop_login"
    And I should see the error message "Invalid credentials."
    And I should not be logged in to the storefront
