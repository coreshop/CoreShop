# Requires 2027.1 (BC break, see branch 2027.x): credit vouchers are booked as payments, not as discounts
@ui_studio @order @wip
Feature: The sale detail shows what a credit voucher paid
    In order to see how an order was paid
    As an administrator
    I want the credit of a voucher to show as a payment of the order, below the unchanged total and taxes

    # T-Shirt 20,00 € + 20% tax x 2, Hat 10,00 € + 20% tax, the carrier Post 10,00 € + 20% tax: total 72,00 €, tax
    # 12,00 €. The voucher CREDIT (rule "Gift Card", action voucherCredit) is a means of payment, not a discount.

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
        And adding a cart price rule named "Gift Card"
        And the cart rule is active
        And the cart rule is a voucher rule with code "CREDIT"
        And the cart rule has a action voucher credit
        And I add the product "T-Shirt" x 2 to my cart
        And I add the product "Hat" to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: A voucher that paid a part is a completed payment, the rest is open
        Given the voucher code "CREDIT" is a credit voucher with credit "3000" in currency "EUR"
        And I apply the voucher code "CREDIT" to my cart
        And I create an order from my cart
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        Then the opened sale should have the summary:
            | total_tax             | 12,00 €  |
            | total                 | 72,00 €  |
            | voucher_credit:CREDIT | -30,00 € |
            | amount_to_pay         | 42,00 €  |
        And the summary of the opened sale should label the rows:
            | voucher_credit:CREDIT | Paid with voucher CREDIT |
            | amount_to_pay         | Amount to pay            |
        And the opened sale should list these payments:
            | provider                 | amount  | state     |
            | Paid with voucher CREDIT | 30,00 € | Completed |
        And the opened sale should have the states:
            | order   | new              |
            | payment | awaiting_payment |

    Scenario: A voucher that paid everything makes the order paid; refunding its payment gives the credit back
        Given the voucher code "CREDIT" is a credit voucher with credit "50000" in currency "EUR"
        And I apply the voucher code "CREDIT" to my cart
        And I create an order from my cart
        When I open the CoreShop orders panel
        And I open the sale "1" from the CoreShop orders panel
        Then the opened sale should have the summary:
            | total                 | 72,00 €  |
            | voucher_credit:CREDIT | -72,00 € |
            | amount_to_pay         | 0,00 €   |
        And the opened sale should list these payments:
            | provider                 | amount  | state     |
            | Paid with voucher CREDIT | 72,00 € | Completed |
        And the opened sale should have the states:
            | order   | confirmed |
            | payment | paid      |
        And payment 1 of the opened sale should offer the transitions "refund"
        And the stored voucher code "CREDIT" should have:
            | creditUsed | 7200 |
        When I apply the transition "refund" to payment 1 of the opened sale
        Then the opened sale should list these payments:
            | provider                 | amount  | state    |
            | Paid with voucher CREDIT | 72,00 € | Refunded |
        And the opened sale should have the states:
            | payment | refunded |
        And the stored voucher code "CREDIT" should have:
            | creditUsed | 0 |
