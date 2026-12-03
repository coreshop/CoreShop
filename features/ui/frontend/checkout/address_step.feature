@ui @checkout
Feature: The address step of a customer
  In order to get my order and its invoice where I want them
  As a customer
  I choose an invoice address and a shipping address from my address book or add one on the way

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"

  Scenario: Shipping to another address of the address book
    Given the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the customer "john@example.com" has an address with country "Austria", "4020", "Linz", "Hauptplatz", "1"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I open the checkout step "address"
    And I choose the invoice address "Freiung"
    Then the address step should hide the shipping address
    And the address step should not offer adding a shipping address
    And the page should show the invoice address "Freiung / 4600 / Austria"
    When I want the order shipped to another address
    Then the address step should show the shipping address
    And the address step should offer adding a shipping address
    When I choose the shipping address "Hauptplatz"
    Then the page should show the shipping address "Hauptplatz / 4020 / Austria"
    When I submit the address step
    Then I should be on the checkout step "shipping"
    And the stored cart of "john@example.com" should have these values:
      | invoiceAddress.street  | Freiung    |
      | shippingAddress.street | Hauptplatz |
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the invoice address "Freiung / 4600 / Austria"
    And the page should show the shipping address "Hauptplatz / 4020 / Austria"
    And the stored order of "john@example.com" should have these values:
      | invoiceAddress.street  | Freiung    |
      | shippingAddress.street | Hauptplatz |

  Scenario: The invoice address is the shipping address unless I choose another one
    Given the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the customer "john@example.com" has an address with country "Austria", "4020", "Linz", "Hauptplatz", "1"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I open the checkout step "address"
    And I choose the invoice address "Hauptplatz"
    And I submit the address step
    Then the stored cart of "john@example.com" should have these values:
      | invoiceAddress.street  | Hauptplatz |
      | shippingAddress.street | Hauptplatz |

  Scenario: Without addresses the customer adds them from the address step and comes back to it
    Given the site has an address identifier "invoice"
    And the site has an address identifier "shipping"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I open the checkout step "address"
    Then the address step should say that I have no address
    When I follow the link to add an invoice address
    And I fill in the storefront form "coreshop" with:
      | firstname | John    |
      | lastname  | Doe     |
      | street    | Freiung |
      | number    | 9-11    |
      | postcode  | 4600    |
      | city      | Wels    |
      | country   | Austria |
    And I submit the storefront form "coreshop"
    Then I should be on the checkout step "address"
    # the first address of a customer is the default address for both purposes
    And the page should show the invoice address "John Doe / Freiung / 4600 / Austria"
    And the address step should hide the shipping address
    And the address step should not offer adding a shipping address
    When I want the order shipped to another address
    Then the address step should offer adding a shipping address
    When I follow the link to add a shipping address
    And I fill in the storefront form "coreshop" with:
      | firstname | Jane       |
      | lastname  | Doe        |
      | street    | Hauptplatz |
      | number    | 1          |
      | postcode  | 4020       |
      | city      | Linz       |
      | country   | Austria    |
    And I submit the storefront form "coreshop"
    Then I should be on the checkout step "address"
    When I want the order shipped to another address
    And I choose the shipping address "Hauptplatz"
    Then the page should show the shipping address "Jane Doe / Hauptplatz / 4020 / Austria"
    When I submit the address step
    Then I should be on the checkout step "shipping"
    And the stored customer "john@example.com" should have the addresses:
      | street     | identifier | default |
      | Freiung    |            | true    |
      | Hauptplatz | shipping   | false   |
    And the stored cart of "john@example.com" should have these values:
      | invoiceAddress.street  | Freiung    |
      | shippingAddress.street | Hauptplatz |

  Scenario: Every page shows an address in the format of its country
    Given the site has a country "Germany" with currency "EUR"
    And the country "Germany" is active
    And the country "Germany" is valid for store "Austria"
    And the countries "Germany" address format is "{{ firstname }} {{ lastname }}<br>{{ street }} {{ number }}<br>{{ postcode }} {{ city }}<br>{{ country.name|upper }}"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the customer "john@example.com" has an address with country "Germany", "10115", "Berlin", "Invalidenstraße", "117"
    And the address has these values:
      | firstname | Jane |
      | lastname  | Doe  |
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I open the checkout step "address"
    And I choose the invoice address "Freiung"
    And I want the order shipped to another address
    And I choose the shipping address "Invalidenstraße"
    Then the page should show the shipping address "Jane Doe / Invalidenstraße 117 / 10115 Berlin / GERMANY"
    When I submit the address step
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the invoice address "Freiung / 4600 / Austria"
    And the page should show the shipping address "Jane Doe / Invalidenstraße 117 / 10115 Berlin / GERMANY"
    When I accept the checkout terms of service
    And I submit the order
    Then the page should show the shipping address "Jane Doe / Invalidenstraße 117 / 10115 Berlin / GERMANY"
    And the stored order of "john@example.com" should have these values:
      | shippingAddress.city | Berlin |
