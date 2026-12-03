@ui @cart_rules
Feature: Redeeming vouchers in the cart
    In order to get the discount I was promised
    As a customer
    I want to apply a voucher code, see it in my cart and remove it again

    # Unknown codes and codes whose rule does not apply show the same message ("This voucher is
    # invalid"); the customer cannot tell them apart. Enter in the voucher field submits the cart form
    # with its first button ("Update cart"): the typed code was ignored and the cart said "Cart has
    # been updated" (fixed: CartController::summaryAction applies a typed code with any button).

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"
        And the site has a product "Hat" priced at 2000
        And the product is active and published and available for store "Austria"
        And adding a cart price rule named "Spring Sale"
        And the cart rule is active
        And the cart rule is a voucher rule with code "SPRING"
        And the cart rule has a action discount with 10 in currency "EUR" off
        And I add product "T-Shirt" to the cart

    Scenario: A valid voucher is applied and shown with its discount
        When I apply the voucher code "SPRING"
        Then I should see the success message "Voucher has been successfully applied"
        And the cart should show the price rules:
            | rule        | discount          | removable |
            | Spring Sale | -€10.00 (-€10.00) | yes       |
        And the cart should show the totals:
            | subtotal      | €100.00 |
            | subtotal-excl | €100.00 |
            | discount      | -€10.00 |
            | discount-excl | -€10.00 |
            | total-tax     | €0.00   |
            | total         | €90.00  |
        And the latest stored cart should have the price rules:
            | rule        | voucherCode | discount | discountNet |
            | Spring Sale | SPRING      | -1000    | -1000       |

    Scenario: Enter in the voucher field applies the voucher
        When I apply the voucher code "SPRING" with the Enter key
        Then I should see the success message "Voucher has been successfully applied"
        And the cart price rule "Spring Sale" should apply
        And the latest stored cart should have the price rules "Spring Sale"

    Scenario: A removed voucher gives the full price again
        Given I apply the voucher code "SPRING"
        When I remove the voucher "SPRING" from the cart
        Then I should see the success message "Voucher has been successfully removed"
        And the cart should show no price rules
        And the cart should show the totals "subtotal €100.00; total €100.00"
        And the latest stored cart should have these values:
            | total | 10000 |

    Scenario: A voucher applied twice counts once
        Given I apply the voucher code "SPRING"
        When I apply the voucher code "SPRING"
        Then the cart should show the price rules:
            | rule        | discount          |
            | Spring Sale | -€10.00 (-€10.00) |
        And the cart should show the totals "subtotal €100.00; discount -€10.00; total €90.00"
        And the latest stored cart should have the price rules "Spring Sale"

    Scenario Outline: A voucher is refused when <case>
        Given <setup>
        When I apply the voucher code "<code>"
        Then I should see the error message "This voucher is invalid"
        And the cart should show no price rules
        And the cart should show the totals "subtotal €100.00; total €100.00"
        And the latest stored cart should have the price rules ""

        Examples:
            | case                                   | setup                                                                    | code    |
            | the code is unknown                    | the cart rule is active                                                  | UNKNOWN |
            | the rule is inactive                   | the cart rule is inactive                                                | SPRING  |
            | the rule has expired                   | the cart rule has a condition timespan which is valid from "2020-01-01" to "2020-12-31" | SPRING  |
            | the rule needs a product of the cart   | the cart rule has a condition products with product "Hat"                | SPRING  |
            | the cart is too small for the rule     | the cart rule has a condition amount with value "200" to "0"             | SPRING  |

    Scenario: The code is accepted in lower case as well
        When I apply the voucher code "spring"
        Then I should see the success message "Voucher has been successfully applied"
        And the cart price rule "Spring Sale" should apply
        And the latest stored cart should have the price rules:
            | rule        | voucherCode    |
            | Spring Sale | /^(?i)spring$/ |

    Scenario: Applying without a code is refused
        When I apply an empty voucher code
        Then I should see the error message "This voucher is invalid"
        And the latest stored cart should have the price rules ""

    Scenario: A voucher whose rule stops applying is removed when the cart changes
        Given the cart rule has a condition products with product "T-Shirt"
        And I apply the voucher code "SPRING"
        When I remove product "T-Shirt" from the cart
        And I add product "Hat" to the cart
        Then the cart should show no price rules
        And the cart should show the totals "subtotal €20.00; total €20.00"
        And the latest stored cart should have the price rules ""
