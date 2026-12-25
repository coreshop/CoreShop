@ui_studio @order_creation
Feature: Creating orders and carts in Pimcore Studio
    In order to take orders on the phone
    As an administrator
    I want to create an order or a cart for a customer

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a carrier "Post" and ships for 10 in currency "EUR"
        And the carrier has the tax rule group "AT"
        And the site has a product "T-Shirt" with key "t-shirt"
        And the product is priced at 2000 for store "Austria"
        And the product has the tax rule group "AT"
        And the site has a product "Hat" with key "hat"
        And the product is priced at 1000 for store "Austria"
        And the product has the tax rule group "AT"
        And the site has a payment provider "Bankwire" using factory "Bankwire"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating an order for a customer
        When I open "CoreShop > Order > Create Order" in the main navigation
        And I pick "/john-example.com" in the element selector
        Then the new sale should be for the customer "John Doe" with the email "john@example.com"
        And the "address" step of the new sale should be disabled
        And it should not be possible to create the new sale
        When I select "Austria" in the "store" field
        And I select "EURO" in the "currency" field
        And I select "en" in the "localeCode" field
        And I add the products "/t-shirt, /hat" to the new sale
        And I change the quantity of "T-Shirt" in the new sale to 2
        Then the new sale should list these products:
            | productName | quantity | price   | total   |
            | T-Shirt     | 2        | 24,00 € | 48,00 € |
            | Hat         | 1        | 12,00 € | 12,00 € |
        And the "address" step of the new sale should be enabled
        And the "shipping" step of the new sale should be disabled
        When I select "Freiung 9-11/N3, 4600 Wels" in the "shippingAddress" field
        And I select "Freiung 9-11/N3, 4600 Wels" in the "invoiceAddress" field
        Then the "shipping" step of the new sale should be enabled
        When I select "Post" in the "carrier" field
        Then the new sale should show the shipping price "12,00 €"
        When I select "Bankwire" in the "paymentProvider" field
        Then the new sale should have the summary:
            | subtotal             | 60,00 € |
            | subtotal_without_tax | 50,00 € |
            | subtotal_tax         | 10,00 € |
            | shipping             | 12,00 € |
            | shipping_without_tax | 10,00 € |
            | shipping_tax         | 2,00 €  |
            | total_without_tax    | 60,00 € |
            | total_tax            | 12,00 € |
            | total                | 72,00 € |
        And it should be possible to create the new sale
        When I create the new sale as an order
        Then Studio should confirm that an order has been created
        And there should be 1 stored order of "john@example.com"
        And the stored order of "john@example.com" should have these values:
            | orderState                 | confirmed        |
            | paymentState               | awaiting_payment |
            | total                      | 7200     |
            | shipping                   | 1200     |
            | store.name                 | Austria  |
            | currency.isoCode           | EUR      |
            | localeCode                 | en       |
            | carrier.identifier         | Post     |
            | paymentProvider.identifier | Bankwire |
            | backendCreated             | true     |
            | shippingAddress.postcode   | 4600     |
            | invoiceAddress.postcode    | 4600     |
        And the stored order of "john@example.com" should have the items:
            | product | quantity | total |
            | T-Shirt | 2        | 4800  |
            | Hat     | 1        | 1200  |
        When I open the created sale
        Then the opened sale should be the order "1"
        And the opened sale should show:
            | total    | 72,00 € |
            | products | 2       |

    # The custom price is the decimal amount (converted with the configured decimal factor), the discount
    # a percentage of it: 15.50 net is 18.60 gross; 10 % off is 13.95 net, 16.74 gross.
    Scenario: Creating an order with a custom price and a discount
        When I open "CoreShop > Order > Create Order" in the main navigation
        And I pick "/john-example.com" in the element selector
        And I select "Austria" in the "store" field
        And I select "EURO" in the "currency" field
        And I select "en" in the "localeCode" field
        And I add the products "/t-shirt" to the new sale
        And I change the custom price of "T-Shirt" in the new sale to "15.50"
        Then the new sale should list these products:
            | productName | quantity | customItemPrice | price   | total   |
            | T-Shirt     | 1        | 15.50           | 18,60 € | 18,60 € |
        When I give "T-Shirt" in the new sale a discount of 10%
        Then the new sale should list these products:
            | productName | quantity | customItemPrice | customItemDiscount | price   | total   |
            | T-Shirt     | 1        | 15.50           | 10.00              | 16,74 € | 16,74 € |
        When I select "Freiung 9-11/N3, 4600 Wels" in the "shippingAddress" field
        And I select "Freiung 9-11/N3, 4600 Wels" in the "invoiceAddress" field
        And I select "Post" in the "carrier" field
        And I select "Bankwire" in the "paymentProvider" field
        And I create the new sale as an order
        Then Studio should confirm that an order has been created
        And the stored order of "john@example.com" should have the items:
            | product | quantity | total |
            | T-Shirt | 1        | 1674  |

    Scenario: Creating a cart for a customer from the carts panel
        Given the site has a customer "jane@example.com"
        And there is a cart of customer "jane@example.com" with the product "T-Shirt"
        When I open the CoreShop carts panel
        And I start creating a sale from the CoreShop carts panel
        And I pick "/john-example.com" in the element selector
        Then the new sale should be for the customer "John Doe" with the email "john@example.com"
        When I select "Austria" in the "store" field
        And I select "EURO" in the "currency" field
        And I select "en" in the "localeCode" field
        And I add the products "/t-shirt, /hat" to the new sale
        And I remove "Hat" from the new sale
        Then the new sale should list these products:
            | productName | quantity | price   | total   |
            | T-Shirt     | 1        | 24,00 € | 24,00 € |
        When I select "Freiung 9-11/N3, 4600 Wels" in the "shippingAddress" field
        And I select "Freiung 9-11/N3, 4600 Wels" in the "invoiceAddress" field
        And I select "Post" in the "carrier" field
        And I select "Bankwire" in the "paymentProvider" field
        And I create the new sale as a cart named "Phone order"
        Then Studio should confirm that a cart has been created
        And there should be 0 stored orders of "john@example.com"
        And the stored cart of "john@example.com" should have these values:
            | name                       | Phone order |
            | total                      | 3600        |
            | carrier.identifier         | Post        |
            | paymentProvider.identifier | Bankwire    |
        And the stored cart of "john@example.com" should have the items:
            | product | quantity | total |
            | T-Shirt | 1        | 2400  |
        When I open the created sale
        Then the opened sale should be a cart
        And the opened sale should show:
            | total    | 36,00 € |
            | products | 1       |

    Scenario: Creating an order from the orders panel
        Given the site has a customer "jane@example.com"
        And the customer "jane@example.com" has an address with country "Austria", "1010", "Wien", "Graben", "1"
        And there is an order of customer "jane@example.com" with the product "Hat"
        When I open the CoreShop orders panel
        And I start creating a sale from the CoreShop orders panel
        And I pick "/john-example.com" in the element selector
        Then the new sale should be for the customer "John Doe" with the email "john@example.com"

    Scenario: Creating the first order of the shop from the orders panel
        When I open the CoreShop orders panel
        And I start creating a sale from the CoreShop orders panel
        And I pick "/john-example.com" in the element selector
        Then the new sale should be for the customer "John Doe" with the email "john@example.com"

    Scenario: Creating a quote through the main navigation
        When I open "CoreShop > Order > Create Quote" in the main navigation
        And I pick "/john-example.com" in the element selector
        Then the new sale should be for the customer "John Doe" with the email "john@example.com"

    Scenario: Creating a cart through the main navigation
        When I open "CoreShop > Order > Create Cart" in the main navigation
        And I pick "/john-example.com" in the element selector
        Then the new sale should be for the customer "John Doe" with the email "john@example.com"
