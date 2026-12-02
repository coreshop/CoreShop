@ui @notification
Feature: Every condition and action of notification rules as the customer gets the mails
  In order to inform my customers about exactly what happens to their account and orders
  As a shop owner
  I want every condition and action of a notification rule to send the mail when, and only when, it applies

  # One rule per example: the type under test plus a fixed counterpart. A condition sends the mail document
  # /en/mails/rule (action "<notification type>.mail", to the customer); an action is narrowed down by a condition.
  # The rules run in the messenger handler after the actions (like the worker): conditions on states compare the
  # state at the time of the event (the listeners pass it along since 2026.4), not the state the order has by then.
  #
  # The life of an order in the first outlines, 12 notifications of the type "order" (in this order):
  # placed with the offline payment provider: order payment "request_payment", order "create", sales type "order",
  # order "confirm"; payment received: order payment "pay" (+ payment "process", "complete"); shipped: order shipment
  # "request_shipment", order "complete", order shipment "ship" (+ shipment "create", "ship"); invoiced: order invoice
  # "request_invoice", "invoice" (+ invoice "create", "complete"); a comment mailed to the customer; the order edited
  # in the backend. A quote from the cart: sales type "quote", quote "create" (the quote is "new" in both; it has the
  # cheapest carrier, DHL: a carrier without shipping rule ships for free). A password reset: one of "user".

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a carrier "DHL"
    And the site has a payment provider "Bankwire" using factory "offline"
    # created after the carriers and the payment provider, which belong to the latest store of the scenario
    And the site has a country "Germany" with currency "EUR"
    And the site has a store "Germany" with country "Germany" and currency "EUR"
    And the site has the mail document "/en/mails/rule" with the subject "Rule" and the text "<p>Hi {{ firstname }} {{ lastname }}</p>"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And the address is the default address of the customer "john@example.com"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart

  Scenario Outline: The <kind> "<type>" with <configuration> of a rule about an order, its payments, shipments and invoices
    Given the site has an active notification rule "Rule" with the <kind> "<type>" configured as <configuration>
    And the notification rule "Rule" sends the mail document "/en/mails/rule"
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    And the shop receives the payment of the order of "john@example.com"
    And the shop ships the order of "john@example.com"
    And the shop invoices the order of "john@example.com"
    And the shop comments "Thank you" on the order of "john@example.com" and mails the comment to the customer
    And the shop saves the order of "john@example.com" after editing it in the backend
    Then <mails> mails should have been sent
    And <mails> mails should have been sent to "john@example.com"

    Examples:
      | kind      | type                          | configuration                     | mails |
      | condition | order.orderTransition         | {"transition": "confirm"}         | 1     |
      | condition | order.orderTransition         | {"transition": "cancel"}          | 0     |
      | condition | order.orderPaymentTransition  | {"transition": "pay"}             | 1     |
      | condition | order.orderShippingTransition | {"transition": "ship"}            | 1     |
      | condition | order.orderInvoiceTransition  | {"transition": "invoice"}         | 1     |
      | condition | order.saleState               | {"saleState": "order"}            | 12    |
      | condition | order.carriers                | {"carriers": ["{carrier:Post}"]}  | 12    |
      | condition | order.carriers                | {"carriers": ["{carrier:DHL}"]}   | 0     |
      | condition | order.comment                 | {"commentAction": "create"}       | 1     |
      | condition | order.backendCreated          | {"backendCreated": false}         | 12    |
      | condition | order.backendCreated          | {"backendCreated": true}          | 0     |
      | condition | order.backendUpdated          | {}                                | 1     |
      | condition | order.stores                  | {"stores": ["{store:Austria}"]}   | 12    |
      | condition | order.stores                  | {"stores": ["{store:Germany}"]}   | 0     |
      | condition | payment.paymentTransition     | {"transition": "complete"}        | 1     |
      | condition | payment.paymentTransition     | {"transition": "refund"}          | 0     |
      | condition | payment.stores                | {"stores": ["{store:Austria}"]}   | 2     |
      | condition | payment.stores                | {"stores": ["{store:Germany}"]}   | 0     |
      | condition | shipment.shipmentTransition   | {"transition": "ship"}            | 1     |
      | condition | shipment.stores               | {"stores": ["{store:Austria}"]}   | 2     |
      | condition | invoice.invoiceTransition     | {"transition": "complete"}        | 1     |
      | condition | invoice.stores                | {"stores": ["{store:Austria}"]}   | 2     |

    # Requires 2027.1 (BC break, see branch 2027.x): state conditions compare the state at the time of the event
    @wip
    Examples:
      | kind      | type                          | configuration                     | mails |
      | condition | order.orderState              | {"orderState": "confirmed"}       | 3     |
      | condition | order.orderPaymentState       | {"orderPaymentState": "paid"}     | 8     |
      | condition | order.orderShippingState      | {"orderShippingState": "shipped"} | 6     |
      | condition | order.orderInvoiceState       | {"orderInvoiceState": "invoiced"} | 3     |
      | condition | payment.paymentState          | {"paymentState": "completed"}     | 1     |
      | condition | shipment.shipmentState        | {"shipmentState": "shipped"}      | 1     |
      | condition | invoice.invoiceState          | {"invoiceState": "complete"}      | 1     |

  Scenario Outline: The action "<type>" of a rule about an order, its payments, shipments and invoices
    Given the site has an active notification rule "Rule" with the <kind> "<type>" configured as <configuration>
    And the notification rule "Rule" has the condition "<condition>" configured as <condition configuration>
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    And the shop receives the payment of the order of "john@example.com"
    And the shop ships the order of "john@example.com"
    And the shop invoices the order of "john@example.com"
    Then 1 mail should have been sent
    And the mail to "john@example.com" should have the subject "Rule"
    And the mail to "john@example.com" should contain "Hi John Doe"

    Examples:
      | kind   | type                    | configuration                                                                                                                         | condition                     | condition configuration    |
      | action | order.mail              | {"mails": {"en": "{document:/en/mails/rule}"}}                                                                                        | order.orderTransition         | {"transition": "confirm"}  |
      | action | order.orderMail         | {"mails": {"en": "{document:/en/mails/rule}"}, "sendInvoices": false, "sendShipments": false}                                         | order.orderTransition         | {"transition": "confirm"}  |
      | action | order.storeMail         | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}}                                                                   | order.orderTransition         | {"transition": "confirm"}  |
      | action | order.storeOrderMail    | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}, "sendInvoices": false, "sendShipments": false}                    | order.orderTransition         | {"transition": "confirm"}  |
      | action | payment.mail            | {"mails": {"en": "{document:/en/mails/rule}"}}                                                                                        | payment.paymentTransition     | {"transition": "complete"} |
      | action | payment.orderMail       | {"mails": {"en": "{document:/en/mails/rule}"}, "sendInvoices": false, "sendShipments": false}                                         | payment.paymentTransition     | {"transition": "complete"} |
      | action | payment.storeMail       | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}}                                                                   | payment.paymentTransition     | {"transition": "complete"} |
      | action | payment.storeOrderMail  | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}, "sendInvoices": false, "sendShipments": false}                    | payment.paymentTransition     | {"transition": "complete"} |
      | action | shipment.mail           | {"mails": {"en": "{document:/en/mails/rule}"}}                                                                                        | shipment.shipmentTransition   | {"transition": "ship"}     |
      | action | shipment.orderMail      | {"mails": {"en": "{document:/en/mails/rule}"}, "sendInvoices": false, "sendShipments": false}                                         | shipment.shipmentTransition   | {"transition": "ship"}     |
      | action | shipment.storeMail      | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}}                                                                   | shipment.shipmentTransition   | {"transition": "ship"}     |
      | action | shipment.storeOrderMail | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}, "sendInvoices": false, "sendShipments": false}                    | shipment.shipmentTransition   | {"transition": "ship"}     |
      | action | invoice.mail            | {"mails": {"en": "{document:/en/mails/rule}"}}                                                                                        | invoice.invoiceTransition     | {"transition": "complete"} |
      | action | invoice.orderMail       | {"mails": {"en": "{document:/en/mails/rule}"}, "sendInvoices": false, "sendShipments": false}                                         | invoice.invoiceTransition     | {"transition": "complete"} |
      | action | invoice.storeMail       | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}}                                                                   | invoice.invoiceTransition     | {"transition": "complete"} |
      | action | invoice.storeOrderMail  | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}, "sendInvoices": false, "sendShipments": false}                    | invoice.invoiceTransition     | {"transition": "complete"} |

  Scenario Outline: The <kind> "<type>" with <configuration> of a rule about a quote
    Given the site has an active notification rule "Rule" with the <kind> "<type>" configured as <configuration>
    And the notification rule "Rule" <counterpart>
    When I request a quote from the cart
    Then I should be on the storefront route "coreshop_quote_detail"
    And <mails> mails should have been sent
    And <mails> mails should have been sent to "john@example.com"

    Examples:
      | kind      | type                  | configuration                                                       | counterpart                                                                     | mails |
      | condition | quote.quoteTransition | {"transition": "create"}                                            | sends the mail document "/en/mails/rule"                                        | 1     |
      | condition | quote.quoteState      | {"quoteState": "new"}                                               | sends the mail document "/en/mails/rule"                                        | 2     |
      | condition | quote.saleState       | {"saleState": "quote"}                                              | sends the mail document "/en/mails/rule"                                        | 2     |
      | condition | quote.carriers        | {"carriers": ["{carrier:DHL}"]}                                     | sends the mail document "/en/mails/rule"                                        | 2     |
      | condition | quote.carriers        | {"carriers": ["{carrier:Post}"]}                                    | sends the mail document "/en/mails/rule"                                        | 0     |
      | condition | quote.stores          | {"stores": ["{store:Austria}"]}                                     | sends the mail document "/en/mails/rule"                                        | 2     |
      | condition | quote.stores          | {"stores": ["{store:Germany}"]}                                     | sends the mail document "/en/mails/rule"                                        | 0     |
      | action    | quote.mail            | {"mails": {"en": "{document:/en/mails/rule}"}}                      | has the condition "quote.quoteTransition" configured as {"transition": "create"} | 1     |
      | action    | quote.storeMail       | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}} | has the condition "quote.quoteTransition" configured as {"transition": "create"} | 1     |

  Scenario Outline: The <kind> "<type>" with <configuration> of a rule about the customer's account
    Given the site has an active notification rule "Rule" with the <kind> "<type>" configured as <configuration>
    And the notification rule "Rule" <counterpart>
    When I log out of the storefront
    And I open the storefront route "coreshop_customer_password_reset_request"
    And I fill in "email" of the storefront form "coreshop" with "john@example.com"
    And I submit the storefront form "coreshop"
    Then <mails> mails should have been sent
    And <mails> mails should have been sent to "john@example.com"

    Examples:
      | kind      | type           | configuration                                                       | counterpart                                                                         | mails |
      | condition | user.userType  | {"userType": "password-reset"}                                      | sends the mail document "/en/mails/rule"                                            | 1     |
      | condition | user.userType  | {"userType": "register"}                                            | sends the mail document "/en/mails/rule"                                            | 0     |
      | condition | user.stores    | {"stores": ["{store:Austria}"]}                                     | sends the mail document "/en/mails/rule"                                            | 1     |
      | condition | user.stores    | {"stores": ["{store:Germany}"]}                                     | sends the mail document "/en/mails/rule"                                            | 0     |
      | action    | user.mail      | {"mails": {"en": "{document:/en/mails/rule}"}}                      | has the condition "user.userType" configured as {"userType": "password-reset"}      | 1     |
      | action    | user.storeMail | {"mails": {"{store:Austria}": {"en": "{document:/en/mails/rule}"}}} | has the condition "user.userType" configured as {"userType": "password-reset"}      | 1     |

  Scenario: Every condition and action type is covered
    Then every type of the "notification rule" registry should be covered by the examples of this feature
