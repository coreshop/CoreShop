@ui_studio @order
Feature: The detail view of an order in Pimcore Studio
    In order to handle an order
    As an administrator
    I want to see everything about it in one place

    Background:
        Given the site operates on a store in "Austria"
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
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I add the product "T-Shirt" x 2 to my cart
        And I add the product "Hat" to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I create an order from my cart
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Every block of the detail view shows the order
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        Then the opened sale should be the order "1"
        And the opened sale should show:
            | total    | 72,00 € |
            | products | 2       |
            | store    | Austria |
        And the opened sale should list these products:
            | productName | priceNet | price   | quantity | totalNet | total   |
            | T-Shirt     | 20,00 €  | 24,00 € | 2        | 40,00 €  | 48,00 € |
            | Hat         | 10,00 €  | 12,00 € | 1        | 10,00 €  | 12,00 € |
        And the opened sale should have the summary:
            | shipping          | 12,00 € |
            | total_tax         | 12,00 € |
            | total_without_tax | 60,00 € |
            | total             | 72,00 € |
        And the opened sale should show the customer "John Doe" with the email "john@example.com"
        And the shipping address of the opened sale should be "Freiung 4600 Austria"
        And the invoice address of the opened sale should be "Freiung 4600 Austria"
        And the opened sale should have the state history "State: State changed from Initialized to New, Type: State changed from Cart to Order"
        And the opened sale should list no payments
        And the opened sale should list no shipments
        And the opened sale should list no invoices
        And the opened sale should list no mails
        And the opened sale should have the comments ""
        And the stored order of "john@example.com" should have these values:
            | orderNumber      | 1                |
            | orderState       | new              |
            | paymentState     | awaiting_payment |
            | shippingState    | new              |
            | invoiceState     | new              |
            | total            | 7200             |
            | shipping         | 1200             |
            | store.name       | Austria          |
            | carrier.identifier | Post           |
        And the stored order of "john@example.com" should have the items:
            | product | quantity | total |
            | T-Shirt | 2        | 4800  |
            | Hat     | 1        | 1200  |
