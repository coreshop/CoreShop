@ui @account
Feature: The address book of the account
  In order to check out quickly
  As a customer
  I want to keep my addresses: add them for any country we deliver to, change and delete them

  # Address form "coreshop" (AddressType, CSRF protected since 2027.1): salutation, names, company, street, number,
  # postcode, city, country (active countries), state, phone. Addresses are listed by street; the edit route carries
  # the street in the URL (a street with "/" made the list fail with 500 before 2026.3.2). Deleting is a POST form
  # with a CSRF token (account_security.feature).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a country "Germany" with currency "EUR"
    And the country "Germany" is active
    And the country "Germany" is valid for store "Austria"
    And the site has a state "Bavaria" in country "Germany"
    And the site has a state "Tyrol" in country "Austria"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |
    And the address is the default address of the customer "john@example.com"
    And I am logged in as "john@example.com"

  Scenario: The address book lists the addresses of the customer
    Given the customer "john@example.com" has an address with country "Germany", "10115", "Berlin", "Invalidenstraße", "117"
    And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
    And the customer "jane@example.com" has an address with country "Austria", "1010", "Wien", "Ring", "1"
    Then my address book should list:
      | street          | number | postcode | city   | country |
      | Freiung         | 9-11   | 4600     | Wels   | Austria |
      | Invalidenstraße | 117    | 10115    | Berlin | Germany |

  # (the fixture country "Germany" has the ISO code "Ge")
  Scenario Outline: Adding an address for a country we deliver to
    When I add an address to my address book
    Then I should be on the storefront route "coreshop_customer_address_new"
    When I fill in the storefront form "coreshop" with:
      | firstname   | Jane         |
      | lastname    | Roe          |
      | company     | Roe GmbH     |
      | street      | <street>     |
      | number      | <number>     |
      | postcode    | <postcode>   |
      | city        | <city>       |
      | country     | <country>    |
      | state       | <state>      |
      | phoneNumber | +49 30 1234  |
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_addresses"
    And I should see the success message "New Address has been successfully created"
    And my address book should list:
      | street   | city   | country   |
      | Freiung  | Wels   | Austria   |
      | <street> | <city> | <country> |
    And the stored customer "john@example.com" should have the addresses:
      | firstname | lastname | company  | street   | number   | postcode   | city   | country | state   | phoneNumber | default |
      | John      | Doe      |          | Freiung  | 9-11     | 4600       | Wels   | AT      |         |             | true    |
      | Jane      | Roe      | Roe GmbH | <street> | <number> | <postcode> | <city> | <iso>   | <state> | +49 30 1234 | false   |

    Examples:
      | street          | number | postcode | city      | country | iso | state   |
      | Ringstraße      | 1      | 1010     | Wien      | Austria | AT  | Tyrol   |
      | Invalidenstraße | 117    | 10115    | Berlin    | Germany | Ge  | Bavaria |

  # DEFECT: the state select of the address form offers the states of every country (StateChoiceType with
  # "active": true, no dependency on the chosen country, no script that filters the options), and the server accepts
  # any combination: an address in Austria with the German state "Bavaria" is stored. Expected: only the states of the
  # chosen country are offered (reloaded when the country changes) and a state of another country is refused.
  # Evidence: AddressBundle/Form/Type/AddressType.php ("state" => StateChoiceType, active only), no listener on
  # "country"; FrontendBundle/Resources/assets/js has no state handling.
  @wip
  Scenario: The state select offers only the states of the chosen country
    When I add an address to my address book
    And I fill in "country" of the storefront form "coreshop" with "Germany"
    Then the field "state" of the storefront form "coreshop" should offer "Bavaria"

  Scenario: Changing an address
    When I edit the address "Freiung" in my address book
    Then I should be on the storefront route "coreshop_customer_address_edit"
    And the field "street" of the storefront form "coreshop" should have the value "Freiung"
    When I fill in the storefront form "coreshop" with:
      | street | Stadtplatz |
      | number | 1          |
    And I submit the storefront form "coreshop"
    Then I should be on the storefront route "coreshop_customer_addresses"
    And I should see the success message "Address has been successfully updated"
    And the stored customer "john@example.com" should have the addresses:
      | street     | number | postcode | city | country | state |
      | Stadtplatz | 1      | 4600     | Wels | AT      |       |

  Scenario: Deleting an address
    Given the customer "john@example.com" has an address with country "Austria", "1010", "Wien", "Ring", "1"
    When I delete the address "Ring" from my address book
    Then I should be on the storefront route "coreshop_customer_addresses"
    And I should see the success message "Address has been removed"
    And my address book should list:
      | street  |
      | Freiung |
    And the stored customer "john@example.com" should have the addresses:
      | street  | default |
      | Freiung | true    |

  Scenario: Deleting the default address leaves the customer without one
    When I delete the address "Freiung" from my address book
    Then I should see the success message "Address has been removed"
    And my address book should be empty
    And the stored customer "john@example.com" should have no addresses
    And the stored customer "john@example.com" should have:
      | defaultAddress |  |

  Scenario: A street with a slash can be listed, edited and deleted
    Given the customer "john@example.com" has an address with country "Austria", "1010", "Wien", "Hauptplatz 1/2", "3"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |
    When I open the storefront route "coreshop_customer_addresses"
    Then the storefront should answer with status 200
    And my address book should list:
      | street         | number |
      | Freiung        | 9-11   |
      | Hauptplatz 1/2 | 3      |
    When I edit the address "Hauptplatz 1/2" in my address book
    Then I should be on the storefront route "coreshop_customer_address_edit"
    When I fill in "number" of the storefront form "coreshop" with "4"
    And I submit the storefront form "coreshop"
    Then I should see the success message "Address has been successfully updated"
    And the stored customer "john@example.com" should have the addresses:
      | street         | number |
      | Freiung        | 9-11   |
      | Hauptplatz 1/2 | 4      |
    When I delete the address "Hauptplatz 1/2" from my address book
    Then the stored customer "john@example.com" should have the addresses:
      | street  |
      | Freiung |

  # The browser refuses the form while a required field is empty; the server refuses it too (a crafted request).
  Scenario Outline: An address without a required field is not stored
    Given I opened the storefront route "coreshop_customer_address_new"
    When I post the storefront form "coreshop" directly with "firstname=Jane&lastname=Roe&street=Ring&number=1&postcode=1010&city=Wien&<field>="
    Then the storefront should have answered the request with status 200
    And the stored customer "john@example.com" should have the addresses:
      | street  |
      | Freiung |

    Examples:
      | field     |
      | firstname |
      | lastname  |
      | street    |
      | postcode  |
      | city      |

  Scenario: The browser asks for the required fields of an address
    When I add an address to my address book
    Then the fields "firstname, lastname, street, number, postcode, city" of the storefront form "coreshop" should be required
    And the fields "company, phoneNumber" of the storefront form "coreshop" should not be required
