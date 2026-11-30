@ui @product
Feature: The price block of the product page
    The product page shows the price the price calculator computes for the current store (retail price,
    discount price, discount of the product price rules and the product specific price rules), the
    struck-through price before the discount, the discount amount and the tax line. Every expected value
    below is computed from the fixtures (net price 100.00, tax 20 %); the page is cross-checked with the
    price calculator of the Behat process.

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a tax rate "AT" with "20%" rate
        And the site has a tax rule group "AT"
        And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
        And the site has a product "T-Shirt" priced at 10000
        And the product has the tax rule group "AT"
        And the product is active and published and available for store "Austria"

    Scenario: The price of a product without rules
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the price "€120.00"
        And the product page should show the prices including tax
        And the product page should show the tax line "incl. 20% Tax (€20.00)"
        And the product should be priced at "10000"
        And the product should be priced at "12000" including tax

    Scenario Outline: A product specific price rule with the action <type>
        Given adding a product specific price rule to this product named "Special"
        And the specific price rule is active
        And the specific price rule has a action <action>
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the price "<price>", the old price "<old>" and the discount "<discount>"
        And the product page should show the tax line "<tax line>"
        And the product "T-Shirt" should be priced at "<net>"
        And the product "T-Shirt" should be priced at "<gross>" including tax

        Examples:
            | rule                | type                            | action                                 | price   | old     | discount | tax line               | net   | gross |
            | specific price rule | discountPercent                 | discount-percent with 10% discount     | €108.00 | €120.00 | €12.00   | incl. 20% Tax (€18.00) | 9000  | 10800 |
            | specific price rule | discountAmount                  | discount with 10 in currency "EUR" off | €108.00 | €120.00 | €12.00   | incl. 20% Tax (€18.00) | 9000  | 10800 |
            | specific price rule | discountPrice                   | discount-price of 80 in currency "EUR" | €96.00  | €120.00 |          | incl. 20% Tax (€16.00) | 8000  | 9600  |
            | specific price rule | price                           | price of 150 in currency "EUR"         | €180.00 |         |          | incl. 20% Tax (€30.00) | 15000 | 18000 |
            | specific price rule | notDiscountableCustomAttributes | not-discountable                       | €120.00 |         |          | incl. 20% Tax (€20.00) | 10000 | 12000 |

    Scenario Outline: A product price rule (catalog rule) with the action <type>
        Given adding a product price rule named "Catalog"
        And the price rule is active
        And the price rule has a condition products with product "T-Shirt"
        And the price rule has a action <action>
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the price "<price>", the old price "<old>" and the discount "<discount>"
        And the product page should show the tax line "<tax line>"
        And the product "T-Shirt" should be priced at "<net>"
        And the product "T-Shirt" should be priced at "<gross>" including tax

        Examples:
            | rule       | type                            | action                                 | price   | old     | discount | tax line               | net   | gross |
            | price rule | discountPercent                 | discount-percent with 10% discount     | €108.00 | €120.00 | €12.00   | incl. 20% Tax (€18.00) | 9000  | 10800 |
            | price rule | discountAmount                  | discount with 10 in currency "EUR" off | €108.00 | €120.00 | €12.00   | incl. 20% Tax (€18.00) | 9000  | 10800 |
            | price rule | discountPrice                   | discount-price of 80 in currency "EUR" | €96.00  | €120.00 |          | incl. 20% Tax (€16.00) | 8000  | 9600  |
            | price rule | price                           | price of 150 in currency "EUR"         | €180.00 |         |          | incl. 20% Tax (€30.00) | 15000 | 18000 |
            | price rule | notDiscountableCustomAttributes | not-discountable                       | €120.00 |         |          | incl. 20% Tax (€20.00) | 10000 | 12000 |

    Scenario: Every product price rule action has an example
        Then every product price rule action should be covered by the examples of this feature

    Scenario: A discount on top of a discount price strikes through the discount price
        Given adding a product specific price rule to this product named "Special"
        And the specific price rule is active
        And the specific price rule has a action discount-price of 80 in currency "EUR"
        And adding a product price rule named "Catalog"
        And the price rule is active
        And the price rule has a condition products with product "T-Shirt"
        And the price rule has a action discount-percent with 10% discount
        When I open the product "T-Shirt" in the storefront
        # 80.00 - 10 % = 72.00 net, 86.40 gross; the discount is 8.00 net, 9.60 gross
        Then the product page should show the price "€86.40" instead of "€96.00" with a discount of "€9.60"
        And the product page should show the tax line "incl. 20% Tax (€14.40)"
        And the product "T-Shirt" should have the prices, price: "7200" and discount-price: "8000" and retail-price: "10000" and discount: "800"

    Scenario: A discount price above the retail price is ignored
        Given adding a product specific price rule to this product named "Special"
        And the specific price rule is active
        And the specific price rule has a action discount-price of 150 in currency "EUR"
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the price "€120.00"
        And the product "T-Shirt" should be priced at "10000"

    Scenario: Rules that are inactive or whose conditions do not match change nothing
        Given the site has a store "Germany" with country "Austria" and currency "EUR"
        And adding a product specific price rule to this product named "Inactive"
        And the specific price rule is inactive
        And the specific price rule has a action discount-percent with 50% discount
        And adding a product price rule named "Other store"
        And the price rule is active
        And the price rule has a condition stores with store "Germany"
        And the price rule has a action discount-percent with 50% discount
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the price "€120.00"
        And the product page should show the tax line "incl. 20% Tax (€20.00)"

    Scenario: Amounts are rounded per line, the tax line is the tax of the net price
        Given the site has a tax rate "Reduced" with "19%" rate
        And the site has a tax rule group "Reduced"
        And the tax rule group has a tax rule for country "Austria" with tax rate "Reduced"
        And the site has a product "Mug" priced at 9999
        And the product has the tax rule group "Reduced"
        And the product is active and published and available for store "Austria"
        When I open the product "Mug" in the storefront
        # 99.99 * 1.19 = 118.9881, the tax 18.9981
        Then the product page should show the price "€118.99"
        And the product page should show the tax line "incl. 19% Tax (€19.00)"
        And the product "Mug" should be priced at "11899" including tax

    Scenario: A product without tax rule group shows its net price and no tax
        Given the site has a product "Gift Card" priced at 5000
        And the product is active and published and available for store "Austria"
        When I open the product "Gift Card" in the storefront
        Then the product page should show the price "€50.00"
        And the product page should show the tax line "incl. 0% Tax (€0.00)"
        And the product "Gift Card" should be priced at "5000" including tax

    Scenario: A store with gross prices shows the entered gross price and takes the tax out of it
        Given the site has a store "Gross Store" with country "Austria" and currency "EUR" and gross values
        And the site has a product "Gross Shirt" priced at 12000 for store "Gross Store"
        And the product has the tax rule group "AT"
        And the product is active and published and available for store "Gross Store"
        When I change my current store to "Gross Store"
        And I open the product "Gross Shirt" in the storefront
        Then the product page should show the price "€120.00"
        And the product page should show the tax line "incl. 20% Tax (€20.00)"

    Scenario: The price of another store in the currency of that store
        Given the site has a currency "Sterling" with iso "GBP"
        And the site has a country "Great Britain" with currency "GBP"
        And the site has a store "Great Britain" with country "Great Britain" and currency "GBP"
        And the product "T-Shirt" is priced at 8999 for store "Great Britain"
        And the product "T-Shirt" is available in store "Great Britain"
        When I change my current store to "Great Britain"
        And I open the product "T-Shirt" in the storefront
        # no tax rule group in this store: the net price
        Then the product page should show the price "£89.99"
        And the product page should show the tax line "incl. 0% Tax (£0.00)"
        When I change my current store to "Austria"
        And I open the product "T-Shirt" in the storefront
        Then the product page should show the price "€120.00"

    Scenario: The price converted into the currency the visitor chose
        Given the site has a currency "Sterling" with iso "GBP"
        And the site has a country "Great Britain" with currency "GBP"
        And the country "Great Britain" is valid for store "Austria"
        And the currency "EUR" has a exchange-rate to currency "GBP" of "0.5"
        When I open the product "T-Shirt" in the storefront
        And I switch the storefront currency to "GBP"
        Then the product page should show the price "£60.00"
        And the product page should show the tax line "incl. 20% Tax (£10.00)"

    # Defect (product decision, plan decision 4): the storefront always shows gross prices. Whether a store
    # shows prices with or without tax comes from TaxationDisplayProviderInterface, whose only implementation
    # (CoreBundle DefaultTaxationDisplayProvider::displayWithTax()) returns true; there is no store or
    # configuration setting, so a B2B store cannot show net prices ("excl. VAT") without custom code.
    @wip
    Scenario: A store that shows net prices
        Given the site has a store "B2B" with country "Austria" and currency "EUR"
        And the product "T-Shirt" is priced at 10000 for store "B2B"
        And the product "T-Shirt" is available in store "B2B"
        When I change my current store to "B2B"
        And I open the product "T-Shirt" in the storefront
        Then the product page should show the price "€100.00"
        And the product page should show the prices excluding tax
