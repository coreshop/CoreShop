@ui_studio @cart_price_rule
Feature: Managing cart price rules in Pimcore Studio
    In order to grant discounts on carts
    As an administrator
    I want to create, edit and delete cart price rules in Pimcore Studio

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Creating a cart price rule
        When I open the CoreShop cart price rules panel
        And I create "Summer Sale" in the CoreShop cart price rules panel
        Then the CoreShop cart price rules panel should have "Summer Sale" opened
        And the CoreShop cart price rules panel should list "Summer Sale"
        And the "name" field should be "Summer Sale"
        And the opened rule should have no conditions
        And the opened rule should have no actions
        And there should be a stored cart price rule "Summer Sale"

    Scenario: A cart price rule needs a name
        When I open the CoreShop cart price rules panel
        And I try to create an entry without a name in the CoreShop cart price rules panel
        Then the dialog should tell me "Name is required"

    Scenario: Editing the settings of a cart price rule
        Given adding a cart price rule named "Summer Sale"
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I set the "name" field to "Winter Sale"
        And I set the "label" field to "Winter discount"
        And I set the "description" field to "Ten percent off in winter"
        And I set the "priority" field to "7"
        And I switch on the "active" field
        And I switch off the "isVoucherRule" field
        And I switch the editing language to "de"
        And I set the "label" field to "Winterrabatt"
        And I save the opened entry
        And I reload the opened entry
        Then the "name" field should be "Winter Sale"
        And the "label" field should be "Winterrabatt"
        And the "description" field should be "Ten percent off in winter"
        And the "priority" field should be "7"
        And the "active" field should be switched on
        And the "isVoucherRule" field should be switched off
        And the CoreShop cart price rules panel should list "Winter Sale"
        And the stored cart price rule "Winter Sale" should have:
            | active                 | true                      |
            | isVoucherRule          | false                     |
            | priority               | 7                         |
            | description            | Ten percent off in winter |
            | translations[en].label | Winter discount           |
            | translations[de].label | Winterrabatt              |

    Scenario: Voucher codes are only available for voucher rules
        Given adding a cart price rule named "Summer Sale"
        And the cart rule is not a voucher rule
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        Then the "voucher-codes" tab of the form should be disabled
        When I switch on the "isVoucherRule" field
        Then the "voucher-codes" tab of the form should be enabled

    Scenario: Seeing the configuration of an existing cart price rule
        Given adding a cart price rule named "Summer Sale"
        And the cart rule is active
        And the cart rule has priority "5"
        And the cart rule is not a voucher rule
        And the cart rule has a condition countries with country "Austria"
        And the cart rule has a condition guest
        And the cart rule has a action discount-percent with 15% discount
        And the cart rule has a action free-shipping
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        Then the "name" field should be "Summer Sale"
        And the "priority" field should be "5"
        And the "active" field should be switched on
        And the "isVoucherRule" field should be switched off
        And the opened rule should have the conditions "countries, guest"
        And condition 1 should be configured with:
            | countries | Austria |
        And the opened rule should have the actions "discountPercent, freeShipping"
        And action 1 should be configured with:
            | percent | 15 |

    Scenario: Adding a condition and an action to a cart price rule
        Given adding a cart price rule named "Summer Sale"
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "voucher"
        And I configure condition 1 with:
            | maxUsagePerCode | 5  |
            | maxUsagePerUser | 1  |
            | onlyOnePerCart  | on |
        And I add the action "discountPercent"
        And I configure action 1 with:
            | percent | 10 |
        Then the opened entry should have unsaved changes
        When I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "voucher"
        And condition 1 should be configured with:
            | maxUsagePerCode | 5  |
            | maxUsagePerUser | 1  |
            | onlyOnePerCart  | on |
        And the opened rule should have the actions "discountPercent"
        And action 1 should be configured with:
            | percent | 10 |
        And the stored cart price rule "Summer Sale" should have the conditions "voucher"
        And condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | maxUsagePerCode | 5    |
            | maxUsagePerUser | 1    |
            | onlyOnePerCart  | true |
        And the stored cart price rule "Summer Sale" should have the actions "discountPercent"
        And action 1 of the stored cart price rule "Summer Sale" should be configured with:
            | percent | 10 |

    Scenario: Removing a condition and an action from a cart price rule
        Given adding a cart price rule named "Summer Sale"
        And the cart rule has a condition countries with country "Austria"
        And the cart rule has a condition guest
        And the cart rule has a action discount-percent with 15% discount
        And the cart rule has a action free-shipping
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I remove condition 1
        And I remove action 2
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "guest"
        And the opened rule should have the actions "discountPercent"
        And action 1 should be configured with:
            | percent | 15 |
        And the stored cart price rule "Summer Sale" should have the conditions "guest"
        And the stored cart price rule "Summer Sale" should have the actions "discountPercent"

    Scenario: Removing the last condition of a cart price rule
        Given adding a cart price rule named "Summer Sale"
        And the cart rule has a condition guest
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I remove condition 1
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have no conditions
        And the stored cart price rule "Summer Sale" should have no conditions

    Scenario: Changing the order of the conditions of a cart price rule
        Given adding a cart price rule named "Summer Sale"
        And the cart rule has a condition guest
        And the cart rule has a condition countries with country "Austria"
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I move condition 2 up
        Then the opened rule should have the conditions "countries, guest"
        And condition 1 should be configured with:
            | countries | Austria |
        When I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "countries, guest"
        And condition 1 should be configured with:
            | countries | Austria |
        And the stored cart price rule "Summer Sale" should have the conditions "countries, guest"

    Scenario: Changing the order of two conditions of the same type
        Given adding a cart price rule named "Summer Sale"
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "voucher"
        And I configure condition 1 with:
            | maxUsagePerCode | 1 |
        And I add the condition "voucher"
        And I configure condition 2 with:
            | maxUsagePerCode | 2 |
        And I move condition 2 up
        Then condition 1 should be configured with:
            | maxUsagePerCode | 2 |
        And condition 2 should be configured with:
            | maxUsagePerCode | 1 |
        When I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | maxUsagePerCode | 2 |
        And condition 2 should be configured with:
            | maxUsagePerCode | 1 |

    Scenario: Removing one of two conditions of the same type
        Given adding a cart price rule named "Summer Sale"
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "voucher"
        And I configure condition 1 with:
            | maxUsagePerCode | 1 |
        And I add the condition "voucher"
        And I configure condition 2 with:
            | maxUsagePerCode | 2 |
        And I remove condition 1
        Then condition 1 should be configured with:
            | maxUsagePerCode | 2 |
        When I save the opened entry
        Then condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | maxUsagePerCode | 2 |

    Scenario: Combining conditions in a nested condition
        Given the site has a currency "Swiss Franc" with iso "CHF"
        And the site has a country "Switzerland" with currency "CHF"
        And adding a cart price rule named "Summer Sale"
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "nested"
        And I configure condition 1 with:
            | operator | OR - At least one condition must match |
        And I add the condition "countries" to condition 1
        And I configure condition 1 of condition 1 with:
            | countries | Austria, Switzerland |
        And I add the condition "guest" to condition 1
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "nested"
        And condition 1 should be configured with:
            | operator | OR - At least one condition must match |
        And condition 1 should have the conditions "countries, guest"
        And condition 1 of condition 1 should be configured with:
            | countries | Austria, Switzerland |
        And condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | operator | or |
        And condition 1 of the stored cart price rule "Summer Sale" should have the conditions "countries, guest"
        And condition 1 of condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | countries | Austria, Switzerland |

    Scenario: Discounting single cart items with a cart item action
        Given the site has a product "Shoe" with key "shoe"
        And adding a cart price rule named "Summer Sale"
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the action "cartItemAction"
        And I add the condition "products" to action 1
        And I configure condition 1 of action 1 with:
            | products         | /shoe |
            | include_variants | on    |
        And I add the action "discountPercent" to action 1
        And I configure action 1 of action 1 with:
            | percent | 20 |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the actions "cartItemAction"
        And action 1 should have the conditions "products"
        And condition 1 of action 1 should be configured with:
            | products         | /shoe |
            | include_variants | on    |
        And action 1 should have the actions "discountPercent"
        And action 1 of action 1 should be configured with:
            | percent | 20 |
        And action 1 of the stored cart price rule "Summer Sale" should have the conditions "products"
        And condition 1 of action 1 of the stored cart price rule "Summer Sale" should be configured with:
            | products         | Shoe |
            | include_variants | true |
        And action 1 of the stored cart price rule "Summer Sale" should have the actions "discountPercent"
        And action 1 of action 1 of the stored cart price rule "Summer Sale" should be configured with:
            | percent | 20 |

    Scenario: Deleting a cart price rule
        Given adding a cart price rule named "Summer Sale"
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I delete "Summer Sale" in the CoreShop cart price rules panel
        Then the CoreShop cart price rules panel should not list "Summer Sale"
        And the CoreShop cart price rules panel should not have "Summer Sale" opened
        And there should be no stored cart price rule "Summer Sale"
