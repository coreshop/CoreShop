@ui @account
Feature: Only the customer changes the account, only with the pages of the shop
  In order to keep my account safe
  As a customer
  I want links and forms of other sites to change nothing and other customers to reach nothing of mine by its id

  # Data-changing account actions are POST forms with a CSRF token: deleting an address (coreshop_customer_address_delete,
  # POST only since 2026.4, token "coreshop_customer_address_delete"), the address form (CSRF since 2026.4), the
  # personal information and the password forms (profile.feature), logging out (login_and_logout.feature).
  # Id-based routes check the owner: an address of another customer cannot be opened, changed or deleted, an order
  # of another customer is not shown (the order history instead), a quote of another customer neither (quotes.feature).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Roe"
    And the customer "jane@example.com" has an address with country "Austria", "1010", "Wien", "Ring", "1"
    And there is an order of customer "jane@example.com" with the product "T-Shirt"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address has these values:
      | firstname | John |
      | lastname  | Doe  |
    And I am logged in as "john@example.com"
    And I opened the storefront route "coreshop_customer_addresses"

  # Requires 2027.1 (BC break, see branch 2027.x): deleting an address is a POST form with a CSRF token, the address form is CSRF protected
  @wip
  Scenario: A link to delete an address is not allowed
    When I send a GET request to the storefront route "coreshop_customer_address_delete" with "address={address_of:john@example.com:Freiung}"
    Then the storefront should have answered the request with status 405
    And the stored customer "john@example.com" should have the addresses:
      | street  |
      | Freiung |

  # Requires 2027.1 (BC break, see branch 2027.x): deleting an address is a POST form with a CSRF token, the address form is CSRF protected
  @wip
  Scenario Outline: Deleting an address without the token of the page changes nothing
    When I send a POST request to the storefront route "coreshop_customer_address_delete" with "address={address_of:john@example.com:Freiung}" and the form data "<form data>"
    Then the storefront should have redirected the request to the storefront route "coreshop_customer_addresses"
    And the stored customer "john@example.com" should have the addresses:
      | street  |
      | Freiung |

    Examples:
      | form data                           |
      |                                     |
      | _token=wrong                        |

  Scenario: An address of another customer cannot be deleted, not even with a valid token
    When I send a POST request to the storefront route "coreshop_customer_address_delete" with "address={address_of:jane@example.com:Ring}" and the form data "_token={csrf_token:coreshop_customer_address_delete}"
    Then the storefront should have redirected the request to the storefront route "coreshop_customer_addresses"
    And the stored customer "jane@example.com" should have the addresses:
      | street |
      | Ring   |

  Scenario: An address of another customer cannot be opened
    When I open the storefront route "coreshop_customer_address_edit" with "name=Ring&address={address_of:jane@example.com:Ring}"
    Then I should be on the storefront route "coreshop_customer_addresses"
    And my address book should list:
      | street  |
      | Freiung |

  Scenario: An address of another customer cannot be changed by posting its form
    Given I opened the storefront route "coreshop_customer_address_edit" with "name=Freiung&address={address_of:john@example.com:Freiung}"
    When I send a POST request to the storefront route "coreshop_customer_address_edit" with "name=Ring&address={address_of:jane@example.com:Ring}" and the form data "coreshop[firstname]=Mallory&coreshop[lastname]=Mallory&coreshop[street]=Hacked&coreshop[number]=1&coreshop[postcode]=1&coreshop[city]=X&coreshop[_token]={form_token:coreshop}"
    Then the storefront should have redirected the request to the storefront route "coreshop_customer_addresses"
    And the stored customer "jane@example.com" should have the addresses:
      | street |
      | Ring   |

  # Requires 2027.1 (BC break, see branch 2027.x): deleting an address is a POST form with a CSRF token, the address form is CSRF protected
  @wip
  Scenario: The address form needs its token
    Given I opened the storefront route "coreshop_customer_address_new"
    When I post the storefront form "coreshop" directly with "_token=wrong&firstname=Jane&lastname=Roe&street=Ring&number=1&postcode=1010&city=Wien"
    Then the stored customer "john@example.com" should have the addresses:
      | street  |
      | Freiung |

  Scenario: An address can be changed with its form
    Given I opened the storefront route "coreshop_customer_address_edit" with "name=Freiung&address={address_of:john@example.com:Freiung}"
    When I post the storefront form "coreshop" directly with "street=Stadtplatz"
    Then the stored customer "john@example.com" should have the addresses:
      | street     |
      | Stadtplatz |

  Scenario Outline: An order of another customer or an unknown order is not shown
    When I open the storefront route "coreshop_customer_order_detail" with "order=<order>"
    Then I should be on the storefront route "coreshop_customer_orders"
    And my order history should be empty

    Examples:
      | order                       |
      | {order_of:jane@example.com} |
      | 999999                      |
