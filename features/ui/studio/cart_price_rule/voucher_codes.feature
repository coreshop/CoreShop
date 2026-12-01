@ui_studio @cart_price_rule
Feature: Managing the voucher codes of a cart price rule in Pimcore Studio
    In order to hand out vouchers
    As an administrator
    I want to create, generate, export and delete the voucher codes of a cart price rule

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And adding a cart price rule named "Voucher Rule"
        And the cart rule is a voucher rule
        And I am logged in to Pimcore Studio as an administrator
        And I open the CoreShop cart price rules panel
        And I open "Voucher Rule" in the CoreShop cart price rules panel

    Scenario: A voucher rule starts without voucher codes
        When I open the voucher codes of the opened rule
        Then the voucher codes should list 0 codes
        And it should not be possible to export the voucher codes

    Scenario: Creating a single voucher code
        When I open the voucher codes of the opened rule
        And I create the voucher code "SUMMER-2026"
        Then the voucher codes should list "SUMMER-2026"
        And there should be a stored voucher code "SUMMER-2026"
        And the stored voucher code "SUMMER-2026" should have:
            | cartPriceRule.name | Voucher Rule |
            | used               | false        |
            | uses               | 0            |

    Scenario: A voucher code needs a code
        When I open the voucher codes of the opened rule
        And I try to create the voucher code ""
        Then the voucher code should have been rejected with "Required"

    Scenario: A voucher code can only exist once
        Given the cart rule is a voucher rule with code "SUMMER-2026"
        When I open the voucher codes of the opened rule
        And I try to create the voucher code "SUMMER-2026"
        Then the voucher code should have been rejected with "already exists"
        And there should be 1 entries of the stored voucher code

    Scenario: Seeing the existing voucher codes of a rule
        Given the cart rule is a voucher rule with code "SUMMER-2026"
        When I open the voucher codes of the opened rule
        Then the voucher codes should list 1 code
        And the voucher codes should list "SUMMER-2026"

    Scenario: Generating voucher codes
        When I open the voucher codes of the opened rule
        And I generate 5 voucher codes with a length of 8
        Then the voucher codes should list 5 codes
        And every listed voucher code should look like "[A-Za-z0-9]{8}"
        And there should be 5 entries of the stored voucher code

    Scenario: Generating voucher codes with a format, a prefix and a suffix
        When I open the voucher codes of the opened rule
        And I generate 3 Numeric voucher codes with a length of 6, the prefix "SUM-" and the suffix "-26"
        Then the voucher codes should list 3 codes
        And every listed voucher code should look like "SUM-[0-9]{6}-26"
        And there should be 3 entries of the stored voucher code

    Scenario: Deleting a voucher code
        Given the cart rule is a voucher rule with code "SUMMER-2026"
        When I open the voucher codes of the opened rule
        And I delete the voucher code "SUMMER-2026"
        Then the voucher codes should not list "SUMMER-2026"
        And there should be no stored voucher code "SUMMER-2026"

    Scenario: Exporting the voucher codes
        Given the cart rule is a voucher rule with code "SUMMER-2026"
        When I open the voucher codes of the opened rule
        And I export the voucher codes
        Then the exported voucher codes should contain "SUMMER-2026"
