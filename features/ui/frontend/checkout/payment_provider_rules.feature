@ui @checkout
Feature: Every payment provider rule condition and action as the customer sees it on the payment step
  In order to rely on the payment methods the shop offers
  As a customer
  I want each payment provider rule condition to decide whether a method is offered and each action to price its fee

  # Data-driven over the tagged services coreshop.payment_provider_rule.condition|action (type registry
  # "payment provider rule"); the last scenario fails when a type is registered that no example covers.
  #
  # Fixtures: a store with net prices and no taxes, T-Shirt 100.00 (category Shirts), the carrier Post 10.00, so the
  # cart is 110.00. John (group VIP) has his default address in Wels, 4600, Austria (zone Europe); a guest checks out
  # with the same address. Bankwire is offered always; Card with one rule: the condition of the example (conditions),
  # or the fee price 5.00 and the action of the example (actions).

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
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a carrier "DHL" and ships for 20 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a payment provider "Card" using factory "offline"
    And adding a payment-provider-rule named "Valid Rule"
    And the payment-provider-rule is active
    And the payment-provider-rule "Valid Rule" has these conditions and actions:
      | kind      | type   | configuration                               |
      | condition | amount | {"minAmount": 50, "maxAmount": 0}           |
      | action    | price  | {"price": 3, "currency": "{currency:EUR}"}  |
    And adding a payment-provider-rule named "Invalid Rule"
    And the payment-provider-rule is active
    And the payment-provider-rule "Invalid Rule" has these conditions and actions:
      | kind      | type   | configuration                      |
      | condition | amount | {"minAmount": 500, "maxAmount": 0} |
    # created last: carriers and payment providers belong to the store the scenario created last
    And the site has a store "Germany" with country "Germany" and currency "EUR"

  Scenario Outline: The condition "<type>" of the payment provider rule, <case>: the payment step offers "<offered>"
    Given the payment provider "Card" is offered with a rule that has these conditions and actions:
      | kind   | type   | configuration   |
      | <kind> | <type> | <configuration> |
    And I browse the storefront as "<user>"
    And I add product "T-Shirt" to the cart
    When I go through the checkout up to the step "payment"
    Then the payment step should offer the payment providers "<offered>"

    Examples:
      | kind      | type                | case                          | configuration                                                                                                                                           | user             | offered        |
      | condition | amount              | total within                  | {"minAmount": 50, "maxAmount": 200}                                                                                                                     | john@example.com | Bankwire, Card |
      | condition | amount              | total below the minimum       | {"minAmount": 150, "maxAmount": 0}                                                                                                                      | john@example.com | Bankwire       |
      | condition | categories          | product in the category       | {"categories": ["{category:Shirts}"]}                                                                                                                   | john@example.com | Bankwire, Card |
      | condition | categories          | product in another one        | {"categories": ["{category:Hats}"]}                                                                                                                     | john@example.com | Bankwire       |
      | condition | products            | the product                   | {"products": ["{product:T-Shirt}"], "include_variants": false}                                                                                          | john@example.com | Bankwire, Card |
      | condition | products            | another product               | {"products": ["{product:Hat}"], "include_variants": false}                                                                                              | john@example.com | Bankwire       |
      | condition | customers           | the customer                  | {"customers": ["{customer:john@example.com}"]}                                                                                                          | john@example.com | Bankwire, Card |
      | condition | customers           | another customer              | {"customers": ["{customer:jane@example.com}"]}                                                                                                          | john@example.com | Bankwire       |
      | condition | customerGroups      | group of the customer         | {"customerGroups": ["{customer group:VIP}"]}                                                                                                            | john@example.com | Bankwire, Card |
      | condition | customerGroups      | another group                 | {"customerGroups": ["{customer group:Wholesale}"]}                                                                                                      | john@example.com | Bankwire       |
      | condition | guest               | a guest                       |                                                                                                                                                         | visitor          | Bankwire, Card |
      | condition | guest               | a customer                    |                                                                                                                                                         | john@example.com | Bankwire       |
      | condition | countries           | country of the address        | {"countries": ["{country:Austria}"]}                                                                                                                    | john@example.com | Bankwire, Card |
      | condition | countries           | another country               | {"countries": ["{country:Germany}"]}                                                                                                                    | john@example.com | Bankwire       |
      | condition | zones               | zone of the address           | {"zones": ["{zone:Europe}"]}                                                                                                                            | john@example.com | Bankwire, Card |
      | condition | zones               | another zone                  | {"zones": ["{zone:Asia}"]}                                                                                                                              | john@example.com | Bankwire       |
      | condition | stores              | the store                     | {"stores": ["{store:Austria}"]}                                                                                                                         | john@example.com | Bankwire, Card |
      | condition | stores              | another store                 | {"stores": ["{store:Germany}"]}                                                                                                                         | john@example.com | Bankwire       |
      | condition | currencies          | the currency of the cart      | {"currencies": ["{currency:EUR}"]}                                                                                                                      | john@example.com | Bankwire, Card |
      | condition | currencies          | another currency              | {"currencies": ["{currency:USD}"]}                                                                                                                      | john@example.com | Bankwire       |
      | condition | carriers            | the carrier of the cart       | {"carriers": ["{carrier:Post}"]}                                                                                                                        | john@example.com | Bankwire, Card |
      | condition | carriers            | another carrier               | {"carriers": ["{carrier:DHL}"]}                                                                                                                         | john@example.com | Bankwire       |
      | condition | paymentProviderRule | another rule that is valid    | {"paymentProviderRule": "{payment provider rule:Valid Rule}"}                                                                                           | john@example.com | Bankwire, Card |
      | condition | paymentProviderRule | another rule that is invalid  | {"paymentProviderRule": "{payment provider rule:Invalid Rule}"}                                                                                         | john@example.com | Bankwire       |
      | condition | nested              | "and" of met conditions       | {"operator": "and", "conditions": [{"type": "products", "configuration": {"products": ["{product:T-Shirt}"], "include_variants": false}}, {"type": "amount", "configuration": {"minAmount": 50, "maxAmount": 0}}]} | john@example.com | Bankwire, Card |
      | condition | nested              | "not" of a met condition      | {"operator": "not", "conditions": [{"type": "products", "configuration": {"products": ["{product:T-Shirt}"], "include_variants": false}}]}               | john@example.com | Bankwire       |

  # the actions of the valid rule add up to the fee: a second price action adds its price to the first one, a
  # percentage is one of the amount to pay (110.00) - a discount percentage larger than the price makes the fee a
  # reduction of the total
  Scenario Outline: The action "<type>" of the payment provider rule: the summary shows the fee <fee>
    Given the payment provider "Card" is offered with a rule that has these conditions and actions:
      | kind   | type   | configuration                              |
      | action | price  | {"price": 5, "currency": "{currency:EUR}"} |
      | <kind> | <type> | <configuration>                            |
    And I browse the storefront as "john@example.com"
    And I add product "T-Shirt" to the cart
    When I check out up to the summary with the carrier "Post" and the payment provider "Card"
    Then the page should show the order totals "subtotal €100.00; shipping €10.00; payment-fee <fee>; total <total>"
    When I accept the checkout terms of service
    And I submit the order
    Then the page should show the order totals "subtotal €100.00; shipping €10.00; payment-fee <fee>; total <total>"
    And the stored order of "john@example.com" should have these values:
      | paymentProviderFee | <storedFee>   |
      | total              | <storedTotal> |
    And the stored order of "john@example.com" should have the payments:
      | provider | amount        |
      | Card     | <storedTotal> |

    Examples:
      | kind   | type                | configuration                                                    | fee    | total   | storedFee | storedTotal |
      | action | price               | {"price": 2, "currency": "{currency:EUR}"}                       | €7.00  | €117.00 | 700       | 11700       |
      | action | additionAmount      | {"amount": 2, "currency": "{currency:EUR}"}                      | €7.00  | €117.00 | 700       | 11700       |
      | action | discountAmount      | {"amount": 2, "currency": "{currency:EUR}"}                      | €3.00  | €113.00 | 300       | 11300       |
      | action | additionPercent     | {"percent": 10}                                                  | €16.00 | €126.00 | 1600      | 12600       |
      | action | discountPercent     | {"percent": 10}                                                  | -€6.00 | €104.00 | -600      | 10400       |
      | action | paymentProviderRule | {"paymentProviderRule": "{payment provider rule:Valid Rule}"}    | €8.00  | €118.00 | 800       | 11800       |

  Scenario: Every payment provider rule condition and action is covered by the examples of this feature
    Then every type of the "payment provider rule" registry should be covered by the examples of this feature
