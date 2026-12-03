@ui @checkout
Feature: Every shipping rule condition and action as the customer sees it on the shipping step
  In order to rely on the carriers the shop offers
  As a customer
  I want each shipping rule condition to decide whether a carrier is offered and each action to price it

  # Data-driven over the tagged services coreshop.shipping_rule.condition|action (type registry "shipping rule");
  # the last scenario fails when a type is registered that no example covers.
  #
  # Fixtures: a store with net prices and no taxes, T-Shirt 100.00 (category Shirts, 2 kg, 10 x 10 x 10). John
  # (group VIP) has his default address in Wels, 4600, Austria (zone Europe); a guest checks out with the same
  # address. The carrier Post (10.00) ships always; the carrier Express ships with one rule: the condition of the
  # example and the price 25.00 (conditions) or the action of the example on top of the price 25.00 (actions).

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And configuration guest checkout is enabled
    And the site has a zone "Europe"
    And the country "Austria" is in zone "Europe"
    And the site has a zone "Asia"
    And the site has a country "Germany" with currency "EUR"
    And the site has a currency "Dollar" with iso "USD"
    And the site has a customer-group "VIP"
    And the customer-group "VIP" is published
    And the site has a customer-group "Wholesale"
    And the customer-group "Wholesale" is published
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address is the default address of the customer "john@example.com"
    And the customer "john@example.com" is in customer-group "VIP"
    And the site has a customer "jane@example.com" with password "secret" and name "Jane" "Doe"
    And the site has a category "Shirts"
    And the site has a category "Hats"
    And the site has a product "Hat" priced at 2000
    And the product is active and published and available for store "Austria"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"
    And the product "T-Shirt" weighs 2kg
    And the product "T-Shirt" measurements are 10x10x10
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And adding a shipping rule named "Valid Rule"
    And the shipping rule is active
    And the shipping rule "Valid Rule" has these conditions and actions:
      | kind      | type   | configuration                                |
      | condition | amount | {"minAmount": 50, "maxAmount": 0}            |
      | action    | price  | {"price": 40, "currency": "{currency:EUR}"}  |
    And adding a shipping rule named "Invalid Rule"
    And the shipping rule is active
    And the shipping rule "Invalid Rule" has these conditions and actions:
      | kind      | type   | configuration                                |
      | condition | amount | {"minAmount": 500, "maxAmount": 0}           |
    And the site has a carrier "Express"
    # created last: the carriers belong to the store the scenario created last
    And the site has a store "Germany" with country "Germany" and currency "EUR"

  Scenario Outline: The condition "<type>" of the shipping rule, <case>: the shipping step offers "<offered>"
    Given the carrier "Express" ships with a rule that has these conditions and actions:
      | kind   | type   | configuration                               |
      | <kind> | <type> | <configuration>                             |
      | action | price  | {"price": 25, "currency": "{currency:EUR}"} |
    And I browse the storefront as "<user>"
    And I add product "T-Shirt" to the cart
    When I go through the checkout up to the step "shipping"
    Then the shipping step should offer the carriers "<offered>"

    Examples:
      | kind      | type           | case                          | configuration                                                                                                                                           | user             | offered       |
      | condition | amount         | subtotal within               | {"minAmount": 50, "maxAmount": 200}                                                                                                                     | john@example.com | Post, Express |
      | condition | amount         | subtotal below the minimum    | {"minAmount": 150, "maxAmount": 0}                                                                                                                      | john@example.com | Post          |
      | condition | postcodes      | postcode of the address       | {"postcodes": "4600", "exclusion": false}                                                                                                               | john@example.com | Post, Express |
      | condition | postcodes      | another postcode              | {"postcodes": "1010", "exclusion": false}                                                                                                               | john@example.com | Post          |
      | condition | weight         | weight within                 | {"minWeight": 1, "maxWeight": 5}                                                                                                                        | john@example.com | Post, Express |
      | condition | weight         | weight above the maximum      | {"minWeight": 0, "maxWeight": 1}                                                                                                                        | john@example.com | Post          |
      | condition | dimension      | fits                          | {"width": 20, "height": 20, "depth": 20}                                                                                                                | john@example.com | Post, Express |
      | condition | dimension      | too large                     | {"width": 5, "height": 5, "depth": 5}                                                                                                                   | john@example.com | Post          |
      | condition | categories     | product in the category       | {"categories": ["{category:Shirts}"]}                                                                                                                   | john@example.com | Post, Express |
      | condition | categories     | product in another one        | {"categories": ["{category:Hats}"]}                                                                                                                     | john@example.com | Post          |
      | condition | products       | the product                   | {"products": ["{product:T-Shirt}"], "include_variants": false}                                                                                          | john@example.com | Post, Express |
      | condition | products       | another product               | {"products": ["{product:Hat}"], "include_variants": false}                                                                                              | john@example.com | Post          |
      | condition | customers      | the customer                  | {"customers": ["{customer:john@example.com}"]}                                                                                                          | john@example.com | Post, Express |
      | condition | customers      | another customer              | {"customers": ["{customer:jane@example.com}"]}                                                                                                          | john@example.com | Post          |
      | condition | customerGroups | group of the customer         | {"customerGroups": ["{customer group:VIP}"]}                                                                                                            | john@example.com | Post, Express |
      | condition | customerGroups | another group                 | {"customerGroups": ["{customer group:Wholesale}"]}                                                                                                      | john@example.com | Post          |
      | condition | guest          | a guest                       |                                                                                                                                                         | visitor          | Post, Express |
      | condition | guest          | a customer                    |                                                                                                                                                         | john@example.com | Post          |
      | condition | countries      | country of the address        | {"countries": ["{country:Austria}"]}                                                                                                                    | john@example.com | Post, Express |
      | condition | countries      | another country               | {"countries": ["{country:Germany}"]}                                                                                                                    | john@example.com | Post          |
      | condition | zones          | zone of the address           | {"zones": ["{zone:Europe}"]}                                                                                                                            | john@example.com | Post, Express |
      | condition | zones          | another zone                  | {"zones": ["{zone:Asia}"]}                                                                                                                              | john@example.com | Post          |
      | condition | stores         | the store                     | {"stores": ["{store:Austria}"]}                                                                                                                         | john@example.com | Post, Express |
      | condition | stores         | another store                 | {"stores": ["{store:Germany}"]}                                                                                                                         | john@example.com | Post          |
      | condition | currencies     | the currency of the cart      | {"currencies": ["{currency:EUR}"]}                                                                                                                      | john@example.com | Post, Express |
      | condition | currencies     | another currency              | {"currencies": ["{currency:USD}"]}                                                                                                                      | john@example.com | Post          |
      | condition | shippingRule   | another rule that is valid    | {"shippingRule": "{shipping rule:Valid Rule}"}                                                                                                          | john@example.com | Post, Express |
      | condition | shippingRule   | another rule that is invalid  | {"shippingRule": "{shipping rule:Invalid Rule}"}                                                                                                        | john@example.com | Post          |
      | condition | nested         | "and" of met conditions       | {"operator": "and", "conditions": [{"type": "products", "configuration": {"products": ["{product:T-Shirt}"], "include_variants": false}}, {"type": "amount", "configuration": {"minAmount": 50, "maxAmount": 0}}]} | john@example.com | Post, Express |
      | condition | nested         | "not" of a met condition      | {"operator": "not", "conditions": [{"type": "products", "configuration": {"products": ["{product:T-Shirt}"], "include_variants": false}}]}               | john@example.com | Post          |

  # the actions of the valid rule add up: a second price action adds its price to the first one
  Scenario Outline: The action "<type>" of the shipping rule: the shipping step shows <price> and the stored cart <shipping>
    Given the carrier "Express" ships with a rule that has these conditions and actions:
      | kind   | type   | configuration                               |
      | action | price  | {"price": 25, "currency": "{currency:EUR}"} |
      | <kind> | <type> | <configuration>                             |
    And I browse the storefront as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I go through the checkout up to the step "shipping"
    Then the shipping step should offer the carriers:
      | carrier | price   |
      | Post    | €10.00  |
      | Express | <price> |
    When I choose the carrier "Express"
    And I submit the shipping step
    Then the stored cart of "john@example.com" should have these values:
      | shipping | <shipping> |

    Examples:
      | kind   | type            | configuration                                       | price  | shipping |
      | action | price           | {"price": 30, "currency": "{currency:EUR}"}         | €55.00 | 5500     |
      | action | additionAmount  | {"amount": 5, "currency": "{currency:EUR}"}         | €30.00 | 3000     |
      | action | discountAmount  | {"amount": 5, "currency": "{currency:EUR}"}         | €20.00 | 2000     |
      | action | additionPercent | {"percent": 10}                                     | €27.50 | 2750     |
      | action | discountPercent | {"percent": 10}                                     | €22.50 | 2250     |
      | action | shippingRule    | {"shippingRule": "{shipping rule:Valid Rule}"}      | €65.00 | 6500     |

  Scenario: Every shipping rule condition and action is covered by the examples of this feature
    Then every type of the "shipping rule" registry should be covered by the examples of this feature
