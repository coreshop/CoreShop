@ui @checkout
Feature: The customer step: logging in or checking out as a guest
  In order to check out
  As a visitor
  I log in on the customer step or, if the shop allows it, I check out as a guest

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I add product "T-Shirt" to the cart

  Scenario: A visitor logs in on the customer step and goes on with the cart to the address step
    When I open the checkout step "customer"
    Then I should be on the checkout step "customer"
    And the storefront page should show "login-form"
    When I fill in the storefront form "" with:
      | _username | john@example.com |
      | _password | secret           |
    And I submit the storefront form ""
    Then I should be on the checkout step "address"
    And the stored cart of "john@example.com" should have the items:
      | product | quantity |
      | T-Shirt | 1        |

  Scenario: A wrong password keeps the visitor on the customer step
    When I open the checkout step "customer"
    And I fill in the storefront form "" with:
      | _username | john@example.com |
      | _password | wrong            |
    And I submit the storefront form ""
    Then I should be on the checkout step "customer"
    And I should see the error message "Invalid credentials."
    And there should be 0 stored carts of "john@example.com"

  Scenario: Without guest checkout the customer step offers only the login
    When I open the checkout step "customer"
    Then the storefront page should show "login-form"
    And the storefront page should not show "guest-button"

  Scenario: A guest enters an address, checks out and gets an order with that address
    Given configuration guest checkout is enabled
    When I open the checkout step "customer"
    And I fill in the storefront form "guest" with:
      | firstname         | Max               |
      | lastname          | Mustermann        |
      | email.first       | max@example.com   |
      | email.second      | max@example.com   |
      | address.firstname | Max               |
      | address.lastname  | Mustermann        |
      | address.street    | Hauptplatz        |
      | address.number    | 1                 |
      | address.postcode  | 4020              |
      | address.city      | Linz              |
      | address.country   | Austria           |
      | termsAccepted     | true              |
    And I submit the storefront form "guest"
    Then I should be on the checkout step "address"
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then I should see the thank-you page of the order "1"
    And the page should show the invoice address "Max Mustermann / Hauptplatz / 4020 / Austria"
    And the latest stored order should have these values:
      | customer.email          | max@example.com |
      | customer.user           |                 |
      | invoiceAddress.street   | Hauptplatz      |
      | invoiceAddress.city     | Linz            |
      | shippingAddress.street  | Hauptplatz      |
      | orderState              | confirmed       |
      | total                   | 11000           |

  Scenario: A guest ships to another address than the invoice address
    Given configuration guest checkout is enabled
    When I open the checkout step "customer"
    And I fill in the storefront form "guest" with:
      | firstname         | Max               |
      | lastname          | Mustermann        |
      | email.first       | max@example.com   |
      | email.second      | max@example.com   |
      | address.firstname | Max               |
      | address.lastname  | Mustermann        |
      | address.street    | Hauptplatz        |
      | address.number    | 1                 |
      | address.postcode  | 4020              |
      | address.city      | Linz              |
      | address.country   | Austria           |
      | termsAccepted     | true              |
    And I submit the storefront form "guest"
    Then the address step should hide the shipping address
    When I want the order shipped to another address
    Then the address step should show the shipping address
    When I fill in the storefront form "coreshop" with:
      | shippingAddress.firstname | Erika      |
      | shippingAddress.lastname  | Mustermann |
      | shippingAddress.street    | Ringstraße |
      | shippingAddress.number    | 5          |
      | shippingAddress.postcode  | 1010       |
      | shippingAddress.city      | Wien       |
      | shippingAddress.country   | Austria    |
    And I submit the address step
    Then I should be on the checkout step "shipping"
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the invoice address "Max Mustermann / Hauptplatz / 4020 / Austria"
    And the page should show the shipping address "Erika Mustermann / Ringstraße / 1010 / Austria"
    When I accept the checkout terms of service
    And I submit the order
    Then the latest stored order should have these values:
      | invoiceAddress.street   | Hauptplatz |
      | shippingAddress.street  | Ringstraße |
      | shippingAddress.city    | Wien       |

  Scenario: A guest has to accept the terms
    Given configuration guest checkout is enabled
    When I open the checkout step "customer"
    And I fill in the storefront form "guest" with:
      | firstname         | Max             |
      | lastname          | Mustermann      |
      | email.first       | max@example.com |
      | email.second      | max@example.com |
      | address.firstname | Max             |
      | address.lastname  | Mustermann      |
      | address.street    | Hauptplatz      |
      | address.number    | 1               |
      | address.postcode  | 4020            |
      | address.city      | Linz            |
      | address.country   | Austria         |
      | termsAccepted     | false           |
    And I submit the storefront form "guest"
    Then I should be on the checkout step "customer"
    And the field "termsAccepted" of the storefront form "guest" should show the error "This value should be true."
    And there should be no stored customer "max@example.com"

  # Requires 2027.1 (BC break, see branch 2027.x): the guest form rejects the email of a registered customer
  @wip
  Scenario: The email of a registered customer cannot be used as a guest
    Given configuration guest checkout is enabled
    When I open the checkout step "customer"
    And I fill in the storefront form "guest" with:
      | firstname         | John             |
      | lastname          | Doe              |
      | email.first       | john@example.com |
      | email.second      | john@example.com |
      | address.firstname | John             |
      | address.lastname  | Doe              |
      | address.street    | Hauptplatz       |
      | address.number    | 1                |
      | address.postcode  | 4020             |
      | address.city      | Linz             |
      | address.country   | Austria          |
      | termsAccepted     | true             |
    And I submit the storefront form "guest"
    Then I should be on the checkout step "customer"
    And the storefront form "guest" should show the error "/^This email is already registered\. Please login/"
    And the stored customer "john@example.com" should have:
      | firstname | John |

  Scenario: A returning guest checks out with the same email and keeps one guest customer
    Given configuration guest checkout is enabled
    And the site has a guest "max@example.com"
    When I open the checkout step "customer"
    And I fill in the storefront form "guest" with:
      | firstname         | Max             |
      | lastname          | Mustermann      |
      | email.first       | max@example.com |
      | email.second      | max@example.com |
      | address.firstname | Max             |
      | address.lastname  | Mustermann      |
      | address.street    | Hauptplatz      |
      | address.number    | 1               |
      | address.postcode  | 4020            |
      | address.city      | Linz            |
      | address.country   | Austria         |
      | termsAccepted     | true            |
    And I submit the storefront form "guest"
    Then I should be on the checkout step "address"
    And the stored customer "max@example.com" should have:
      | firstname | Max        |
      | lastname  | Mustermann |

  Scenario: Missing guest data is shown at the fields
    Given configuration guest checkout is enabled
    When I open the checkout step "customer"
    And I fill in the storefront form "guest" with:
      | email.first   | max@example.com |
      | email.second  | max@example.com |
      | termsAccepted | true            |
    And I submit the storefront form "guest"
    Then I should be on the checkout step "customer"
    And the field "firstname" of the storefront form "guest" should show the error "This value should not be blank."
    And the field "address.street" of the storefront form "guest" should show the error "This value should not be blank."
