@ui @cart_rules
Feature: Every cart price rule condition and action as the customer sees it in the cart
    In order to rely on the promotions of the shop
    As a customer
    I want each condition to decide correctly and each action to show up in the totals of my cart

    # Data-driven over the tagged services of the rule engine: coreshop.cart_price_rule.condition,
    # coreshop.cart_price_rule.action and, for the cartItemAction action, coreshop.cart_item_price_rule.
    # condition|action. The last scenario fails when a type is registered that no example covers.
    #
    # The expectations are computed from the fixtures: a store with net prices and no taxes, T-Shirt
    # 100.00 (category Shirts), Hat 20.00 (category Hats), carrier Post 10.00 (the cheapest, so the
    # default carrier of the cart) and DHL 20.00. John (group VIP) has his default address in Austria
    # (zone Europe). Without a rule the cart of one T-Shirt is 100.00 + 10.00 shipping = 110.00.
    # The rule "Rule" gives 10.00 off the total when its condition is met.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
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
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the site has a carrier "DHL" and ships for 20 in currency "EUR"
        And the site has a category "Shirts"
        And the site has a category "Hats"
        And the site has a product "Hat" priced at 2000
        And the product is active and published and available for store "Austria"
        And the product "Hat" is in category "Hats"
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        And the product "T-Shirt" is in category "Shirts"
        And the site has a store "Germany" with country "Germany" and currency "EUR"
        And adding a cart price rule named "Other"
        And the cart rule is active
        And the cart rule is a voucher rule with code "OTHER"
        And the cart rule has a action discount with 1 in currency "EUR" off
        And adding a cart price rule named "Inactive Rule"
        And adding a cart price rule named "Rule"
        And the cart rule is active
        And the cart rule is not a voucher rule

    Scenario Outline: The condition "<type>" of an automatic rule, <case>: the rule should <result>
        Given the cart rule has these conditions and actions:
            | kind   | type           | configuration                                                    |
            | <kind> | <type>         | <configuration>                                                  |
            | action | discountAmount | {"amount": 10, "currency": "{currency:EUR}", "applyOn": "total"} |
        And I browse the storefront as "<user>"
        When I add product "T-Shirt" to the cart
        Then the cart price rule "Rule" should <result>
        And the cart should show the totals "<totals>"
        And the latest stored cart should have the price rules "<rules>"
        And the latest stored cart should have these values:
            | total | <total> |

        Examples:
            | kind      | type           | case                       | configuration                                                                                                   | user             | result    | totals                                                   | rules | total |
            | condition | amount         | subtotal within            | {"minAmount": 50, "maxAmount": 200}                                                                             | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | amount         | subtotal below the minimum | {"minAmount": 150, "maxAmount": 0}                                                                              | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | categories     | product in the category    | {"categories": ["{category:Shirts}"]}                                                                           | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | categories     | product in another one     | {"categories": ["{category:Hats}"]}                                                                             | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | products       | the product                | {"products": ["{product:T-Shirt}"], "include_variants": false}                                                  | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | products       | another product            | {"products": ["{product:Hat}"], "include_variants": false}                                                      | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | customers      | the customer               | {"customers": ["{customer:john@example.com}"]}                                                                  | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | customers      | another customer           | {"customers": ["{customer:jane@example.com}"]}                                                                  | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | customers      | a visitor                  | {"customers": ["{customer:john@example.com}"]}                                                                  | visitor          | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | customerGroups | group of the customer      | {"customerGroups": ["{customer group:VIP}"]}                                                                    | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | customerGroups | another group              | {"customerGroups": ["{customer group:Wholesale}"]}                                                              | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | guest          | a visitor                  |                                                                                                                 | visitor          | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | guest          | a customer                 |                                                                                                                 | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | countries      | country of the address     | {"countries": ["{country:Austria}"]}                                                                            | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | countries      | another country            | {"countries": ["{country:Germany}"]}                                                                            | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | zones          | zone of the address        | {"zones": ["{zone:Europe}"]}                                                                                    | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | zones          | another zone               | {"zones": ["{zone:Asia}"]}                                                                                      | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | stores         | the store                  | {"stores": ["{store:Austria}"]}                                                                                 | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | stores         | another store              | {"stores": ["{store:Germany}"]}                                                                                 | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | currencies     | the currency of the cart   | {"currencies": ["{currency:EUR}"]}                                                                              | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | currencies     | another currency           | {"currencies": ["{currency:USD}"]}                                                                              | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | carriers       | the carrier of the cart    | {"carriers": ["{carrier:Post}"]}                                                                                | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | carriers       | another carrier            | {"carriers": ["{carrier:DHL}"]}                                                                                 | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | timespan       | today within               | {"dateFrom": "{date:-1 day}", "dateTo": "{date:+1 day}"}                                                        | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | timespan       | expired                    | {"dateFrom": "{date:-10 days}", "dateTo": "{date:-1 day}"}                                                      | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |
            | condition | nested         | "and" of met conditions    | {"operator": "and", "conditions": [{"type": "products", "configuration": {"products": ["{product:T-Shirt}"], "include_variants": false}}, {"type": "amount", "configuration": {"minAmount": 50, "maxAmount": 0}}]} | john@example.com | apply     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00 | Rule  | 10000 |
            | condition | nested         | "not" of a met condition   | {"operator": "not", "conditions": [{"type": "products", "configuration": {"products": ["{product:T-Shirt}"], "include_variants": false}}]} | john@example.com | not apply | subtotal €100.00; shipping €10.00; total €110.00                 |       | 11000 |

    Scenario Outline: The condition "<type>" of a voucher, <case>
        Given the cart rule is a voucher rule with code "RULE"
        And the cart rule has these conditions and actions:
            | kind   | type           | configuration                                                    |
            | <kind> | <type>         | <configuration>                                                  |
            | action | discountAmount | {"amount": 10, "currency": "{currency:EUR}", "applyOn": "total"} |
        And the voucher code "RULE" has been used <uses> times
        And I browse the storefront as "john@example.com"
        When I add product "T-Shirt" to the cart
        And I apply the voucher code "OTHER"
        And I apply the voucher code "RULE"
        Then I should see the <message type> message "<message>"
        And the cart price rule "Rule" should <result>
        And the cart should show the totals "<totals>"
        And the latest stored cart should have the price rules "<rules>"

        Examples:
            | kind      | type           | case                                  | configuration                                                                     | uses | message type | message                               | result    | totals                                                             | rules       |
            | condition | voucher        | code still has uses                   | {"maxUsagePerCode": 2, "onlyOnePerCart": false}                                   | 1    | success      | Voucher has been successfully applied | apply     | subtotal €100.00; discount -€11.00; shipping €10.00; total €99.00  | Other, Rule |
            | condition | voucher        | code used up                          | {"maxUsagePerCode": 1, "onlyOnePerCart": false}                                   | 1    | error        | This voucher is invalid               | not apply | subtotal €100.00; discount -€1.00; shipping €10.00; total €109.00  | Other       |
            | condition | voucher        | only one voucher per cart             | {"maxUsagePerCode": 0, "onlyOnePerCart": true}                                    | 0    | error        | This voucher is invalid               | not apply | subtotal €100.00; discount -€1.00; shipping €10.00; total €109.00  | Other       |
            | condition | not_combinable | with a rule that is not in the cart   | {"price_rules": ["{cart rule:Inactive Rule}"]}                                    | 0    | success      | Voucher has been successfully applied | apply     | subtotal €100.00; discount -€11.00; shipping €10.00; total €99.00  | Other, Rule |
            | condition | not_combinable | with a voucher that is in the cart    | {"price_rules": ["{cart rule:Other}"]}                                            | 0    | error        | This voucher is invalid               | not apply | subtotal €100.00; discount -€1.00; shipping €10.00; total €109.00  | Other       |

    Scenario Outline: The action "<type>" shows up in the totals
        Given the cart rule has these conditions and actions:
            | kind   | type   | configuration   |
            | <kind> | <type> | <configuration> |
        And I browse the storefront as "john@example.com"
        When I add product "T-Shirt" to the cart
        Then the cart price rule "Rule" should apply
        And the cart should show the totals "<totals>"
        And the cart should show the price rules:
            | rule | discount   |
            | Rule | <discount> |
        And the latest stored cart should have the price rules:
            | rule | discount        | discountNet     |
            | Rule | <rule discount> | <rule discount> |
        And the latest stored cart should have these values:
            | total | <total> |

        Examples:
            | kind   | type             | configuration                                                       | totals                                                                    | discount            | rule discount | total |
            | action | discountAmount   | {"amount": 10, "currency": "{currency:EUR}", "applyOn": "total"}    | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00          | -€10.00 (-€10.00)   | -1000         | 10000 |
            | action | discountAmount   | {"amount": 10, "currency": "{currency:EUR}", "applyOn": "subtotal"} | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00          | -€10.00 (-€10.00)   | -1000         | 10000 |
            | action | discountPercent  | {"percent": 10}                                                     | subtotal €100.00; discount -€10.00; shipping €10.00; total €100.00          | -€10.00 (-€10.00)   | -1000         | 10000 |
            | action | surchargeAmount  | {"amount": 5, "currency": "{currency:EUR}"}                         | subtotal €100.00; discount €5.00; shipping €10.00; total €115.00            | €5.00 (€5.00)       | 500           | 11500 |
            | action | surchargePercent | {"percent": 10}                                                     | subtotal €100.00; discount €10.00; shipping €10.00; total €120.00           | €10.00 (€10.00)     | 1000          | 12000 |
            | action | freeShipping     |                                                                     | subtotal €100.00; total €100.00                                             |                     | 0             | 10000 |
            | action | giftProduct      | {"product": "{product:Hat}"}                                        | subtotal €100.00; shipping €10.00; total €110.00                            |                     | 0             | 11000 |

    Scenario: The action "giftProduct" adds the gift as an item that cannot be changed or removed
        Given the cart rule has these conditions and actions:
            | kind   | type        | configuration                |
            | action | giftProduct | {"product": "{product:Hat}"} |
        When I add product "T-Shirt" to the cart
        Then the cart should show the items:
            | name    | gift | removable | quantity  | total   |
            | T-Shirt | no   | yes       | 1         | €100.00 |
            | Hat     | yes  | no        | read-only | €0.00   |
        And the mini cart should list:
            | name    | quantity | total   |
            | T-Shirt | x1       | €100.00 |
            | Hat     | x1       | €0.00   |
        And the storefront page should not show "mini-cart-item-remove=Hat"
        And the latest stored cart should have the items:
            | product | quantity | total | gift  |
            | T-Shirt | 1        | 10000 | false |
            | Hat     | 1        | 0     | true  |

    # A credit voucher is a payment, not a discount (decision of 2026-11-29): the totals stay, the credit pays the
    # gross total (items, shipping, payment fee) up to its value; the cart shows what it pays and the amount to pay
    # below the total (checkout/credit_voucher.feature).
    # Requires 2027.1 (BC break, see branch 2027.x): credit vouchers are booked as payments, not as discounts
    @wip
    Scenario Outline: The voucher action "<type>" pays the cart with the credit of the code
        Given the cart rule is a voucher rule with code "CREDIT"
        And the cart rule has these conditions and actions:
            | kind   | type   | configuration |
            | <kind> | <type> |               |
        And the voucher code "CREDIT" is a credit voucher with credit "<credit>" in currency "EUR"
        When I add product "T-Shirt" to the cart
        And I apply the voucher code "CREDIT"
        Then I should see the success message "Voucher has been successfully applied"
        And the cart should show the totals "<totals>"
        And the latest stored cart should have these values:
            | total | <total> |

        Examples:
            | kind   | type          | credit | totals                                                                                              | total |
            | action | voucherCredit | 3000   | subtotal €100.00; shipping €10.00; total €110.00; voucher-payment CREDIT -€30.00; amount-to-pay €80.00  | 11000 |
            | action | voucherCredit | 50000  | subtotal €100.00; shipping €10.00; total €110.00; voucher-payment CREDIT -€110.00; amount-to-pay €0.00  | 11000 |
            | action | voucherCredit | 10500  | subtotal €100.00; shipping €10.00; total €110.00; voucher-payment CREDIT -€105.00; amount-to-pay €5.00  | 11000 |

    Scenario Outline: The action "<type>" applies its item actions to the items its item conditions select
        Given the cart rule has these conditions and actions:
            | kind           | type           | configuration                                                    |
            | <kind>         | <type>         |                                                                  |
            | item condition | products       | {"products": ["{product:T-Shirt}"], "include_variants": false}   |
            | item action    | discountAmount | {"amount": 10, "currency": "{currency:EUR}", "applyOn": "total"} |
        When I add product "T-Shirt" to the cart
        And I add product "Hat" to the cart
        Then the cart price rule "Rule" should apply
        And the cart should show the totals "subtotal €110.00; shipping €10.00; total €120.00"
        And the latest stored cart should have the items:
            | product | total | priceRules |
            | T-Shirt | 9000  | Rule       |
            | Hat     | 2000  |            |

        Examples:
            | kind   | type           |
            | action | cartItemAction |

    Scenario Outline: The cart item condition "<type>", <case>: the item action should <result>
        Given the cart rule has these conditions and actions:
            | kind        | type           | configuration                                                    |
            | action      | cartItemAction |                                                                  |
            | <kind>      | <type>         | <configuration>                                                  |
            | item action | discountAmount | {"amount": 10, "currency": "{currency:EUR}", "applyOn": "total"} |
        When I add product "T-Shirt" to the cart
        And I add product "Hat" to the cart
        Then the cart should show the totals "<totals>"
        And the latest stored cart should have the items:
            | product | total        | priceRules        |
            | T-Shirt | <shirt>      | <shirt rules>     |
            | Hat     | <hat>        | <hat rules>       |

        Examples:
            | kind           | type       | case                        | configuration                                                  | result    | totals                                           | shirt | shirt rules | hat  | hat rules |
            | item condition | amount     | only the T-Shirt is within  | {"minAmount": 50, "maxAmount": 0}                              | apply     | subtotal €110.00; shipping €10.00; total €120.00 | 9000  | Rule        | 2000 |           |
            | item condition | products   | the T-Shirt                 | {"products": ["{product:T-Shirt}"], "include_variants": false} | apply     | subtotal €110.00; shipping €10.00; total €120.00 | 9000  | Rule        | 2000 |           |
            | item condition | categories | the category of the Hat     | {"categories": ["{category:Hats}"]}                            | apply     | subtotal €110.00; shipping €10.00; total €120.00 | 10000 |             | 1000 | Rule      |

    Scenario Outline: The cart item action "<type>" reduces the item
        Given the cart rule has these conditions and actions:
            | kind           | type           | configuration                                                  |
            | action         | cartItemAction |                                                                |
            | item condition | products       | {"products": ["{product:T-Shirt}"], "include_variants": false} |
            | <kind>         | <type>         | <configuration>                                                |
        When I add product "T-Shirt" to the cart
        Then the cart should show the totals "<totals>"
        And the cart should show the items:
            | name    | total        |
            | T-Shirt | <item total> |
        And the latest stored cart should have the items:
            | product | total   | discount   |
            | T-Shirt | <total> | <discount> |

        Examples:
            | kind        | type            | configuration                                                   | totals                                          | item total         | total | discount |
            | item action | discountAmount  | {"amount": 15, "currency": "{currency:EUR}", "applyOn": "total"} | subtotal €85.00; shipping €10.00; total €95.00  | (-€15.00) €85.00   | 8500  | -1500    |
            | item action | discountPercent | {"percent": 20}                                                 | subtotal €80.00; shipping €10.00; total €90.00  | (-€20.00) €80.00   | 8000  | -2000    |

    Scenario: Every condition and action type has an example
        Then every cart price rule condition and action should be covered by the examples of this feature
