@ui @notification
Feature: Recipients, language and attachments of the mails of notification rules
  In order to send each mail to the right people in the right language
  As a shop owner
  I want the mail document and the rule to decide who gets a mail, in which language and with which documents

  # A mail action sends the document of the language of the notification (the order's language, the language the
  # customer used) to the recipient of the notification (the customer) plus the recipients of the document itself
  # (to, cc, bcc); "do not send to the designated recipient" leaves the customer out. A language without document
  # sends nothing (no fallback). The order mail actions attach the completed invoices and the shipped shipments as
  # PDF when asked to.

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the country "Austria" is called "Österreich" in "de"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the carrier "Post" is called "Post" in "de"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has the mail document "/en/mails/order" with the subject "Order {{ orderNumber }}" and the text "<p>Hi {{ firstname }}, thank you for order {{ orderNumber }}.</p>"
    And the site has the mail document "/de/mails/order" with the subject "Bestellung {{ orderNumber }}" and the text "<p>Hallo {{ firstname }}, danke für die Bestellung {{ orderNumber }}.</p>"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart
    And the site has an active notification rule "Order placed" with the condition "order.orderTransition" configured as {"transition": "confirm"}

  Scenario: The recipients of the document get the mail too, the blind copy unseen by the customer
    Given the notification rule "Order placed" has the action "order.mail" configured as {"mails": {"en": "{document:/en/mails/order}"}}
    And the mail document "/en/mails/order" has these values:
      | to      | sales@example.com   |
      | cc      | office@example.com  |
      | bcc     | archive@example.com |
      | replyTo | help@example.com    |
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the mails should be:
      | to                                  | cc                 | bcc                 | from             | subject |
      | john@example.com, sales@example.com | office@example.com | archive@example.com | shop@example.com | Order 1 |
    And the mail to "archive@example.com" should contain "Hi John, thank you for order 1."

  Scenario: A rule that must not mail the customer sends the mail to the recipients of the document only
    Given the notification rule "Order placed" has the action "order.mail" configured as {"mails": {"en": "{document:/en/mails/order}"}, "doNotSendToDesignatedRecipient": true}
    And the mail document "/en/mails/order" has these values:
      | to | sales@example.com |
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the mails should be:
      | to                | subject |
      | sales@example.com | Order 1 |
    And no mail should have been sent to "john@example.com"

  Scenario: The order mail of a rule that must not mail the customer goes to the recipients of the document only
    Given the notification rule "Order placed" has the action "order.orderMail" configured as {"mails": {"en": "{document:/en/mails/order}"}, "doNotSendToDesignatedRecipient": true}
    And the mail document "/en/mails/order" has these values:
      | to | sales@example.com |
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the mails should be:
      | to                | subject |
      | sales@example.com | Order 1 |

  Scenario: An inactive rule sends nothing
    Given the notification rule "Order placed" has the action "order.mail" configured as {"mails": {"en": "{document:/en/mails/order}"}}
    And the site has a notification rule "Inactive" for "order"
    And the notification rule "Inactive" has the action "order.mail" configured as {"mails": {"en": "{document:/en/mails/order}"}}
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the mails should be:
      | to               | subject |
      | john@example.com | Order 1 |

  Scenario: An order placed in German gets the German document
    Given the notification rule "Order placed" has the action "order.mail" configured as {"mails": {"en": "{document:/en/mails/order}", "de": "{document:/de/mails/order}"}}
    When I open the storefront path "/de/shop/cart"
    And I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the mails should be:
      | to               | subject      |
      | john@example.com | Bestellung 1 |
    And the mail to "john@example.com" should contain "Hallo John, danke für die Bestellung 1."

  Scenario: An order in a language the rule has no document for gets no mail
    Given the notification rule "Order placed" has the action "order.mail" configured as {"mails": {"de": "{document:/de/mails/order}"}}
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    Then the stored order of "john@example.com" should have these values:
      | localeCode | en |
    And no mail should have been sent

  Scenario: The order mail attaches the completed invoices and the shipped shipments
    Given the site has an active notification rule "Invoiced" with the condition "order.orderInvoiceTransition" configured as {"transition": "invoice"}
    And the notification rule "Invoiced" has the action "order.orderMail" configured as {"mails": {"en": "{document:/en/mails/order}"}, "sendInvoices": true, "sendShipments": true}
    When I check out with the carrier "Post" and the payment provider "Bankwire"
    And the shop receives the payment of the order of "john@example.com"
    And the shop ships the order of "john@example.com"
    And the shop invoices the order of "john@example.com"
    Then 1 mail should have been sent to "john@example.com"
    And the mail to "john@example.com" should have the attachments "invoice-1.pdf, shipment-1.pdf"
