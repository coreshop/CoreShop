@ui @notification
Feature: The mails of the installation as the customer gets them
  In order to know what happened to my account and my orders
  As a customer
  I get the mails the notification rules of the installation send, in the language I used the shop in

  # The mail documents (/<language>/shop/email/...) and the notification rules (notification-rules.json) of
  # coreshop:install. The rules run in a messenger handler (transport coreshop_notification, a worker in production);
  # the mail steps handle the queued notifications in the Behat process like the worker would, and check the mails
  # the Symfony mailer got (testing kit, MailContext).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the country "Austria" is called "Österreich" in "de"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the carrier "Post" is called "Post" in "de"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has the mail documents and notification rules of the installation

  Scenario: Registering sends the registration mail, nothing else
    When I open the storefront route "coreshop_register"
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
      | address.street            | Freiung          |
      | address.number            | 9-11             |
      | address.postcode          | 4600             |
      | address.city              | Wels             |
      | address.country           | Austria          |
      | termsAccepted             | true             |
    And I submit the storefront form "customer"
    Then I should be on the storefront route "coreshop_customer_profile"
    And the mails should be:
      | to               | from             | subject                |
      | john@example.com | shop@example.com | Registration completed |
    And the mail to "john@example.com" should contain "Hi John Doe, thanks for registering to our shop."

  Scenario: Registering in the German shop sends the German registration mail
    When I open the storefront path "/de/shop/register"
    And I fill in the storefront form "customer" with:
      | gender                    | Weiblich         |
      | firstname                 | Jane             |
      | lastname                  | Doe              |
      | email.first               | jane@example.com |
      | email.second              | jane@example.com |
      | user.plainPassword.first  | secret123        |
      | user.plainPassword.second | secret123        |
      | address.firstname         | Jane             |
      | address.lastname          | Doe              |
      | address.street            | Freiung          |
      | address.number            | 9-11             |
      | address.postcode          | 4600             |
      | address.city              | Wels             |
      | address.country           | Österreich       |
      | termsAccepted             | true             |
    And I submit the storefront form "customer"
    Then I should be on the storefront path "/de/shop/customer/profile"
    And the stored customer "jane@example.com" should have:
      | localeCode | de |
    And the mails should be:
      | to               | subject                                 |
      | jane@example.com | Registrierung erfolgreich abgeschlossen |
    And the mail to "jane@example.com" should contain "Hallo Jane Doe, vielen Dank für die Registrierung in unserem Shop."

  Scenario: Subscribing to the newsletter sends the confirmation mail, its link confirms and sends the confirmed mail
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And I am logged in as "john@example.com"
    When I open the storefront route "coreshop_customer_settings"
    And I fill in "newsletterActive" of the storefront form "coreshop" with "true"
    And I submit the storefront form "coreshop"
    Then the mails should be:
      | to               | subject            |
      | john@example.com | Confirm Newsletter |
    And the mail to "john@example.com" should contain "please click on the link to confirm your newsletter subscription"
    When I follow the link "/confirm-newsletter?token=" of the mail to "john@example.com"
    Then I should be on the storefront route "coreshop_customer_confirm_newsletter"
    And the stored customer "john@example.com" should have:
      | newsletterConfirmed | true |
    And the mails should be:
      | to               | subject                           |
      | john@example.com | Confirm Newsletter                |
      | john@example.com | Newsletter subscription confirmed |
    And the mail "Newsletter subscription confirmed" to "john@example.com" should contain "Hi John Doe your newsletter subscription is now confirmed."

  Scenario: Requesting a new password sends the mail with the link, the link sets a new password
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    When I open the storefront route "coreshop_customer_password_reset_request"
    And I fill in "email" of the storefront form "coreshop" with "john@example.com"
    And I submit the storefront form "coreshop"
    Then the mails should be:
      | to               | subject        |
      | john@example.com | Reset Password |
    And the mail to "john@example.com" should contain "Hi John Doe please click on the link to reset your password:"
    When I follow the link "/password-reset?token=" of the mail to "john@example.com"
    Then I should be on the storefront route "coreshop_customer_password_reset"
    When I fill in the storefront form "coreshop" with:
      | password.first  | n3w-secret |
      | password.second | n3w-secret |
    And I submit the storefront form "coreshop"
    Then the stored user "john@example.com" should have the password "n3w-secret"
    And 1 mail should have been sent

  Scenario: A password reset for an unknown address sends no mail
    When I open the storefront route "coreshop_customer_password_reset_request"
    And I fill in "email" of the storefront form "coreshop" with "nobody@example.com"
    And I submit the storefront form "coreshop"
    Then I should see the success message "An email has been sent to you with further instructions."
    And no mail should have been sent

  Scenario: Placing an order sends the order confirmation, nothing else
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then I should see the thank-you page of the order "1"
    And the mails should be:
      | to               | from             | subject              |
      | john@example.com | shop@example.com | Order Confirmation 1 |
    And the mail to "john@example.com" should contain "Hi John Doe, your order with the reference 1 has been received by us."

  Scenario: An order placed in the German shop is confirmed in German
    Given the site has a customer "jane@example.com" with password "secret" and name "Jane" "Doe"
    And the customer "jane@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "jane@example.com"
    And I add product "T-Shirt" to the cart
    When I open the storefront path "/de/shop/cart"
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    Then I should see the thank-you page of the order "1"
    And the stored order of "jane@example.com" should have these values:
      | localeCode | de |
    And the mails should be:
      | to               | subject                  |
      | jane@example.com | Bestellbestätigung 1     |
    And the mail to "jane@example.com" should contain "Hallo Jane Doe, Ihre Bestellung mit der Nummer 1 ist bei uns eingegangen."

  Scenario: Shipping the order sends the shipping mail
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    And the shop receives the payment of the order of "john@example.com"
    When the shop ships the order of "john@example.com"
    Then the stored order of "john@example.com" should have these values:
      | paymentState  | paid    |
      | shippingState | shipped |
    And the mails should be:
      | to               | subject                        |
      | john@example.com | Order Confirmation 1           |
      | john@example.com | Your order has been shipped 1  |
    And the mail "Your order has been shipped 1" to "john@example.com" should contain "Hi John Doe, your order 1 has been shipped."

  Scenario: A comment on the order is mailed only when the shop chooses to
    Given the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    When the shop comments "Internal note" on the order of "john@example.com"
    And the shop comments "Your parcel leaves tomorrow" on the order of "john@example.com" and mails the comment to the customer
    Then the mails should be:
      | to               | subject                |
      | john@example.com | Order Confirmation 1   |
      | john@example.com | Notes on your order 1  |
    And the mail "Notes on your order 1" to "john@example.com" should contain "Notes on your order: Your parcel leaves tomorrow"
    And the mail "Notes on your order 1" to "john@example.com" should not contain "Internal note"
