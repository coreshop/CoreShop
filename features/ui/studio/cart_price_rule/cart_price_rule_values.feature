@ui_studio @cart_price_rule
Feature: Configuring the conditions and actions of a cart price rule in Pimcore Studio
    In order to restrict discounts to the carts they are meant for
    As an administrator
    I want the values I configure in a condition or action to be saved and shown again

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And adding a cart price rule named "Summer Sale"

    Scenario: Restricting a rule to countries, zones, stores, currencies and carriers
        Given the site has a currency "Swiss Franc" with iso "CHF"
        And the site has a country "Switzerland" with currency "CHF"
        And the site has a zone "Europe"
        And the site has a carrier "Post"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "countries"
        And I configure condition 1 with:
            | countries | Austria, Switzerland |
        And I add the condition "zones"
        And I configure condition 2 with:
            | zones | Europe |
        And I add the condition "stores"
        And I configure condition 3 with:
            | stores | Austria |
        And I add the condition "currencies"
        And I configure condition 4 with:
            | currencies | EURO, Swiss Franc |
        And I add the condition "carriers"
        And I configure condition 5 with:
            | carriers | Post |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "countries, zones, stores, currencies, carriers"
        And condition 1 should be configured with:
            | countries | Austria, Switzerland |
        And condition 2 should be configured with:
            | zones | Europe |
        And condition 3 should be configured with:
            | stores | Austria |
        And condition 4 should be configured with:
            | currencies | EURO, Swiss Franc |
        And condition 5 should be configured with:
            | carriers | Post |
        And condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | countries | Austria, Switzerland |
        And condition 2 of the stored cart price rule "Summer Sale" should be configured with:
            | zones | Europe |
        And condition 3 of the stored cart price rule "Summer Sale" should be configured with:
            | stores | Austria |
        And condition 4 of the stored cart price rule "Summer Sale" should be configured with:
            | currencies | EURO, Swiss Franc |
        And condition 5 of the stored cart price rule "Summer Sale" should be configured with:
            | carriers | Post |

    Scenario: Restricting a rule to products, categories, customers and customer groups
        Given the site has a product "Shoe" with key "shoe"
        And the site has a product "Hat" with key "hat"
        And the site has a category "Clothes"
        And the site has a customer "jane@example.com"
        And the site has a customer-group "VIP"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "products"
        And I configure condition 1 with:
            | products         | /shoe, /hat |
            | include_variants | on          |
        And I add the condition "categories"
        And I configure condition 2 with:
            | categories | /clothes |
            | recursive  | on       |
        And I add the condition "customers"
        And I configure condition 3 with:
            | customers | /jane-example.com |
        And I add the condition "customerGroups"
        And I configure condition 4 with:
            | customerGroups | /vip |
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the conditions "products, categories, customers, customerGroups"
        And condition 1 should be configured with:
            | products         | /shoe, /hat |
            | include_variants | on          |
        And condition 2 should be configured with:
            | categories | /clothes |
            | recursive  | on       |
        And condition 3 should be configured with:
            | customers | /jane-example.com |
        And condition 4 should be configured with:
            | customerGroups | /vip |
        And condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | products         | Shoe, Hat |
            | include_variants | true      |
        And condition 2 of the stored cart price rule "Summer Sale" should be configured with:
            | categories | Clothes |
            | recursive  | true    |
        And condition 3 of the stored cart price rule "Summer Sale" should be configured with:
            | customers | jane@example.com |
        And condition 4 of the stored cart price rule "Summer Sale" should be configured with:
            | customerGroups | VIP |

    Scenario: Removing a product from a products condition
        Given the site has a product "Shoe" with key "shoe"
        And the site has a product "Hat" with key "hat"
        And the cart rule has a condition products with product "Shoe" and product "Hat"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        Then condition 1 should be configured with:
            | products | /shoe, /hat |
        When I configure condition 1 with:
            | products | /hat |
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | products | /hat |
        And condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | products | Hat |

    Scenario: Restricting a rule to a time span
        Given I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "timespan"
        And I configure condition 1 with:
            | dateFrom | 2026-06-01 00:00:00 |
            | dateTo   | 2026-08-31 23:59:59 |
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | dateFrom | 2026-06-01 00:00:00 |
            | dateTo   | 2026-08-31 23:59:59 |
        And condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | dateFrom | /^\d{13}$/ |
            | dateTo   | /^\d{13}$/ |

    Scenario: Making a rule not combinable with other rules
        Given adding a cart price rule named "Winter Sale"
        And adding a cart price rule named "Spring Sale"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "not_combinable"
        And I configure condition 1 with:
            | price_rules | Winter Sale, Spring Sale |
        And I save the opened entry
        And I reload the opened entry
        Then condition 1 should be configured with:
            | price_rules | Winter Sale, Spring Sale |
        And condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | price_rules | Winter Sale, Spring Sale |

    Scenario: Granting a gift, a percentage discount, a percentage surcharge and free shipping
        Given the site has a product "Shoe" with key "shoe"
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the action "giftProduct"
        And I configure action 1 with:
            | product | /shoe |
        And I add the action "discountPercent"
        And I configure action 2 with:
            | percent | 12.5 |
        And I add the action "surchargePercent"
        And I configure action 3 with:
            | percent | 3 |
        And I add the action "freeShipping"
        And I add the action "voucherCredit"
        And I save the opened entry
        And I reload the opened entry
        Then the opened rule should have the actions "giftProduct, discountPercent, surchargePercent, freeShipping, voucherCredit"
        And action 1 should be configured with:
            | product | /shoe |
        And action 2 should be configured with:
            | percent | 12.5 |
        And action 3 should be configured with:
            | percent | 3 |
        And action 1 of the stored cart price rule "Summer Sale" should be configured with:
            | product | Shoe |
        And action 2 of the stored cart price rule "Summer Sale" should be configured with:
            | percent | 12.5 |
        And action 3 of the stored cart price rule "Summer Sale" should be configured with:
            | percent | 3 |

    Scenario: Amounts are stored in the smallest unit of the currency
        Given I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I add the condition "amount"
        And I configure condition 1 with:
            | minAmount | 100 |
            | maxAmount | 500 |
        And I add the action "discountAmount"
        And I configure action 1 with:
            | amount   | 10.5     |
            | gross    | on       |
            | applyOn  | subtotal |
            | currency | EURO     |
        And I add the action "surchargeAmount"
        And I configure action 2 with:
            | amount   | 2    |
            | currency | EURO |
        And I save the opened entry
        Then condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | minAmount | 10000 |
            | maxAmount | 50000 |
        And action 1 of the stored cart price rule "Summer Sale" should be configured with:
            | amount   | 1050     |
            | gross    | true     |
            | applyOn  | subtotal |
            | currency | EURO     |
        And action 2 of the stored cart price rule "Summer Sale" should be configured with:
            | amount   | 200  |
            | currency | EURO |

    Scenario: Amounts are shown the way they have been entered
        Given the cart rule has a condition amount with value "100" to "500"
        And the cart rule has a action discount with 10 in currency "EUR" off
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        Then condition 1 should be configured with:
            | minAmount | 100 |
            | maxAmount | 500 |
        And action 1 should be configured with:
            | amount   | 10   |
            | currency | EURO |

    Scenario: Saving a rule again does not change its amounts
        Given the cart rule has a condition amount with value "100" to "500"
        And the cart rule has a action discount with 10 in currency "EUR" off
        And I am logged in to Pimcore Studio as an administrator
        When I open the CoreShop cart price rules panel
        And I open "Summer Sale" in the CoreShop cart price rules panel
        And I set the "description" field to "Saved again"
        And I save the opened entry
        Then condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | minAmount | 10000 |
            | maxAmount | 50000 |
        And action 1 of the stored cart price rule "Summer Sale" should be configured with:
            | amount | 1000 |
        When I reload the opened entry
        And I set the "description" field to "Saved twice"
        And I save the opened entry
        Then condition 1 of the stored cart price rule "Summer Sale" should be configured with:
            | minAmount | 10000 |
            | maxAmount | 50000 |
        And action 1 of the stored cart price rule "Summer Sale" should be configured with:
            | amount | 1000 |
        When I reload the opened entry
        Then condition 1 should be configured with:
            | minAmount | 100 |
            | maxAmount | 500 |
        And action 1 should be configured with:
            | amount   | 10   |
            | currency | EURO |
