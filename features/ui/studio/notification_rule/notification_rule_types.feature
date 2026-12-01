@ui_studio @notification_rule
Feature: Every condition and action of a notification rule in Pimcore Studio
    In order to rely on the rule editor
    As an administrator
    I want every condition and action type to be offered, added, saved and shown again

    # The types are the tagged services coreshop.notification_rule.condition and
    # coreshop.notification_rule.action, per notification type. The first scenarios fail when a
    # type is registered that the scenarios below do not cover yet.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store

    Scenario: The rule editor offers every registered condition and action for the notification type "order"
        Given the site has a notification rule "Round Trip" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        Then the opened rule should offer exactly these conditions:
            | order.orderInvoiceState       |
            | order.orderInvoiceTransition  |
            | order.orderPaymentState       |
            | order.orderPaymentTransition  |
            | order.orderShippingState      |
            | order.orderShippingTransition |
            | order.orderState              |
            | order.saleState               |
            | order.orderTransition         |
            | order.carriers                |
            | order.comment                 |
            | order.backendCreated          |
            | order.backendUpdated          |
            | order.stores                  |
        And the opened rule should offer exactly these actions:
            | order.orderMail      |
            | order.mail           |
            | order.storeMail      |
            | order.storeOrderMail |

    Scenario: The rule editor offers every registered condition and action for the notification type "shipment"
        Given the site has a notification rule "Round Trip" for "shipment"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        Then the opened rule should offer exactly these conditions:
            | shipment.shipmentState      |
            | shipment.shipmentTransition |
            | shipment.stores             |
        And the opened rule should offer exactly these actions:
            | shipment.orderMail      |
            | shipment.mail           |
            | shipment.storeMail      |
            | shipment.storeOrderMail |

    Scenario: The rule editor offers every registered condition and action for the notification type "invoice"
        Given the site has a notification rule "Round Trip" for "invoice"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        Then the opened rule should offer exactly these conditions:
            | invoice.invoiceState      |
            | invoice.invoiceTransition |
            | invoice.stores            |
        And the opened rule should offer exactly these actions:
            | invoice.orderMail      |
            | invoice.mail           |
            | invoice.storeMail      |
            | invoice.storeOrderMail |

    Scenario: The rule editor offers every registered condition and action for the notification type "payment"
        Given the site has a notification rule "Round Trip" for "payment"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        Then the opened rule should offer exactly these conditions:
            | payment.paymentState      |
            | payment.paymentTransition |
            | payment.stores            |
        And the opened rule should offer exactly these actions:
            | payment.orderMail      |
            | payment.mail           |
            | payment.storeMail      |
            | payment.storeOrderMail |

    Scenario: The rule editor offers every registered condition and action for the notification type "user"
        Given the site has a notification rule "Round Trip" for "user"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        Then the opened rule should offer exactly these conditions:
            | user.userType |
            | user.stores   |
        And the opened rule should offer exactly these actions:
            | user.mail      |
            | user.storeMail |

    Scenario: The rule editor offers every registered condition and action for the notification type "quote"
        Given the site has a notification rule "Round Trip" for "quote"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        Then the opened rule should offer exactly these conditions:
            | quote.saleState       |
            | quote.quoteState      |
            | quote.quoteTransition |
            | quote.carriers        |
            | quote.stores          |
        And the opened rule should offer exactly these actions:
            | quote.mail      |
            | quote.storeMail |

    Scenario: Every condition and action for the notification type "order" survives saving and reloading
        Given the site has a notification rule "Round Trip" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        And I add these conditions and actions:
            | kind      | type                          | mandatory fields |
            | condition | order.orderInvoiceState       |                  |
            | condition | order.orderInvoiceTransition  |                  |
            | condition | order.orderPaymentState       |                  |
            | condition | order.orderPaymentTransition  |                  |
            | condition | order.orderShippingState      |                  |
            | condition | order.orderShippingTransition |                  |
            | condition | order.orderState              |                  |
            | condition | order.saleState               |                  |
            | condition | order.orderTransition         |                  |
            | condition | order.carriers                |                  |
            | condition | order.comment                 |                  |
            | condition | order.backendCreated          |                  |
            | condition | order.backendUpdated          |                  |
            | condition | order.stores                  |                  |
            | action    | order.orderMail               |                  |
            | action    | order.mail                    |                  |
            | action    | order.storeMail               |                  |
            | action    | order.storeOrderMail          |                  |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have these conditions and actions:
            | kind      | type                          |
            | condition | order.orderInvoiceState       |
            | condition | order.orderInvoiceTransition  |
            | condition | order.orderPaymentState       |
            | condition | order.orderPaymentTransition  |
            | condition | order.orderShippingState      |
            | condition | order.orderShippingTransition |
            | condition | order.orderState              |
            | condition | order.saleState               |
            | condition | order.orderTransition         |
            | condition | order.carriers                |
            | condition | order.comment                 |
            | condition | order.backendCreated          |
            | condition | order.backendUpdated          |
            | condition | order.stores                  |
            | action    | order.orderMail               |
            | action    | order.mail                    |
            | action    | order.storeMail               |
            | action    | order.storeOrderMail          |
        And the stored notification rule "Round Trip" should have these conditions and actions:
            | kind      | type                          |
            | condition | order.orderInvoiceState       |
            | condition | order.orderInvoiceTransition  |
            | condition | order.orderPaymentState       |
            | condition | order.orderPaymentTransition  |
            | condition | order.orderShippingState      |
            | condition | order.orderShippingTransition |
            | condition | order.orderState              |
            | condition | order.saleState               |
            | condition | order.orderTransition         |
            | condition | order.carriers                |
            | condition | order.comment                 |
            | condition | order.backendCreated          |
            | condition | order.backendUpdated          |
            | condition | order.stores                  |
            | action    | order.orderMail               |
            | action    | order.mail                    |
            | action    | order.storeMail               |
            | action    | order.storeOrderMail          |

    Scenario: Every condition and action for the notification type "shipment" survives saving and reloading
        Given the site has a notification rule "Round Trip" for "shipment"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        And I add these conditions and actions:
            | kind      | type                        | mandatory fields |
            | condition | shipment.shipmentState      |                  |
            | condition | shipment.shipmentTransition |                  |
            | condition | shipment.stores             |                  |
            | action    | shipment.orderMail          |                  |
            | action    | shipment.mail               |                  |
            | action    | shipment.storeMail          |                  |
            | action    | shipment.storeOrderMail     |                  |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have these conditions and actions:
            | kind      | type                        |
            | condition | shipment.shipmentState      |
            | condition | shipment.shipmentTransition |
            | condition | shipment.stores             |
            | action    | shipment.orderMail          |
            | action    | shipment.mail               |
            | action    | shipment.storeMail          |
            | action    | shipment.storeOrderMail     |
        And the stored notification rule "Round Trip" should have these conditions and actions:
            | kind      | type                        |
            | condition | shipment.shipmentState      |
            | condition | shipment.shipmentTransition |
            | condition | shipment.stores             |
            | action    | shipment.orderMail          |
            | action    | shipment.mail               |
            | action    | shipment.storeMail          |
            | action    | shipment.storeOrderMail     |

    Scenario: Every condition and action for the notification type "invoice" survives saving and reloading
        Given the site has a notification rule "Round Trip" for "invoice"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        And I add these conditions and actions:
            | kind      | type                      | mandatory fields |
            | condition | invoice.invoiceState      |                  |
            | condition | invoice.invoiceTransition |                  |
            | condition | invoice.stores            |                  |
            | action    | invoice.orderMail         |                  |
            | action    | invoice.mail              |                  |
            | action    | invoice.storeMail         |                  |
            | action    | invoice.storeOrderMail    |                  |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have these conditions and actions:
            | kind      | type                      |
            | condition | invoice.invoiceState      |
            | condition | invoice.invoiceTransition |
            | condition | invoice.stores            |
            | action    | invoice.orderMail         |
            | action    | invoice.mail              |
            | action    | invoice.storeMail         |
            | action    | invoice.storeOrderMail    |
        And the stored notification rule "Round Trip" should have these conditions and actions:
            | kind      | type                      |
            | condition | invoice.invoiceState      |
            | condition | invoice.invoiceTransition |
            | condition | invoice.stores            |
            | action    | invoice.orderMail         |
            | action    | invoice.mail              |
            | action    | invoice.storeMail         |
            | action    | invoice.storeOrderMail    |

    Scenario: Every condition and action for the notification type "payment" survives saving and reloading
        Given the site has a notification rule "Round Trip" for "payment"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        And I add these conditions and actions:
            | kind      | type                      | mandatory fields |
            | condition | payment.paymentState      |                  |
            | condition | payment.paymentTransition |                  |
            | condition | payment.stores            |                  |
            | action    | payment.orderMail         |                  |
            | action    | payment.mail              |                  |
            | action    | payment.storeMail         |                  |
            | action    | payment.storeOrderMail    |                  |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have these conditions and actions:
            | kind      | type                      |
            | condition | payment.paymentState      |
            | condition | payment.paymentTransition |
            | condition | payment.stores            |
            | action    | payment.orderMail         |
            | action    | payment.mail              |
            | action    | payment.storeMail         |
            | action    | payment.storeOrderMail    |
        And the stored notification rule "Round Trip" should have these conditions and actions:
            | kind      | type                      |
            | condition | payment.paymentState      |
            | condition | payment.paymentTransition |
            | condition | payment.stores            |
            | action    | payment.orderMail         |
            | action    | payment.mail              |
            | action    | payment.storeMail         |
            | action    | payment.storeOrderMail    |

    Scenario: Every condition and action for the notification type "user" survives saving and reloading
        Given the site has a notification rule "Round Trip" for "user"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        And I add these conditions and actions:
            | kind      | type           | mandatory fields |
            | condition | user.userType  |                  |
            | condition | user.stores    |                  |
            | action    | user.mail      |                  |
            | action    | user.storeMail |                  |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have these conditions and actions:
            | kind      | type           |
            | condition | user.userType  |
            | condition | user.stores    |
            | action    | user.mail      |
            | action    | user.storeMail |
        And the stored notification rule "Round Trip" should have these conditions and actions:
            | kind      | type           |
            | condition | user.userType  |
            | condition | user.stores    |
            | action    | user.mail      |
            | action    | user.storeMail |

    Scenario: Every condition and action for the notification type "quote" survives saving and reloading
        Given the site has a notification rule "Round Trip" for "quote"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Round Trip" in the CoreShop notification rules panel
        And I add these conditions and actions:
            | kind      | type                  | mandatory fields |
            | condition | quote.saleState       |                  |
            | condition | quote.quoteState      |                  |
            | condition | quote.quoteTransition |                  |
            | condition | quote.carriers        |                  |
            | condition | quote.stores          |                  |
            | action    | quote.mail            |                  |
            | action    | quote.storeMail       |                  |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have these conditions and actions:
            | kind      | type                  |
            | condition | quote.saleState       |
            | condition | quote.quoteState      |
            | condition | quote.quoteTransition |
            | condition | quote.carriers        |
            | condition | quote.stores          |
            | action    | quote.mail            |
            | action    | quote.storeMail       |
        And the stored notification rule "Round Trip" should have these conditions and actions:
            | kind      | type                  |
            | condition | quote.saleState       |
            | condition | quote.quoteState      |
            | condition | quote.quoteTransition |
            | condition | quote.carriers        |
            | condition | quote.stores          |
            | action    | quote.mail            |
            | action    | quote.storeMail       |
