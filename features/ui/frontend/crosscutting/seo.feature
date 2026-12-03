@ui @crosscutting
Feature: Page titles and meta tags of the storefront (SEO)
  Products, categories and document pages put their title, meta description and Open Graph tags into the head
  (SEOBundle extractors through SEOPresentation): the meta title and description win over the name and the
  (short) description; og:image is the "coreshop_seo" thumbnail of the product's first image with the host.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a configuration
    And the store "Austria" is the default store
    And the site has a category "Shirts"
    And the site has a product "T-Shirt" priced at 1000
    And the product is active and published and available for store "Austria"
    And the product "T-Shirt" is in category "Shirts"

  Scenario: A product with SEO data and an image
    Given the products meta title is "Organic T-Shirt"
    And the products meta description is "The softest shirt of the season"
    And the product "T-Shirt" has the images "front.png"
    # Pimcore takes the host of og:image from the request, except "localhost" (then the domain of the system settings)
    When I open the storefront path "/en/t-shirt" on the host "127.0.0.1"
    Then the storefront page title should be "Organic T-Shirt | CoreShop"
    And the storefront page should have the meta "description" "The softest shirt of the season"
    And the storefront page should have the meta "og:title" "Organic T-Shirt"
    And the storefront page should have the meta "og:description" "The softest shirt of the season"
    And the storefront page should have the meta "og:type" "product"
    And the storefront page should have the meta "og:image" "/^http:\/\/127\.0\.0\.1(:\d+)?\/.*coreshop_seo\/front.*\.(png|jpe?g|webp|avif)$/"

  Scenario: A product without SEO data shows its name and short description
    Given the product "T-Shirt" short description is "A plain cotton shirt"
    When I open the product "T-Shirt" in the storefront
    Then the storefront page title should be "T-Shirt | CoreShop"
    And the storefront page should have the meta "description" "A plain cotton shirt"
    And the storefront page should have the meta "og:title" "T-Shirt"
    And the storefront page should have the meta "og:description" "A plain cotton shirt"
    And the storefront page should have the meta "og:type" "product"
    And the storefront page should have the meta "og:image" ""

  Scenario: A category with SEO data
    Given the category "Shirts" has the meta title "All our shirts"
    And the category "Shirts" has the meta description "Shirts made of organic cotton"
    And the category "Shirts" has the description "<p>Our <strong>shirts</strong></p>"
    When I open the category "Shirts" in the storefront
    Then the storefront page title should be "All our shirts | CoreShop"
    And the storefront page should have the meta "description" "Shirts made of organic cotton"
    And the storefront page should have the meta "og:title" "All our shirts"
    And the storefront page should have the meta "og:description" "Shirts made of organic cotton"
    And the storefront page should have the meta "og:type" "product.group"

  Scenario: A category without SEO data shows its name and its description without HTML
    Given the category "Shirts" has the description "<p>Our <strong>shirts</strong></p>"
    When I open the category "Shirts" in the storefront
    Then the storefront page title should be "Shirts | CoreShop"
    And the storefront page should have the meta "description" "Our shirts"
    And the storefront page should have the meta "og:title" "Shirts"
    And the storefront page should have the meta "og:type" "product.group"

  Scenario: A document page shows its title and description
    Given there is a document-page at path "/" with key "about"
    And the documents controller is "CoreShop\Bundle\FrontendBundle\Controller\IndexController::indexAction"
    And the documents title is "About our shop"
    And the documents description is "Who we are and what we sell"
    When I open the storefront path "/about"
    Then the storefront page title should be "About our shop | CoreShop"
    And the storefront page should have the meta "description" "Who we are and what we sell"

  Scenario: A document page without title is called like the shop
    Given there is a document-page at path "/" with key "about"
    And the documents controller is "CoreShop\Bundle\FrontendBundle\Controller\IndexController::indexAction"
    When I open the storefront path "/about"
    Then the storefront page title should be "CoreShop"
    And the storefront page should have the meta "description" ""
