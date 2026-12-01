@ui_studio @settings
Feature: Changing the CoreShop settings in Pimcore Studio
    In order to configure my shop per store
    As an administrator
    I want to change the settings of every store and keep them

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a country "Germany" with currency "EUR"
        And the site has a store "Germany" with country "Germany" and currency "EUR"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Changing every setting of a store
        When I open the CoreShop settings panel
        Then the settings should list the stores "Austria, Germany"
        And the settings of the store "Austria" should be open
        When I switch on the "guest_checkout" field
        And I open the "category" section of the form
        Then the "category_list_mode" field should offer exactly "List, Grid"
        And the "category_variant_mode" field should offer exactly "Hide, Include, Include Parent Object"
        When I fill in the form with:
            | category_list_mode                  | Grid       |
            | category_list_per_page              | 10, 20, 30 |
            | category_list_per_page_default      | 20         |
            | category_list_include_subcategories | on         |
            | category_grid_per_page              | 6, 12      |
            | category_grid_per_page_default      | 12         |
            | category_variant_mode               | Include    |
        And I open the "quote" section of the form
        And I fill in the form with:
            | quote_prefix | Q-  |
            | quote_suffix | -AT |
        And I open the "order" section of the form
        And I fill in the form with:
            | order_prefix | O-  |
            | order_suffix | -AT |
        And I open the "invoice" section of the form
        And I fill in the form with:
            | invoice_prefix | IN-     |
            | invoice_suffix | -AT     |
            | invoice_wkhtml | -T 10mm |
        And I open the "shipping" section of the form
        And I fill in the form with:
            | shipment_prefix | SH-     |
            | shipment_suffix | -AT     |
            | shipment_wkhtml | -B 10mm |
        And I save the settings
        Then the stored configuration of the store "Austria" should be:
            | system.guest.checkout                       | true       |
            | system.category.list.mode                   | grid       |
            | system.category.list.per_page               | 10, 20, 30 |
            | system.category.list.per_page.default       | 20         |
            | system.category.list.include_subcategories  | true       |
            | system.category.grid.per_page               | 6, 12      |
            | system.category.grid.per_page.default       | 12         |
            | system.category.variant_mode                | include    |
            | system.quote.prefix                         | Q-         |
            | system.quote.suffix                         | -AT        |
            | system.order.prefix                         | O-         |
            | system.order.suffix                         | -AT        |
            | system.invoice.prefix                       | IN-        |
            | system.invoice.suffix                       | -AT        |
            | system.invoice.wkhtml                       | -T 10mm    |
            | system.shipment.prefix                      | SH-        |
            | system.shipment.suffix                      | -AT        |
            | system.shipment.wkhtml                      | -B 10mm    |
        And the stored configuration of the store "Germany" should be empty
        When I reload the settings
        Then the settings of the store "Austria" should be open
        And the "guest_checkout" field should be switched on
        When I open the "category" section of the form
        And I open the "quote" section of the form
        And I open the "order" section of the form
        And I open the "invoice" section of the form
        And I open the "shipping" section of the form
        Then the form should show:
            | category_list_mode                  | Grid       |
            | category_list_per_page              | 10, 20, 30 |
            | category_list_per_page_default      | 20         |
            | category_list_include_subcategories | on         |
            | category_grid_per_page              | 6, 12      |
            | category_grid_per_page_default      | 12         |
            | category_variant_mode               | Include    |
            | quote_prefix                        | Q-         |
            | quote_suffix                        | -AT        |
            | order_prefix                        | O-         |
            | order_suffix                        | -AT        |
            | invoice_prefix                      | IN-        |
            | invoice_suffix                      | -AT        |
            | invoice_wkhtml                      | -T 10mm    |
            | shipment_prefix                     | SH-        |
            | shipment_suffix                     | -AT        |
            | shipment_wkhtml                     | -B 10mm    |

    Scenario: Every store has its own settings
        Given the store "Austria" has the configuration:
            | system.order.prefix | AT- |
        And the store "Germany" has the configuration:
            | system.order.prefix | DE- |
        When I open the CoreShop settings panel
        And I open the "order" section of the form
        Then the "order_prefix" field should be "AT-"
        When I open the settings of the store "Germany"
        And I open the "order" section of the form
        Then the "order_prefix" field should be "DE-"
        When I set the "order_prefix" field to "DE2-"
        And I save the settings
        Then the stored configuration of the store "Austria" should be:
            | system.order.prefix | AT- |
        And the stored configuration of the store "Germany" should be:
            | system.order.prefix | DE2- |
        When I reload the settings
        And I open the "order" section of the form
        Then the "order_prefix" field should be "AT-"
        When I open the settings of the store "Germany"
        And I open the "order" section of the form
        Then the "order_prefix" field should be "DE2-"

    Scenario: The settings without a store apply to every store until it has its own
        Given the site has the configuration:
            | system.guest.checkout | true |
            | system.order.prefix   | O    |
        When I open the CoreShop settings panel
        Then the "guest_checkout" field should be switched on
        When I open the "order" section of the form
        Then the "order_prefix" field should be "O"
        When I set the "order_prefix" field to "AT-"
        And I save the settings
        Then the stored configuration of the store "Austria" should be:
            | system.order.prefix | AT- |
        And the store "Austria" should use the configuration:
            | system.order.prefix   | AT-  |
            | system.guest.checkout | true |
        And the store "Germany" should use the configuration:
            | system.order.prefix   | O    |
            | system.guest.checkout | true |
        And the stored configuration without a store should be:
            | system.order.prefix   | O    |
            | system.guest.checkout | true |

    Scenario: The allowed numbers of products per page are sorted and only numbers are kept
        When I open the CoreShop settings panel
        And I open the "category" section of the form
        And I set the "category_list_per_page" field to "36, 12, many, 24"
        And I save the settings
        Then the stored configuration of the store "Austria" should be:
            | system.category.list.per_page | 12, 24, 36 |
        When I reload the settings
        And I open the "category" section of the form
        Then the "category_list_per_page" field should be "12, 24, 36"
