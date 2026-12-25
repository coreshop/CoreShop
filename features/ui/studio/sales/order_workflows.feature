@ui_studio @order
Feature: Working on an order in Pimcore Studio
    In order to process an order
    As an administrator
    I want to change its states, add payments, shipments, invoices and comments

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the carrier has the tax rule group "AT"
        And the site has a product "T-Shirt" priced at 2000
        And the product has the tax rule group "AT"
        And the site has a product "Hat" priced at 1000
        And the product has the tax rule group "AT"
        And the site has a payment provider "Bankwire" using factory "Bankwire"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I add the product "T-Shirt" x 2 to my cart
        And I add the product "Hat" to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I create an order from my cart
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Cancelling an order
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        Then the opened sale should offer the order transitions "cancel"
        When I apply the order transition "cancel" to the opened sale
        Then the opened sale should have the states:
            | order | cancelled |
        And the opened sale should offer the order transitions ""
        And the stored order of "john@example.com" should have these values:
            | orderState | cancelled |

    Scenario: Paying an order in full
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        Then it should be possible to create a payment for the opened sale
        When I create a payment for the opened sale with:
            | paymentProvider | Bankwire |
            | amount          | 72       |
        Then the opened sale should list these payments:
            | provider | amount  | state      |
            | Bankwire | 72,00 € | Processing |
        And payment 1 of the opened sale should offer the transitions "cancel, complete"
        And the details of payment 1 of the opened sale should show:
            | provider | Bankwire |
            | amount   | 72,00 €  |
        And the stored order of "john@example.com" should have the payments:
            | provider | amount | state      |
            | Bankwire | 7200   | processing |
        When I apply the transition "complete" to payment 1 of the opened sale
        Then the opened sale should list these payments:
            | provider | amount  | state     |
            | Bankwire | 72,00 € | Completed |
        And the opened sale should have the states:
            | order   | confirmed |
            | payment | paid      |
        And payment 1 of the opened sale should offer the transitions "refund"
        And the stored order of "john@example.com" should have the payments:
            | provider | amount | state     |
            | Bankwire | 7200   | completed |
        And the stored order of "john@example.com" should have these values:
            | orderState   | confirmed |
            | paymentState | paid      |

    # The unpaid amount (7200 in the smallest unit) is shown as the decimal amount of the configured
    # decimal factor, which the API converts back when the payment is created.
    Scenario: The unpaid amount of the order is prefilled for a payment
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        And I open the dialog to create a payment for the opened sale
        Then the "amount" field should be "72"

    Scenario: Paying a part of an order
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        And I create a payment for the opened sale with:
            | paymentProvider | Bankwire |
            | amount          | 30       |
        And I apply the transition "complete" to payment 1 of the opened sale
        Then the opened sale should have the states:
            | payment | partially_paid |
        And the stored order of "john@example.com" should have these values:
            | paymentState | partially_paid |

    Scenario: Cancelling a payment
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        And I create a payment for the opened sale with:
            | paymentProvider | Bankwire |
            | amount          | 72       |
        And I apply the transition "cancel" to payment 1 of the opened sale
        Then the opened sale should list these payments:
            | provider | state     |
            | Bankwire | Cancelled |
        And the stored order of "john@example.com" should have the payments:
            | provider | amount | state     |
            | Bankwire | 7200   | cancelled |
        And the stored order of "john@example.com" should have these values:
            | paymentState | awaiting_payment |

    Scenario: The carrier of the order is preselected for a shipment
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        And I open the dialog to create a shipment for the opened sale
        Then the "carrier" field should be "Post"

    Scenario: Shipping an order in two parts
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        Then it should be possible to create a shipment for the opened sale
        When I create a shipment for the opened sale with:
            | carrier           | Post    |
            | trackingCode      | TRACK-1 |
            | items[1].quantity | 1       |
            | items[2].quantity | 0       |
        Then the opened sale should list these shipments:
            | carrierName | trackingCode | state              |
            | Post        | TRACK-1      | Preparing Shipment |
        And shipment 1 of the opened sale should offer the transitions "cancel, ship"
        And the details of shipment 1 of the opened sale should show:
            | trackingCode | TRACK-1     |
            | carrier      | Post        |
            | items        | T-Shirt x 1 |
        When I apply the transition "ship" to shipment 1 of the opened sale
        Then the opened sale should list these shipments:
            | trackingCode | state   |
            | TRACK-1      | Shipped |
        And the opened sale should have the states:
            | shipping | partially_shipped |
        And the stored order of "john@example.com" should have the shipments:
            | state   | items       | trackingCode |
            | shipped | T-Shirt x 1 | TRACK-1      |
        When I create a shipment for the opened sale with:
            | carrier      | Post    |
            | trackingCode | TRACK-2 |
        Then the opened sale should list these shipments:
            | trackingCode | state              |
            | TRACK-2      | Preparing Shipment |
            | TRACK-1      | Shipped            |
        And the state of shipment 2 of the opened sale should not be changeable
        When I apply the transition "ship" to shipment 1 of the opened sale
        Then the opened sale should have the states:
            | shipping | shipped |
        And it should not be possible to create a shipment for the opened sale
        And the stored order of "john@example.com" should have the shipments:
            | state   | items              | trackingCode |
            | shipped | T-Shirt x 1        | TRACK-1      |
            | shipped | T-Shirt x 1, Hat x 1 | TRACK-2    |
        And the stored order of "john@example.com" should have these values:
            | shippingState | shipped |

    Scenario: Invoicing an order in two parts
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        Then it should be possible to create an invoice for the opened sale
        When I create an invoice for the opened sale with:
            | items[1].quantity | 2 |
            | items[2].quantity | 0 |
        Then the opened sale should list these invoices:
            | totalNet | totalGross | state                  |
            | 50,00 €  | 60,00 €    | Invoice in Preparation |
        And invoice 1 of the opened sale should offer the transitions "cancel, complete"
        And the details of invoice 1 of the opened sale should show:
            | totalNet   | 50,00 €     |
            | totalGross | 60,00 €     |
            | items      | T-Shirt x 2 |
        When I apply the transition "complete" to invoice 1 of the opened sale
        Then the opened sale should list these invoices:
            | totalGross | state    |
            | 60,00 €    | Complete |
        And the opened sale should have the states:
            | invoice | partially_invoiced |
        When I create an invoice for the opened sale
        And I apply the transition "complete" to invoice 1 of the opened sale
        Then the opened sale should list these invoices:
            | totalNet | totalGross | state    |
            | 10,00 €  | 12,00 €    | Complete |
            | 50,00 €  | 60,00 €    | Complete |
        And the opened sale should have the states:
            | invoice | invoiced |
        And it should not be possible to create an invoice for the opened sale
        And the stored order of "john@example.com" should have the invoices:
            | state    | items       | total | totalNet |
            | complete | T-Shirt x 2 | 6000  | 5000     |
            | complete | Hat x 1     | 1200  | 1000     |
        And the stored order of "john@example.com" should have these values:
            | invoiceState | invoiced |

    Scenario: Commenting on an order
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        And I add the comment "Please wrap it as a gift" to the opened sale
        And I add the comment "Ships tomorrow" to the opened sale and send it to the customer
        Then the opened sale should have the comments "Please wrap it as a gift, Ships tomorrow"
        And the comment "Ships tomorrow" of the opened sale should say that it has been sent to the customer
        And the stored order of "john@example.com" should have the comments "Please wrap it as a gift, Ships tomorrow"
        And the comment "Ships tomorrow" of the stored order of "john@example.com" should be marked to be sent to the customer
        When I delete the comment "Please wrap it as a gift" of the opened sale
        Then the opened sale should have the comments "Ships tomorrow"
        And the stored order of "john@example.com" should have the comments "Ships tomorrow"
        When I reload the opened sale
        Then the opened sale should have the comments "Ships tomorrow"

    Scenario: A shipment needs at least one item
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        And I try to create a shipment for the opened sale with:
            | carrier           | Post |
            | items[1].quantity | 0    |
            | items[2].quantity | 0    |
        Then Studio should have told me "Please select items to ship"
        And the stored order of "john@example.com" should have no shipments
        When I close the dialog
        Then the opened sale should list no shipments
