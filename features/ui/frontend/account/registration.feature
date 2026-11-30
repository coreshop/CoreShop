@ui @account
Feature: Registering an account
  In order to buy again without entering my data every time
  As a visitor
  I want to register with my personal data and an address, be logged in right away and get back where I came from

  # The registration form "customer" (CustomerRegistrationType): customer data, email twice, password twice,
  # newsletter, one address, terms. The address becomes the default address; the login identifier is the email
  # (core_shop_customer.login_identifier: email, the default; the username variant is a compile-time setting of the
  # container and not covered by the browser scenarios). B2B fields (company assignment) are not part of the form.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And I opened the storefront route "coreshop_register"
    And I fill in the storefront form "customer" with:
      | gender                    | Male             |
      | firstname                 | John             |
      | lastname                  | Doe              |
      | email.first               | john@example.com |
      | email.second              | john@example.com |
      | user.plainPassword.first  | secret123        |
      | user.plainPassword.second | secret123        |
      | address.firstname         | John             |
      | address.lastname          | Doe              |
      | address.company           | Doe Ltd.         |
      | address.phoneNumber       | +43 7242 123     |
      | address.street            | Freiung          |
      | address.number            | 9-11             |
      | address.postcode          | 4600             |
      | address.city              | Wels             |
      | address.country           | Austria          |
      | termsAccepted             | true             |

  Scenario: Registering stores the customer, the user and the address and logs the customer in
    When I submit the storefront form "customer"
    Then I should be on the storefront route "coreshop_customer_profile"
    And I should be logged in to the storefront
    And the account menu should greet "Hi, John Doe"
    And the stored customer "john@example.com" should have:
      | firstname             | John    |
      | lastname              | Doe     |
      | gender                | male    |
      | newsletterActive      | false   |
      | localeCode            | en      |
      | defaultAddress.street | Freiung |
    And the stored customer "john@example.com" should have the addresses:
      | firstname | lastname | company  | street  | number | postcode | city | country | phoneNumber  | default |
      | John      | Doe      | Doe Ltd. | Freiung | 9-11   | 4600     | Wels | AT      | +43 7242 123 | true    |
    And the stored user "john@example.com" should have the password "secret123"
    And the stored user "john@example.com" should belong to the stored customer "john@example.com"
    And the registration mail should have been sent to "john@example.com"
    And no newsletter confirmation mail should have been sent

  Scenario: The new account can log in after logging out
    When I submit the storefront form "customer"
    And I log out of the storefront
    And I log in to the storefront as "john@example.com" with the password "secret123"
    Then I should be logged in to the storefront

  Scenario: Registering leads back to the page given as redirect target
    When I open the storefront route "coreshop_register" with "_redirect=/en/shop/cart"
    And I fill in the storefront form "customer" with:
      | firstname                 | John             |
      | lastname                  | Doe              |
      | email.first               | john@example.com |
      | email.second              | john@example.com |
      | user.plainPassword.first  | secret123        |
      | user.plainPassword.second | secret123        |
      | address.firstname         | John             |
      | address.lastname          | Doe              |
      | address.street            | Freiung          |
      | address.number            | 9-11             |
      | address.postcode          | 4600             |
      | address.city              | Wels             |
      | address.country           | Austria          |
      | termsAccepted             | true             |
    And I submit the storefront form "customer"
    Then I should be on the storefront route "coreshop_cart_summary"
    And I should be logged in to the storefront

  Scenario: Subscribing to the newsletter sends the confirmation mail, its link confirms the address
    When I fill in "newsletterActive" of the storefront form "customer" with "true"
    And I submit the storefront form "customer"
    Then the stored customer "john@example.com" should have:
      | newsletterActive    | true  |
      | newsletterConfirmed | false |
    And the newsletter confirmation mail should have been sent to "john@example.com"
    When I follow the link of the newsletter confirmation mail to "john@example.com"
    Then I should be on the storefront route "coreshop_customer_confirm_newsletter"
    And I should see the success message "Thank you. Your e-mail address is now confirmed."
    And the stored customer "john@example.com" should have:
      | newsletterActive    | true  |
      | newsletterConfirmed | true  |
      | newsletterToken     |       |
    And the newsletter confirmed mail should have been sent to "john@example.com"

  Scenario: A guest who ordered before gets the account on the same customer
    Given the site has a guest "john@example.com"
    When I submit the storefront form "customer"
    Then I should be logged in to the storefront
    And there should be 1 entries of the stored customer
    And the stored user "john@example.com" should belong to the stored customer "john@example.com"
    And the stored customer "john@example.com" should have:
      | firstname | John |

  Scenario: An email address that already has an account cannot register again
    Given the site has a customer "john@example.com" with password "other"
    When I submit the storefront form "customer"
    Then I should be on the storefront route "coreshop_register"
    And the storefront form "customer" should show the error "This email is already used."
    And I should not be logged in to the storefront
    And the stored user "john@example.com" should have the password "other"

  Scenario Outline: Wrong or missing data is refused and nothing is stored
    When I fill in the storefront form "customer" with:
      | <field> | <value> |
    And I submit the storefront form "customer"
    Then I should be on the storefront route "coreshop_register"
    And the storefront form "customer" should show the error "<error>"
    And I should not be logged in to the storefront
    And there should be no stored customer "john@example.com"

    Examples:
      | field                     | value             | error                                |
      | termsAccepted             | false             | This value should be true.           |
      | email.second              | jane@example.com  | /The email fields must match/        |
      | firstname                 |                   | This value should not be blank.      |
      | address.street            |                   | This value should not be blank.      |
      | address.postcode          |                   | This value should not be blank.      |
