@ui_studio @notification_rule
Feature: Managing notification rules in Pimcore Studio
    In order to inform customers and staff about what happens in the shop
    As an administrator
    I want to create, edit and delete notification rules in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store

    Scenario: Creating a notification rule
        Given I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I create "Order Confirmation" in the CoreShop notification rules panel
        Then the CoreShop notification rules panel should have "Order Confirmation" opened
        And the CoreShop notification rules panel should list "Order Confirmation"
        And the "name" field should be "Order Confirmation"
        And there should be a stored notification rule "Order Confirmation"

    Scenario: A notification rule needs a name
        Given I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I try to create an entry without a name in the CoreShop notification rules panel
        Then the dialog should tell me "Name is required"

    Scenario: Choosing what a new notification rule is about
        Given I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I create "Order Confirmation" in the CoreShop notification rules panel
        And I select "Order" in the "type" field
        And I switch on the "active" field
        And I add the condition "order.orderTransition"
        And I configure condition 1 with:
            | transition | Confirm |
        And I save the opened entry
        And I reload the opened entry
        And I open the "settings" tab of the form
        Then the "type" field should be "Order"
        And the "active" field should be switched on
        And the opened rule should have the conditions "order.orderTransition"
        And condition 1 should be configured with:
            | transition | Confirm |
        And the stored notification rule "Order Confirmation" should have:
            | type   | order |
            | active | true  |
        And the stored notification rule "Order Confirmation" should have the conditions "order.orderTransition"
        And condition 1 of the stored notification rule "Order Confirmation" should be configured with:
            | transition | confirm |

    Scenario: Editing the settings of a notification rule
        Given the site has a notification rule "Order Confirmation" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        And I set the "name" field to "Order Confirmed"
        And I switch on the "active" field
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "Order Confirmed"
        And the "active" field should be switched on
        And the "type" field should be "Order"
        And the CoreShop notification rules panel should list "Order Confirmed"
        And the stored notification rule "Order Confirmed" should have:
            | active | true  |
            | type   | order |

    Scenario: Changing what a notification rule is about removes its conditions and actions
        Given the site has a notification rule "Order Confirmation" for "order"
        And the notification rule "Order Confirmation" has a condition "order.orderState" configured with:
            | orderState | confirmed |
        And the notification rule "Order Confirmation" has an action "order.mail" configured with:
            | doNotSendToDesignatedRecipient | false |
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        Then the opened rule should have the conditions "order.orderState"
        When I open the "settings" tab of the form
        And I select "Shipment" in the "type" field
        Then the opened rule should have no conditions
        And the opened rule should have no actions
        And the opened rule should offer exactly these conditions:
            | shipment.shipmentState      |
            | shipment.shipmentTransition |
            | shipment.stores             |
        When I save the opened entry
        Then the stored notification rule "Order Confirmation" should have:
            | type | shipment |
        And the stored notification rule "Order Confirmation" should have no conditions
        And the stored notification rule "Order Confirmation" should have no actions

    Scenario: Seeing the configuration of an existing notification rule
        Given the site has a carrier "Post"
        And the site has a notification rule "Order Confirmation" for "order"
        And the notification rule "Order Confirmation" is active
        And the notification rule "Order Confirmation" has a condition "order.orderState" configured with:
            | orderState | confirmed |
        And the notification rule "Order Confirmation" has a condition "order.orderPaymentTransition" configured with:
            | transition | pay |
        And the notification rule "Order Confirmation" has a condition "order.comment" configured with:
            | commentAction | create |
        And the notification rule "Order Confirmation" has a condition "order.backendCreated" configured with:
            | backendCreated | true |
        And the notification rule "Order Confirmation" has an action "order.orderMail" configured with:
            | sendInvoices                   | true  |
            | sendShipments                  | false |
            | doNotSendToDesignatedRecipient | true  |
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        Then the "type" field should be "Order"
        And the "active" field should be switched on
        And the opened rule should have the conditions "order.orderState, order.orderPaymentTransition, order.comment, order.backendCreated"
        And condition 1 should be configured with:
            | orderState | Confirmed |
        And condition 2 should be configured with:
            | transition | Pay |
        And condition 3 should be configured with:
            | commentAction | create |
        And condition 4 should be configured with:
            | backendCreated | on |
        And the opened rule should have the actions "order.orderMail"
        And action 1 should be configured with:
            | sendInvoices                   | on  |
            | sendShipments                  | off |
            | doNotSendToDesignatedRecipient | on  |

    Scenario: Reacting to the states and transitions of an order
        Given the site has a carrier "Post"
        And the site has a notification rule "Order Confirmation" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        And I add the condition "order.orderState"
        And I configure condition 1 with:
            | orderState | Confirmed |
        And I add the condition "order.orderTransition"
        And I configure condition 2 with:
            | transition | Cancel |
        And I add the condition "order.orderPaymentState"
        And I configure condition 3 with:
            | orderPaymentState | Paid |
        And I add the condition "order.orderShippingTransition"
        And I configure condition 4 with:
            | transition | Ship |
        And I add the condition "order.saleState"
        And I configure condition 5 with:
            | saleState | Order |
        And I add the condition "order.carriers"
        And I configure condition 6 with:
            | carriers | Post |
        And I add the condition "order.comment"
        And I configure condition 7 with:
            | commentAction | create |
        And I add the condition "order.backendCreated"
        And I configure condition 8 with:
            | backendCreated | on |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "order.orderState, order.orderTransition, order.orderPaymentState, order.orderShippingTransition, order.saleState, order.carriers, order.comment, order.backendCreated"
        And condition 1 should be configured with:
            | orderState | Confirmed |
        And condition 2 should be configured with:
            | transition | Cancel |
        And condition 3 should be configured with:
            | orderPaymentState | Paid |
        And condition 4 should be configured with:
            | transition | Ship |
        And condition 5 should be configured with:
            | saleState | Order |
        And condition 6 should be configured with:
            | carriers | Post |
        And condition 7 should be configured with:
            | commentAction | create |
        And condition 8 should be configured with:
            | backendCreated | on |
        And condition 1 of the stored notification rule "Order Confirmation" should be configured with:
            | orderState | confirmed |
        And condition 2 of the stored notification rule "Order Confirmation" should be configured with:
            | transition | cancel |
        And condition 3 of the stored notification rule "Order Confirmation" should be configured with:
            | orderPaymentState | paid |
        And condition 4 of the stored notification rule "Order Confirmation" should be configured with:
            | transition | ship |
        And condition 5 of the stored notification rule "Order Confirmation" should be configured with:
            | saleState | order |
        And condition 6 of the stored notification rule "Order Confirmation" should be configured with:
            | carriers | Post |
        And condition 7 of the stored notification rule "Order Confirmation" should be configured with:
            | commentAction | create |
        And condition 8 of the stored notification rule "Order Confirmation" should be configured with:
            | backendCreated | true |

    Scenario Outline: Reacting to the <field> of a <notification type>
        Given the site has a notification rule "Notification" for "<notification type>"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Notification" in the CoreShop notification rules panel
        And I add the condition "<type>"
        And I set the "<field>" field of condition 1 to "<value>"
        And I save the opened entry
        And I reload the opened entry
        Then the "<field>" field of condition 1 should be "<value>"
        And condition 1 of the stored notification rule "Notification" should be configured with:
            | <field> | <stored value> |

        Examples:
            | notification type | type                        | field         | value          | stored value   |
            | shipment          | shipment.shipmentState      | shipmentState | Shipped        | shipped        |
            | shipment          | shipment.shipmentTransition | transition    | Ship           | ship           |
            | invoice           | invoice.invoiceState        | invoiceState  | Complete       | complete       |
            | invoice           | invoice.invoiceTransition   | transition    | Complete       | complete       |
            | payment           | payment.paymentState        | paymentState  | Completed      | completed      |
            | payment           | payment.paymentTransition   | transition    | Refund         | refund         |
            | quote             | quote.quoteState            | quoteState    | New            | new            |
            | quote             | quote.quoteTransition       | transition    | Create         | create         |
            | user              | user.userType               | userType      | Password Reset | password-reset |

    Scenario: Restricting a notification rule to stores
        Given the site has a notification rule "Order Confirmation" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        And I add the condition "order.stores"
        And I configure condition 1 with:
            | stores | Austria |
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | stores | Austria |
        And condition 1 of the stored notification rule "Order Confirmation" should be configured with:
            | stores | Austria |

    Scenario: Sending a mail with a document per language
        Given the site has an email document "order-confirmation-en"
        And the site has an email document "order-confirmation-de"
        And the site has a notification rule "Order Confirmation" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        And I add the action "order.mail"
        And I configure action 1 with:
            | mails.en                       | /order-confirmation-en |
            | doNotSendToDesignatedRecipient | on                     |
        And I open the "de" tab of action 1
        And I configure action 1 with:
            | mails.de | /order-confirmation-de |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the actions "order.mail"
        And action 1 should be configured with:
            | mails.en                       | /order-confirmation-en |
            | doNotSendToDesignatedRecipient | on                     |
        When I open the "de" tab of action 1
        Then action 1 should be configured with:
            | mails.de | /order-confirmation-de |
        And action 1 of the stored notification rule "Order Confirmation" should be configured with:
            | [mails][en]                    | /^\d+$/ |
            | [mails][de]                    | /^\d+$/ |
            | doNotSendToDesignatedRecipient | true    |

    Scenario: Sending an order mail with invoices and shipments
        Given the site has an email document "order-confirmation-en"
        And the site has a notification rule "Order Confirmation" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        And I add the action "order.orderMail"
        And I configure action 1 with:
            | mails.en      | /order-confirmation-en |
            | sendInvoices  | on                     |
            | sendShipments | on                     |
        And I save the opened entry
        And I reload the opened entry
        Then action 1 should be configured with:
            | mails.en                       | /order-confirmation-en |
            | sendInvoices                   | on                     |
            | sendShipments                  | on                     |
            | doNotSendToDesignatedRecipient | off                    |
        And action 1 of the stored notification rule "Order Confirmation" should be configured with:
            | [mails][en]   | /^\d+$/ |
            | sendInvoices  | true    |
            | sendShipments | true    |

    Scenario: Sending a mail with a document per store and language
        Given the site has an email document "order-confirmation-en"
        And the site has a notification rule "Order Confirmation" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        And I add the action "order.storeMail"
        And I configure action 1 with:
            | mails.Austria.en | /order-confirmation-en |
        And I save the opened entry
        And I reload the opened entry
        Then action 1 should be configured with:
            | mails.Austria.en | /order-confirmation-en |
        And the stored notification rule "Order Confirmation" should have the actions "order.storeMail"

    Scenario: A store based order mail can send invoices and shipments
        Given the site has a notification rule "Order Confirmation" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        And I add the action "order.storeOrderMail"
        And I configure action 1 with:
            | sendInvoices  | on |
            | sendShipments | on |
        And I save the opened entry
        And I reload the opened entry
        Then action 1 should be configured with:
            | sendInvoices  | on |
            | sendShipments | on |
        And action 1 of the stored notification rule "Order Confirmation" should be configured with:
            | sendInvoices  | true |
            | sendShipments | true |

    Scenario: Deleting a notification rule
        Given the site has a notification rule "Order Confirmation" for "order"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop notification rules panel
        And I open "Order Confirmation" in the CoreShop notification rules panel
        And I delete "Order Confirmation" in the CoreShop notification rules panel
        Then the CoreShop notification rules panel should not list "Order Confirmation"
        And the CoreShop notification rules panel should not have "Order Confirmation" opened
        And there should be no stored notification rule "Order Confirmation"
