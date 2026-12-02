@ui @account
Feature: Personal information, password and newsletter in the account
  In order to keep my account up to date
  As a customer
  I want to change my personal data, my default address, my password and my newsletter subscription

  # Personal information: form "coreshop" (CustomerType + CustomerTypeExtension: salutation, gender, names, default
  # address, newsletter), CSRF protected. The email address cannot be changed in the storefront (allow_email is off:
  # with the email as login identifier the user would have to change too).
  # Subscribing to the newsletter starts the double opt-in (coreshop.customer.update_post): the customer gets a
  # token and the confirmation mail; its link confirms the subscription.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address is the default address of the customer "john@example.com"
    And the customer "john@example.com" has an address with country "Austria", "1010", "Wien", "Ring", "1"
    And I am logged in as "john@example.com"

  Scenario: The profile and the account menu lead to every page of the account
    When I open the storefront route "coreshop_customer_profile"
    Then the storefront page should show "customer-information"
    And the account menu should greet "Hi, John Doe"
    And the account menu should offer "Profile, Order History, Addresses, Personal Information, Change Password"
    When I open "Addresses" in the account menu
    Then I should be on the storefront route "coreshop_customer_addresses"

  Scenario: Changing the personal information
    When I open the storefront route "coreshop_customer_settings"
    And I fill in the storefront form "coreshop" with:
      | gender    | Female |
      | firstname | Jane   |
      | lastname  | Roe    |
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_profile"
    And I should see the success message "Profile has been successfully saved"
    And the account menu should greet "Hi, Jane Roe"
    And the stored customer "john@example.com" should have:
      | gender    | female |
      | firstname | Jane   |
      | lastname  | Roe    |

  Scenario: Choosing another default address
    When I open the storefront route "coreshop_customer_settings"
    Then the field "defaultAddress" of the storefront form "coreshop" should have the value "Freiung 9-11"
    And the field "defaultAddress" of the storefront form "coreshop" should offer "Freiung 9-11, Ring 1"
    When I fill in "defaultAddress" of the storefront form "coreshop" with "Ring 1"
    And I submit the storefront form "coreshop"
    Then the stored customer "john@example.com" should have:
      | defaultAddress.street | Ring |

  Scenario: A first name is required
    When I open the storefront route "coreshop_customer_settings"
    And I fill in "firstname" of the storefront form "coreshop" with ""
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_settings"
    And the field "firstname" of the storefront form "coreshop" should show the error "This value should not be blank."
    And the stored customer "john@example.com" should have:
      | firstname | John |

  Scenario: The email address cannot be changed in the storefront
    When I open the storefront route "coreshop_customer_settings"
    Then the storefront form "coreshop" should not have the field "email"

  Scenario: The personal information form needs its token
    Given I opened the storefront route "coreshop_customer_settings"
    When I post the storefront form "coreshop" directly with "_token=wrong&firstname=Mallory"
    Then the stored customer "john@example.com" should have:
      | firstname | John |

  Scenario: Subscribing to the newsletter needs the confirmation of the mail
    When I open the storefront route "coreshop_customer_settings"
    And I fill in "newsletterActive" of the storefront form "coreshop" with "true"
    And I submit the storefront form "coreshop"
    Then the stored customer "john@example.com" should have:
      | newsletterActive    | true  |
      | newsletterConfirmed | false |
    And the newsletter confirmation mail should have been sent to "john@example.com"
    When I follow the link of the newsletter confirmation mail to "john@example.com"
    Then I should see the success message "Thank you. Your e-mail address is now confirmed."
    And the stored customer "john@example.com" should have:
      | newsletterConfirmed | true |
    And the newsletter confirmed mail should have been sent to "john@example.com"

  Scenario: A confirmation link with an unknown token confirms nothing
    Given the customer "john@example.com" has to confirm the newsletter with the token "pending-token"
    When I open the storefront route "coreshop_customer_confirm_newsletter" with "token=unknown-token"
    Then I should see the error message "Error confirming your e-mail address."
    And the stored customer "john@example.com" should have:
      | newsletterConfirmed | false         |
      | newsletterToken     | pending-token |

  Scenario: A confirmation link without a token leads to the homepage
    When I open the storefront route "coreshop_customer_confirm_newsletter"
    Then I should be on the storefront route "coreshop_index"

  Scenario: Changing the password
    When I open the storefront route "coreshop_customer_change_password"
    And I fill in the storefront form "coreshop" with:
      | current_password | secret     |
      | password.first   | n3w-secret |
      | password.second  | n3w-secret |
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_profile"
    And I should see the success message "Password has been successfully changed"
    And the stored user "john@example.com" should have the password "n3w-secret"

  Scenario Outline: A wrong current password or a wrong repetition changes nothing
    When I open the storefront route "coreshop_customer_change_password"
    And I fill in the storefront form "coreshop" with:
      | current_password | <current> |
      | password.first   | n3w-secret |
      | password.second  | <repeat>  |
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_change_password"
    And the storefront form "coreshop" should show the error "<error>"
    And the stored user "john@example.com" should have the password "secret"

    Examples:
      | current | repeat     | error                                     |
      | wrong   | n3w-secret | This value should be the user's current password. |
      | secret  | other      | /match/                                   |

  # The browser refuses empty password fields; the server must too (a crafted request).
  Scenario: An empty new password is refused
    Given I opened the storefront route "coreshop_customer_change_password"
    When I post the storefront form "coreshop" directly with "current_password=secret&password.first=&password.second="
    Then the stored user "john@example.com" should have the password "secret"

  Scenario: The password form needs its token
    Given I opened the storefront route "coreshop_customer_change_password"
    When I post the storefront form "coreshop" directly with "_token=wrong&current_password=secret&password.first=n3w-secret&password.second=n3w-secret"
    Then the stored user "john@example.com" should have the password "secret"
