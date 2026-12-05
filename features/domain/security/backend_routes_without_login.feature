@domain @security
Feature: The backend is only reachable with a login to Pimcore Studio
    In order to keep the data and the settings of the shop away from anyone who is not logged in
    As an operator of the shop
    I want every backend route of CoreShop to sit behind the firewall of Pimcore Studio

    # Pimcore 2026 has no firewall for /admin any more (the classic admin interface is gone): a route below /admin
    # runs without any login. CoreShop's backend routes therefore only exist below /pimcore-studio/api, where the
    # firewall of Pimcore Studio answers every request without a session with 401.

    Scenario: No backend route of CoreShop answers below /admin
        Then the backend should answer these requests without login with 404:
            | method | path                                                     |
            | GET    | /admin/coreshop/countries/list                           |
            | GET    | /admin/coreshop/countries/list-options                   |
            | GET    | /admin/coreshop/cart_price_rules/list-options            |
            | POST   | /admin/coreshop/countries/save?id=1                      |
            | POST   | /admin/coreshop/countries/add                            |
            | DELETE | /admin/coreshop/countries/delete?id=1                    |
            | GET    | /admin/coreshop/currencies/get-config                    |
            | GET    | /admin/coreshop/settings/get-settings                    |
            | GET    | /admin/coreshop/resource/config                          |
            | GET    | /admin/coreshop/helper/get-nice-path                     |
            | GET    | /admin/coreshop/menus                                    |
            | GET    | /admin/coreshop/order/get-states                         |
            | GET    | /admin/coreshop/order/get-folder-configuration           |
            | POST   | /admin/coreshop/order-payment/add-payment                |
            | GET    | /admin/coreshop/order-invoice/render?id=1                |
            | GET    | /admin/coreshop/messenger/list-receivers                 |
            | GET    | /admin/coreshop/report/get-data?report=products          |
            | GET    | /admin/coreshop/grid/actions/coreshop_order              |
            | POST   | /admin/coreshop/grid/apply-action                        |
            | GET    | /admin/coreshop/dynamic-dropdown/options                 |
            | POST   | /admin/coreshop/variant/generate                         |

    Scenario: The backend routes of CoreShop refuse a request without login
        Then the backend should answer these requests without login with 401:
            | method | path                                                                   |
            | GET    | /pimcore-studio/api/coreshop/countries/list                            |
            | GET    | /pimcore-studio/api/coreshop/countries/list-options                    |
            | POST   | /pimcore-studio/api/coreshop/countries/save?id=1                       |
            | GET    | /pimcore-studio/api/coreshop/currencies/get-config                     |
            | GET    | /pimcore-studio/api/coreshop/settings/get-settings                     |
            | GET    | /pimcore-studio/api/coreshop/resource/config                           |
            | GET    | /pimcore-studio/api/coreshop/menus                                     |
            | GET    | /pimcore-studio/api/coreshop/order/get-states                          |
            | POST   | /pimcore-studio/api/coreshop/grid/apply-action                         |
            | GET    | /pimcore-studio/api/coreshop-studio-form/schema/coreshop_country       |
