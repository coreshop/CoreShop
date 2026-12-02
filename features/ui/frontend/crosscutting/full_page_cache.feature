@ui_cache @crosscutting
Feature: Pimcore's full page cache in the storefront
  Profile ui_cache only (environment test_cache: the full page cache is on, as in production). Pimcore caches a page
  by host and address for every later visitor; CoreShop keeps pages out of it that show something of the visitor
  (FrontendBundle FullPageCacheExclusionListener, core_shop_frontend.full_page_cache): pages of the routes of
  the session (login, register, cart, checkout, account, wishlist, quotes, payment), requests with a session that
  holds data (cart, login, flash messages, CSRF tokens of forms), with a remember-me, currency or store cookie, and
  pages of a logged-in user. Pages with forms of the visitor (add to cart, wishlist) hold a CSRF token in the session
  and are therefore never cached; pages without them are.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a category "Shirts"
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the site has a category "Gift Cards"

  Scenario: Pages without anything of the visitor are cached
    Then the storefront route "link of category" should be served from the full page cache
    And the storefront route "coreshop_search" with "coreshop[text]=Nothing" should be served from the full page cache
    And the mini cart should show 0 items
    And I should not be logged in to the storefront

  Scenario Outline: The pages of the session are never cached, not even for a visitor without session
    Given the storefront route "link of category" should be served from the full page cache
    Then the storefront route "<route>" with "<parameters>" should not be served from the full page cache because "depends on the visitor"

    Examples:
      | route                                    | parameters             |
      | coreshop_login                           |                        |
      | coreshop_register                        |                        |
      | coreshop_customer_password_reset_request |                        |
      | coreshop_cart_summary                    |                        |
      | coreshop_checkout                        | stepIdentifier=address |
      | coreshop_wishlist_summary                |                        |
      | coreshop_customer_profile                |                        |

  Scenario Outline: A visitor whose session holds something is never served a cached page
    Given I start my visit with "<start>"
    Then the storefront route "<route>" with "<parameters>" should not be served from the full page cache because "the session holds"

    Examples:
      | start                  | route            | parameters             |
      | the product in my cart | link of category |                        |
      | the product in my cart | coreshop_search  | coreshop[text]=Nothing |
      | the product in my wishlist | link of category |                    |

  Scenario: The pages of products and categories with products are not cached: their forms put CSRF tokens into the session
    When I open the product "T-Shirt" in the storefront
    Then the storefront route "link of product" should not be served from the full page cache because "the session holds"
    And the storefront route "coreshop_index" should not be served from the full page cache because "the session holds"

  Scenario: A cached page shows nothing of the visitor who filled the cache, and nothing cached of another visitor
    Given the storefront route "link of category" should be served from the full page cache
    When I add this product to the cart
    And I open the storefront route "link of category"
    Then the mini cart should show 1 item
    And the storefront route "link of category" should not be served from the full page cache because "the session holds"
    When I switch to the browser session "friend"
    And I open the storefront route "link of category"
    Then the mini cart should show 0 items
    And the storefront route "link of category" should be served from the full page cache

  Scenario: A logged-in customer is never served a cached page
    Given the storefront route "link of category" should be served from the full page cache
    When I am logged in as "john@example.com"
    And I open the storefront route "link of category"
    Then I should be logged in to the storefront
    And the account menu should greet "Hi, John Doe"
    And the storefront route "link of category" should not be served from the full page cache because "the session holds"

  Scenario: A customer who comes back through remember me is not served the page cached for visitors
    Given the storefront route "link of category" should be served from the full page cache
    When I open the storefront route "coreshop_login"
    And I log in to the storefront as "john@example.com" with the password "secret" and remember me
    And the browser drops the storefront cookie "MOCKSESSID"
    And I open the storefront route "link of category"
    Then I should be logged in to the storefront
    And the storefront route "link of category" should not be served from the full page cache because "APP_CORESHOP_REMEMBER_ME"
