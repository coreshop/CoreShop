@ui @context
Feature: Country and taxes of the storefront
  In order to pay the tax of the country I am in
  As a visitor or customer
  I want prices with the tax of the store's country and the cart, the checkout and my order with the tax of my address

  # The country of a visitor is the base country of the store (there is no request based country resolver); the
  # cart of a customer and the checkout use the country of the invoice address (the default address before the
  # checkout); the product pages of a customer with a default address show its tax too. Prices are net (store with net values):
  # T-Shirt 100.00 + 20% AT = 120.00, + 19% DE = 119.00; the carrier Post 10.00 has no tax.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a country "Germany" with currency "EUR"
    And the country "Germany" is valid for store "Austria"
    And the site has a country "Switzerland" with currency "EUR"
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rate "DE" with "19%" rate
    And the site has a tax rule group "Standard"
    And the tax rule group "Standard" has a tax rule for country "Austria" with tax rate "AT"
    And the tax rule group "Standard" has a tax rule for country "Germany" with tax rate "DE"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the product has the tax rule group "Standard"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"

  Scenario: A visitor sees the prices with the tax of the store's country
    When I open the product "T-Shirt" in the storefront
    Then the product page should show the price "€120.00"
    And the product page should show the tax line "incl. 20% Tax (€20.00)"
    When I add the product to the cart from the product page
    Then the cart should show the totals "subtotal €120.00; shipping €10.00; tax AT €20.00; total €130.00"

  Scenario: The store of another country shows the prices with the tax of its country
    Given the site has a store "Germany" with country "Germany" and currency "EUR"
    And the product "T-Shirt" is priced at 10000 for store "Germany"
    And the product "T-Shirt" is also available for store "Germany"
    And the product "T-Shirt" has tax rule group "Standard"
    And I changed my current store to "Germany"
    When I open the product "T-Shirt" in the storefront
    Then the product page should show the price "€119.00"
    And the product page should show the tax line "incl. 19% Tax (€19.00)"

  Scenario: A customer with a German default address sees the German tax on the product page and in the cart
    Given the customer "john@example.com" has an address with country "Germany", "10115", "Berlin", "Invalidenstraße", "1"
    And the address is the default address of the customer "john@example.com"
    And I am logged in as "john@example.com"
    When I open the product "T-Shirt" in the storefront
    Then the product page should show the price "€119.00"
    And the product page should show the tax line "incl. 19% Tax (€19.00)"
    When I add the product to the cart from the product page
    Then the cart should show the totals "subtotal €119.00; shipping €10.00; tax DE €19.00; total €129.00"

  Scenario Outline: The order has the tax of the country of the invoice address
    Given the customer "john@example.com" has an address with country "<country>", "<postcode>", "<city>", "<street>", "1"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    Then the page should show the order totals "subtotal <gross>; shipping €10.00; tax <tax> <tax amount>; total <total>"
    When I accept the checkout terms of service
    And I submit the order
    Then the stored order of "john@example.com" should have these values:
      | invoiceAddress.country.name | <country>      |
      | total                       | <total stored> |
    And the stored order of "john@example.com" should have the taxes:
      | name  | rate   | amount   |
      | <tax> | <rate> | <stored> |

    Examples:
      | country | postcode | city   | street          | gross   | tax | tax amount | total   | total stored | rate | stored |
      | Austria | 4600     | Wels   | Freiung         | €120.00 | AT  | €20.00     | €130.00 | 13000        | 20   | 2000   |
      | Germany | 10115    | Berlin | Invalidenstraße | €119.00 | DE  | €19.00     | €129.00 | 12900        | 19   | 1900   |

  # OPEN DEFECT (decision needed): the address step accepts an invoice (and shipping) address in a country that is
  # not one of the store's countries (here Switzerland, active but not valid for the store "Austria"); the checkout
  # goes on to the shipping step and the order gets no tax at all (no tax rule for the country): cart total €110.00
  # instead of an error. The address select offers every address of the customer (Checkout\AddressType, AddressChoiceType), and neither
  # AddressCheckoutStep::validate() nor the cart processors check the country against StoreInterface::getCountries().
  # Expected: addresses of other countries are not offered or the step refuses them.
  @wip
  Scenario: An address in a country the store does not serve is not accepted in the checkout
    Given the countries "Switzerland" address format is "{{ street }} {{ postcode }} {{ city }} {{ country.name }}"
    And the customer "john@example.com" has an address with country "Switzerland", "8000", "Zürich", "Bahnhofstrasse", "1"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I open the checkout step "address"
    And I choose the invoice address "Bahnhofstrasse"
    And I submit the address step
    Then I should be on the checkout step "address"
