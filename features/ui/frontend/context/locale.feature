@ui @context
Feature: The storefront in another language
  In order to shop in my language
  As a visitor or customer
  I want to switch the language on any page and see the same page, its texts, products, categories and prices in it

  # The languages are the valid languages of the Pimcore system settings (en, de, fr); the storefront texts are
  # translated to German and Italian (FrontendBundle messages.<locale>.yaml), French falls back to English. The
  # switcher links every page of a route to the same route in another language (with its query), a product or
  # category page to its slug in that language (behind the front controller of the shop).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a configuration
    And the site has a category "Shirts"
    And the category "Shirts" is called "Hemden" in "de"
    And the site has a product "T-Shirt" priced at 123456
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"
    And the product "T-Shirt" is called "Leiberl" in "de"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"

  Scenario: Every text of the storefront is translated to German
    Then every "messages" message starting with "coreshop.ui." in "en" should be translated to "de"
    And every "messages" message starting with "coreshop.form." in "en" should be translated to "de"
    And every "validators" message starting with "coreshop." in "en" should be translated to "de"

  Scenario: The product page in German shows the German name, slug and price format
    When I open the product "T-Shirt" in the storefront
    And I switch the storefront language to "de"
    Then the storefront language should be "de"
    And I should be on the storefront path "/de/leiberl"
    And the product page should show the product "Leiberl"
    And the product page should show the price "1.234,56 €"
    And the storefront page should show the text "Zum Warenkorb"
    When I switch the storefront language to "en"
    Then I should be on the storefront path "/en/t-shirt"
    And the product page should show the product "T-Shirt"
    And the product page should show the price "€1,234.56"

  Scenario: The category page in German shows the German name and keeps the order of the listing
    When I open the category "Shirts" in the storefront with "sort=name_desc"
    And I switch the storefront language to "de"
    Then I should be on the storefront path "/de/hemden?sort=name_desc"
    And the storefront page should show "category-name=Hemden"
    And the listing should show the products "Leiberl"
    And the product tile "Leiberl" should show the price "1.234,56 €"

  Scenario: Switching the language of the search results keeps the search
    When I open the storefront route "coreshop_search" with "coreshop[text]=Shirt"
    And I switch the storefront language to "de"
    Then I should be on the storefront route "coreshop_search"
    And the storefront language should be "de"
    And the storefront address should have the query "coreshop[text]=Shirt"
    And the storefront page should show the text "Suchergebnisse für"

  Scenario: A language without translations shows the English texts
    When I open the storefront route "coreshop_cart_summary"
    And I switch the storefront language to "fr"
    Then I should be on the storefront path "/fr/shop/cart"
    And the storefront page should show the text "Your cart is empty."
    And the storefront page should show no translation keys

  Scenario Outline: The German page "<route>" shows German texts, no English ones and no message keys
    Given I browse the storefront as "<user>"
    When I open the storefront route "<route>" with "_locale=de<parameters>"
    Then the storefront language should be "de"
    And the storefront page should show the text "<german>"
    And the storefront page should not show the text "<english>"
    And the storefront page should show no translation keys

    Examples:
      | route                                    | user             | parameters             | german                    | english              |
      | coreshop_index                           | visitor          |                        | Neueste Produkte          | Latest Products      |
      | coreshop_cart_summary                    | visitor          |                        | Ihr Warenkorb ist leer.   | Your cart is empty.  |
      | coreshop_login                           | visitor          |                        | Anmelden                  | Login                |
      | coreshop_register                        | visitor          |                        | Registrierung             | Register             |
      | coreshop_customer_password_reset_request | visitor          |                        | Passwort zurücksetzen     | Reset Password       |
      | coreshop_search                          | visitor          | &coreshop[text]=Shirt  | Suchergebnisse für        | Searchresults for    |
      | coreshop_wishlist_summary                | visitor          |                        | Wunschliste               | Wishlist             |
      | coreshop_customer_profile                | john@example.com |                        | Profil                    | Profile              |
      | coreshop_customer_addresses              | john@example.com |                        | Adressen                  | Addresses            |
      | coreshop_customer_settings               | john@example.com |                        | Persönliche Informationen | Personal Information |
      | coreshop_customer_change_password        | john@example.com |                        | Passwort ändern           | Change Password      |
