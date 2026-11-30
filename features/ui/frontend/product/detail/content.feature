@ui @product
Feature: Texts, images, breadcrumbs and SEO data of the product page

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site has a product "T-Shirt" priced at 10000
        And the product is active and published and available for store "Austria"

    Scenario: The texts of a product
        Given the site has a manufacturer "Shirtmaker"
        And the manufacturer "Shirtmaker" is published
        And the product "T-Shirt" ean is "9001234567890"
        And the product "T-Shirt" has manufacturer "Shirtmaker"
        And the product "T-Shirt" short description is "A plain cotton shirt"
        And the product "T-Shirt" description is "<p>Made of <strong>organic</strong> cotton.</p>"
        When I open the product "T-Shirt" in the storefront
        Then the product page should show:
            | name              | T-Shirt                  |
            | ean               | 9001234567890            |
            | brand             | Shirtmaker               |
            | short description | A plain cotton shirt     |
            | description       | Made of organic cotton.  |

    Scenario: An unpublished manufacturer is not shown as the brand
        Given the site has a manufacturer "Shirtmaker"
        And the product "T-Shirt" has manufacturer "Shirtmaker"
        When I open the product "T-Shirt" in the storefront
        Then the product page should show:
            | brand |  |

    Scenario: A product without texts
        When I open the product "T-Shirt" in the storefront
        Then the product page should show:
            | name              | T-Shirt                  |
            | ean               |                          |
            | brand             |                          |
            | short description |                          |
            | description       | No description available |
        And the product page should show no images
        And the product page should show no quantity price ranges
        And the product page should offer no attributes

    Scenario: The images of a product in the gallery and as thumbnails
        Given the product "T-Shirt" has the images "shirt-front.png, shirt-back.png, shirt-detail.png"
        When I open the product "T-Shirt" in the storefront
        Then the product page should show the images "shirt-front.png, shirt-back.png, shirt-detail.png"
        And the gallery of the product page should show "shirt-front.png"
        When I click the thumbnail "shirt-detail.png" on the product page
        Then the gallery of the product page should show "shirt-detail.png"

    Scenario: The breadcrumbs of a product lead to its first category
        Given the site has a category "Clothes"
        And the site has a category "Shirts"
        And the category "Shirts" is child of category "Clothes"
        And the product "T-Shirt" is in category "Shirts"
        When I open the product "T-Shirt" in the storefront
        Then the breadcrumbs should show "Home, Clothes, Shirts, T-Shirt"
        When I follow the breadcrumb "Clothes"
        Then the category menu should highlight "Clothes"

    Scenario: The breadcrumbs of a product without category
        When I open the product "T-Shirt" in the storefront
        Then the breadcrumbs should show "Home, T-Shirt"

    Scenario: Title and meta description of the product page
        Given the products meta title is "Organic T-Shirt"
        And the products meta description is "The softest shirt of the season"
        When I open the product "T-Shirt" in the storefront
        Then the storefront page title should be "Organic T-Shirt | CoreShop"
        And the storefront page should have the meta "description" "The softest shirt of the season"

    Scenario: Without SEO data the product name is the title
        When I open the product "T-Shirt" in the storefront
        Then the storefront page title should be "T-Shirt | CoreShop"
