@ui @ui_cache @account
Feature: Logging in and out of the storefront
  In order to reach my account
  As a customer
  I want to log in, stay logged in when I ask for it, get back to the page I wanted and log out safely

  # The account pages and the quote page send a visitor to the login page with the page as login target (query
  # parameter "target", rendered as the "_target_path" of the login form); the firewall leads back to it after the
  # login. Before 2026.3.2 they sent visitors to the homepage. The login page accepts only targets of this host
  # (login.feature: a foreign host is ignored).
  # Logging out needs the CSRF token of the logout link (logout_path() of the templates, enable_csrf of the
  # firewall's logout): a link of another site is refused with 403 and changes nothing.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And there is an order of customer "john@example.com" with the product "T-Shirt"
    And there is a quote of customer "john@example.com" with the product "T-Shirt"

  Scenario Outline: A visitor opening a page of the account logs in and gets back to that page
    When I open the storefront route "<route>" with "<parameters>"
    Then I should be on the storefront route "coreshop_login"
    And I should not be logged in to the storefront
    When I log in to the storefront as "john@example.com" with the password "secret"
    Then I should be on the storefront route "<route>"
    And the storefront page should show "<element>"
    And I should be logged in to the storefront

    Examples:
      | route                             | parameters                                  | element                               |
      | coreshop_customer_profile         |                                             | page-content=customer-profile         |
      | coreshop_customer_orders          |                                             | page-content=customer-orders          |
      | coreshop_customer_order_detail    | order={order.id}                            | page-content=customer-order-detail    |
      | coreshop_customer_addresses       |                                             | page-content=customer-addresses       |
      | coreshop_customer_address_new     |                                             | page-content=customer-address         |
      | coreshop_customer_address_edit    | name={address.street}&address={address.id} | page-content=customer-address         |
      | coreshop_customer_settings        |                                             | page-content=customer-settings        |
      | coreshop_customer_change_password |                                             | page-content=customer-change-password |
      | coreshop_quote_detail             | quote={quote.id}                            | quote-items                           |

  Scenario: Wrong credentials keep the visitor on the login page
    When I open the storefront route "coreshop_customer_orders"
    And I log in to the storefront as "john@example.com" with the password "wrong"
    Then I should be on the storefront route "coreshop_login"
    And I should see the error message "Invalid credentials."
    And I should not be logged in to the storefront

  Scenario: A customer who is logged in is sent on from the login and the registration page
    Given I am logged in as "john@example.com"
    When I open the storefront route "coreshop_login"
    Then I should be on the storefront route "coreshop_index"
    When I open the storefront route "coreshop_register"
    Then I should be on the storefront route "coreshop_customer_profile"

  Scenario: Remember me keeps the customer logged in when the browser forgot the session
    When I open the storefront route "coreshop_login"
    And I log in to the storefront as "john@example.com" with the password "secret" and remember me
    Then the browser should have the storefront cookie "APP_CORESHOP_REMEMBER_ME"
    When the browser drops the storefront cookie "MOCKSESSID"
    And I open the storefront route "coreshop_customer_profile"
    Then I should be on the storefront route "coreshop_customer_profile"
    And I should be logged in to the storefront

  Scenario: Without remember me the login ends with the session
    When I open the storefront route "coreshop_login"
    And I log in to the storefront as "john@example.com" with the password "secret"
    Then I should be logged in to the storefront
    And the browser should not have the storefront cookie "APP_CORESHOP_REMEMBER_ME"
    When the browser drops the storefront cookie "MOCKSESSID"
    And I open the storefront route "coreshop_customer_profile"
    Then I should be on the storefront route "coreshop_login"

  Scenario: Logging out ends the login and the account pages need it again
    Given I am logged in as "john@example.com"
    When I open the storefront route "coreshop_customer_profile"
    And I log out of the storefront
    Then I should be on the storefront route "coreshop_login"
    And I should not be logged in to the storefront
    When I open the storefront route "coreshop_customer_profile"
    Then I should be on the storefront route "coreshop_login"

  # Requires 2027.1 (BC break, see branch 2027.x): logging out needs the CSRF token (enable_csrf of the firewall's logout)
  @wip
  Scenario: A logout link of another site does not log the customer out
    Given I am logged in as "john@example.com"
    And I opened the storefront route "coreshop_customer_profile"
    When I send a GET request to the storefront route "coreshop_logout"
    Then the storefront should have answered the request with status 403
    When I open the storefront route "coreshop_customer_profile"
    Then I should be on the storefront route "coreshop_customer_profile"
    And I should be logged in to the storefront
