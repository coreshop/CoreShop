@ui @account
Feature: Resetting a forgotten password
  In order to get into my account again
  As a customer who forgot the password
  I want a mail with a link to set a new password, valid once and for a short time

  # The request page answers the same for unknown addresses (no user enumeration). The mail links to
  # coreshop_customer_password_reset with a random token (64 hex characters); the user stores its SHA-256 hash and
  # the time of the request. The link is valid for one hour and once. The mail is the notification of type "user"
  # (password-reset) with the parameter resetLink, which the scenarios follow like the customer would.
  # The form field of the request is named after the login identifier; with the identifier "username" the request
  # read the field "email" and failed (fixed in 2026.3.2, not covered here: the identifier is a compile-time setting).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"

  Scenario: The link of the mail sets a new password, the old one stops working
    When I open the storefront route "coreshop_customer_password_reset_request"
    And I fill in "email" of the storefront form "coreshop" with "john@example.com"
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_login"
    And I should see the success message "An email has been sent to you with further instructions."
    And the password reset mail should have been sent to "john@example.com"
    When I follow the link of the password reset mail to "john@example.com"
    Then I should be on the storefront route "coreshop_customer_password_reset"
    When I fill in the storefront form "coreshop" with:
      | password.first  | n3w-secret |
      | password.second | n3w-secret |
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_login"
    And I should see the success message "Your password has been successfully reset."
    And the stored user "john@example.com" should have the password "n3w-secret"
    And the stored user "john@example.com" should have:
      | passwordResetHash |  |
    When I log in to the storefront as "john@example.com" with the password "secret"
    Then I should not be logged in to the storefront
    When I log in to the storefront as "john@example.com" with the password "n3w-secret"
    Then I should be logged in to the storefront

  Scenario: The link of the mail works only once
    Given the user "john@example.com" requested a password reset with the token "9fbb47aed418eb366941b7e92236596f07276aacb5ec2dedb5f6782b9ac9c452"
    When I open the storefront route "coreshop_customer_password_reset" with "token={password_reset_token}"
    And I fill in the storefront form "coreshop" with:
      | password.first  | n3w-secret |
      | password.second | n3w-secret |
    And I submit the storefront form "coreshop"
    Then the stored user "john@example.com" should have the password "n3w-secret"
    When I open the storefront route "coreshop_customer_password_reset" with "token={password_reset_token}"
    Then the storefront should answer with status 404

  Scenario: An unknown address gets the same answer and no mail
    When I open the storefront route "coreshop_customer_password_reset_request"
    And I fill in "email" of the storefront form "coreshop" with "nobody@example.com"
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_login"
    And I should see the success message "An email has been sent to you with further instructions."
    And no password reset mail should have been sent

  Scenario: An empty address is refused
    When I open the storefront route "coreshop_customer_password_reset_request"
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_password_reset_request"
    And the field "email" of the storefront form "coreshop" should show the error "This value should not be blank."
    And no password reset mail should have been sent

  Scenario Outline: A link that is expired, unknown or malformed is not found
    Given the user "john@example.com" requested a password reset with the token "9fbb47aed418eb366941b7e92236596f07276aacb5ec2dedb5f6782b9ac9c452"
    And the password reset of the user "john@example.com" was requested <minutes> minutes ago
    When I open the storefront route "coreshop_customer_password_reset" with "token=<token>"
    Then the storefront should answer with status 404
    And the stored user "john@example.com" should have the password "secret"

    Examples:
      | minutes | token                                                            |
      | 61      | 9fbb47aed418eb366941b7e92236596f07276aacb5ec2dedb5f6782b9ac9c452 |
      | 5       | 0000000000000000000000000000000000000000000000000000000000000000 |
      | 5       | not-a-token                                                      |

  Scenario: A link without a token leads to the homepage
    When I open the storefront route "coreshop_customer_password_reset"
    Then I should be on the storefront route "coreshop_index"

  Scenario: The new password must be given twice
    Given the user "john@example.com" requested a password reset with the token "9fbb47aed418eb366941b7e92236596f07276aacb5ec2dedb5f6782b9ac9c452"
    When I open the storefront route "coreshop_customer_password_reset" with "token={password_reset_token}"
    And I fill in the storefront form "coreshop" with:
      | password.first  | n3w-secret |
      | password.second | other      |
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_password_reset"
    And the storefront form "coreshop" should show the error "/match/"
    And the stored user "john@example.com" should have the password "secret"

  # The browser refuses empty password fields (required); the server must refuse them too (a crafted request). Before
  # 2026.3.2 the form had no NotBlank constraint and an empty password was stored.
  Scenario: An empty new password is refused
    Given the user "john@example.com" requested a password reset with the token "9fbb47aed418eb366941b7e92236596f07276aacb5ec2dedb5f6782b9ac9c452"
    And I opened the storefront route "coreshop_customer_password_reset" with "token={password_reset_token}"
    When I post the storefront form "coreshop" directly with "password.first=&password.second="
    Then the storefront should have answered the request with status 200
    And the stored user "john@example.com" should have the password "secret"
    And the stored user "john@example.com" should have:
      | passwordResetHash | /^[0-9a-f]{64}$/ |
