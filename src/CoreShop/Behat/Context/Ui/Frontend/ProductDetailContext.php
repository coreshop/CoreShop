<?php

declare(strict_types=1);

/*
 * CoreShop
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 *
 */

namespace CoreShop\Behat\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Session;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Frontend\ProductDetailElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Frontend\FeatureExamplesTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use CoreShop\Bundle\TestBundle\Registry\TypeRegistryInterface;
use CoreShop\Bundle\TestBundle\Service\JavascriptHelper;
use CoreShop\Component\Core\Model\ProductInterface;
use Pimcore\File;
use Pimcore\Model\DataObject\Concrete;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webmozart\Assert\Assert;

/**
 * The product detail page of the storefront: prices, tax, stock, units, quantity price ranges,
 * images, texts, variant attributes, adding to the cart and the wishlist.
 *
 * Names and values are captured with their quotes (see {@see StepArgumentTrait}); lists are
 * comma separated.
 */
final class ProductDetailContext implements Context
{
    use StepArgumentTrait;
    use FeatureExamplesTrait;

    private ?FeatureNode $feature = null;

    private ?string $refusedQuantityMessage = null;

    public function __construct(
        private Session $session,
        private StorefrontPageInterface $storefrontPage,
        private ProductDetailElementInterface $productDetail,
        private TranslatorInterface $translator,
        private TypeRegistryInterface $types,
    ) {
    }

    #[BeforeScenario]
    public function rememberFeature(BeforeScenarioScope $scope): void
    {
        $this->feature = $scope->getFeature();
        $this->refusedQuantityMessage = null;
    }

    /**
     * The product page by the product's URL slug (what the storefront links to), optionally with a
     * query string. "the product" / "the variant" are the last ones of the scenario.
     */
    #[When('/^I open the (product(?: "[^"]+")?|variant) in the storefront(?: through its slug)?(?: with ("[^"]*"))?$/')]
    public function iOpenTheProductInTheStorefront(ProductInterface $product, ?string $query = null): void
    {
        $query = $this->unquote((string) $query);
        $path = $product instanceof Concrete ? (string) $product->getClass()->getLinkGenerator()?->generate($product, ['_locale' => 'en']) : '';

        Assert::notEmpty($path, sprintf('The product "%s" has no link.', $product->getName()));

        $this->storefrontPage->openPath($path . ('' !== $query ? '?' . $query : ''));
        JavascriptHelper::waitForVariantsToBeReady($this->session);
    }

    /**
     * The legacy route `coreshop_product_detail` (`/en/shop/<name>~p<id>`).
     */
    #[When('/^I open the (product(?: "[^"]+")?|variant) in the storefront through its legacy link$/')]
    public function iOpenTheProductThroughItsLegacyLink(ProductInterface $product): void
    {
        $this->storefrontPage->openRoute('coreshop_product_detail', [
            'name' => File::getValidFilename((string) $product->getName()),
            'product' => $product->getId(),
        ]);
    }

    #[Then('/^the product page should show the product ("[^"]+")$/')]
    public function theProductPageShouldShowTheProduct(string $name): void
    {
        Assert::same($this->productDetail->getName(), $this->unquote($name), $this->failure('The product page shows the product "%s", expected "%s".'));
    }

    #[Then('/^the product page should show the price ("[^"]+")$/')]
    public function theProductPageShouldShowThePrice(string $price): void
    {
        $this->assertPrices($this->unquote($price), '', '');
    }

    /**
     * The price and the struck-through price before the discount (or the retail price).
     */
    #[Then('/^the product page should show the price ("[^"]+") instead of ("[^"]+")$/')]
    public function theProductPageShouldShowThePriceInsteadOf(string $price, string $old): void
    {
        $this->assertPrices($this->unquote($price), $this->unquote($old), '');
    }

    #[Then('/^the product page should show the price ("[^"]+") instead of ("[^"]+") with a discount of ("[^"]+")$/')]
    public function theProductPageShouldShowThePriceInsteadOfWithADiscount(string $price, string $old, string $discount): void
    {
        $this->assertPrices($this->unquote($price), $this->unquote($old), $this->unquote($discount));
    }

    /**
     * For scenario outlines: "" for no old price / no discount.
     */
    #[Then('/^the product page should show the price ("[^"]+"), the old price ("[^"]*") and the discount ("[^"]*")$/')]
    public function theProductPageShouldShowThePrices(string $price, string $old, string $discount): void
    {
        $this->assertPrices($this->unquote($price), $this->unquote($old), $this->unquote($discount));
    }

    #[Then('/^the product page should show the prices (including|excluding) tax$/')]
    public function theProductPageShouldShowThePricesIncludingTax(string $mode): void
    {
        Assert::same($this->productDetail->getPrices()['taxLabel'], 'including' === $mode ? 'incl' : 'excl', $this->failure('The prices are labelled "%s", expected "%s".'));
    }

    #[Then('/^the product page should show the tax line ("[^"]+")$/')]
    public function theProductPageShouldShowTheTaxLine(string $line): void
    {
        Assert::same($this->productDetail->getTaxLine(), $this->unquote($line), $this->failure('The tax line is "%s", expected "%s".'));
    }

    #[Then('/^the product page should show no tax line$/')]
    public function theProductPageShouldShowNoTaxLine(): void
    {
        Assert::null($this->productDetail->getTaxLine(), $this->failure('The product page shows the tax line "%s".'));
    }

    #[Then('/^the product page should show the product as (in stock|out of stock)$/')]
    public function theProductPageShouldShowTheProductAs(string $state): void
    {
        $stock = $this->productDetail->getStock();
        $key = 'in stock' === $state ? 'in_stock' : 'out_of_stock';

        Assert::same($stock['state'], str_replace(' ', '-', $state), $this->failure('The stock badge is "%s", expected "%s".'));
        Assert::same($stock['text'], $this->translator->trans('coreshop.ui.' . $key, [], null, 'en'), $this->failure('The stock badge reads "%s", expected "%s".'));
    }

    /**
     * Texts of the page; columns of the rows: `name`, `ean`, `brand`, `short description`,
     * `description` — "" for not shown.
     */
    #[Then('/^the product page should show:$/')]
    public function theProductPageShouldShow(TableNode $table): void
    {
        $details = $this->productDetail->getDetails();

        foreach ($table->getRowsHash() as $field => $expected) {
            Assert::keyExists($details, $field, sprintf('Unknown text "%s" of the product page, known: %s.', $field, implode(', ', array_keys($details))));
            Assert::same((string) $details[$field], (string) $expected, sprintf('The %s of the product page is "%%s", expected "%%s".', $field));
        }
    }

    #[Then('/^the product page should (not )?offer adding the product to the cart$/')]
    public function theProductPageShouldOfferAddingToTheCart(?string $not = null): void
    {
        Assert::same($this->productDetail->canAddToCart(), '' === (string) $not, $this->failure(sprintf('The product page %s an add-to-cart button.', '' === (string) $not ? 'has no' : 'has')));
    }

    #[Then('/^the product page should show the add-to-cart button disabled with the hint ("[^"]+")$/')]
    public function theProductPageShouldShowTheAddToCartButtonDisabled(string $hint): void
    {
        Assert::false($this->productDetail->canAddToCart(), $this->failure('The add-to-cart button of the product page is enabled.'));
        Assert::same($this->productDetail->getAddToCartHint(), $this->unquote($hint), $this->failure('The add-to-cart hint is "%s", expected "%s".'));
    }

    #[Then('/^the product page should show no add-to-cart hint$/')]
    public function theProductPageShouldShowNoAddToCartHint(): void
    {
        Assert::null($this->productDetail->getAddToCartHint(), $this->failure('The product page shows the add-to-cart hint "%s".'));
    }

    /**
     * Posts the add-to-cart form with the page's CSRF token without pressing its button, like a crafted
     * request: proves what the server accepts when the button is disabled.
     */
    #[When('/^I submit the add-to-cart form of the product page directly(?: with the quantity ("[^"]+"))?$/')]
    public function iSubmitTheAddToCartFormDirectly(?string $quantity = null): void
    {
        $this->productDetail->submitAddToCartFormDirectly(null !== $quantity && '' !== $quantity ? $this->unquote($quantity) : null);
    }

    #[Then('/^the product page should (not )?offer adding the product to the wishlist$/')]
    public function theProductPageShouldOfferAddingToTheWishlist(?string $not = null): void
    {
        Assert::same($this->productDetail->canAddToWishlist(), '' === (string) $not, $this->failure(sprintf('The product page %s an add-to-wishlist button.', '' === (string) $not ? 'has no' : 'has')));
    }

    #[When('/^I add the product to the cart from the product page$/')]
    public function iAddTheProductToTheCartFromTheProductPage(): void
    {
        $this->productDetail->addToCart();
    }

    #[When('/^I add ("[^"]*") of the product to the cart from the product page(?: in the unit ("[^"]+"))?$/')]
    public function iAddOfTheProductToTheCartFromTheProductPage(string $quantity, ?string $unit = null): void
    {
        $this->productDetail->addToCart($this->unquote($quantity), null !== $unit ? $this->unquote($unit) : null);
    }

    /**
     * Submits the form like a crafted request would: without the browser's checks of the quantity
     * field (`min`, `step`).
     */
    #[When('/^I add ("[^"]*") of the product to the cart from the product page without the browser\'s validation$/')]
    public function iAddOfTheProductWithoutTheBrowsersValidation(string $quantity): void
    {
        $this->productDetail->addToCart($this->unquote($quantity), null, false);
    }

    #[When('/^I try to add ("[^"]*") of the product to the cart from the product page$/')]
    public function iTryToAddOfTheProductToTheCart(string $quantity): void
    {
        $this->refusedQuantityMessage = $this->productDetail->tryToAddToCart($this->unquote($quantity));
    }

    #[Then('/^the browser should have refused the quantity$/')]
    public function theBrowserShouldHaveRefusedTheQuantity(): void
    {
        Assert::notNull($this->refusedQuantityMessage, $this->failure('The browser submitted the add-to-cart form.'));
        Assert::notEmpty($this->refusedQuantityMessage, $this->failure('The form was not submitted, but the quantity field reports no validation error.'));
    }

    #[Then('/^the quantity field of the product page should show ("[^"]*")$/')]
    public function theQuantityFieldShouldShow(string $value): void
    {
        Assert::same($this->productDetail->getQuantityField()['value'], $this->unquote($value), $this->failure('The quantity field shows "%s", expected "%s".'));
    }

    /**
     * The HTML constraints of the quantity field (`min`, `step`) and the precision the storefront
     * script uses (`data-cs-unit-precision`).
     */
    #[Then('/^the quantity field of the product page should accept steps of ("[^"]+") from ("[^"]+") with the precision ("\d+")$/')]
    public function theQuantityFieldShouldAcceptStepsOf(string $step, string $min, string $precision): void
    {
        $field = $this->productDetail->getQuantityField();

        Assert::same(
            [$field['step'], $field['min'], $field['precision']],
            [$this->unquote($step), $this->unquote($min), $this->unquote($precision)],
            $this->failure(sprintf('The quantity field has step "%s", min "%s" and precision "%s".', (string) $field['step'], (string) $field['min'], (string) $field['precision'])),
        );
    }

    #[When('/^I (increase|decrease) the quantity on the product page(?: (\d+) times)?$/')]
    public function iIncreaseTheQuantity(string $direction, ?string $times = null): void
    {
        $count = '' === (string) $times ? 1 : (int) $times;

        $this->productDetail->useQuantitySpinner('increase' === $direction ? $count : -$count);
    }

    #[Then('/^the product page should offer the units ("[^"]+")$/')]
    public function theProductPageShouldOfferTheUnits(string $units): void
    {
        $this->assertList($this->unquote($units), $this->productDetail->getUnitOptions(), 'units of the unit select');
    }

    #[When('/^I choose the unit ("[^"]+") on the product page$/')]
    public function iChooseTheUnitOnTheProductPage(string $unit): void
    {
        $this->productDetail->chooseUnit($this->unquote($unit));
    }

    #[Then('/^the product page should show the default unit price as ("[^"]+")$/')]
    public function theProductPageShouldShowTheDefaultUnitPriceAs(string $label): void
    {
        Assert::same($this->productDetail->getUnitPrices()['default'], $this->unquote($label), $this->failure('The default unit price is labelled "%s", expected "%s".'));
    }

    /**
     * The card of the additional units: columns `unit` (name), `price`, `conversion`.
     */
    #[Then('/^the product page should show the additional unit prices:$/')]
    public function theProductPageShouldShowTheAdditionalUnitPrices(TableNode $table): void
    {
        $this->assertRows($table, $this->productDetail->getUnitPrices()['units'], 'additional unit prices');
    }

    /**
     * Rows of the quantity price ranges table in the order shown; columns (any subset): `unit`
     * (name, "" for ranges without unit), `from`, `price`, `priceExcl`, `note`, `bestOffer` (`yes`/"").
     */
    #[Then('/^the product page should show the quantity price ranges:$/')]
    public function theProductPageShouldShowTheQuantityPriceRanges(TableNode $table): void
    {
        $this->assertRows($table, $this->productDetail->getQuantityPriceRanges(), 'quantity price ranges');
    }

    #[Then('/^the product page should show no quantity price ranges$/')]
    public function theProductPageShouldShowNoQuantityPriceRanges(): void
    {
        Assert::false($this->productDetail->hasQuantityPriceRanges(), $this->failure('The product page shows quantity price ranges.'));
    }

    /**
     * The gallery and its thumbnails show these images (file names, in this order), and the browser
     * has loaded every one of them (the thumbnails were generated and served).
     */
    #[Then('/^the product page should show the images ("[^"]*")$/')]
    public function theProductPageShouldShowTheImages(string $images): void
    {
        $shown = $this->productDetail->getImages();

        $this->assertList($this->unquote($images), $shown['main'], 'images of the gallery');
        $this->assertList($this->unquote($images), $shown['thumbnails'], 'thumbnails of the gallery');
        Assert::true($shown['loaded'], $this->failure('Not every image of the gallery could be loaded.'));
    }

    #[Then('/^the gallery of the product page should show ("[^"]+")$/')]
    public function theGalleryShouldShow(string $image): void
    {
        Assert::same($this->productDetail->getShownImage(), $this->unquote($image), $this->failure('The gallery shows %s, expected %s.'));
    }

    #[When('/^I click the thumbnail ("[^"]+") on the product page$/')]
    public function iClickTheThumbnail(string $image): void
    {
        $this->productDetail->chooseThumbnail($this->unquote($image));
    }

    #[Then('/^the product page should show no images$/')]
    public function theProductPageShouldShowNoImages(): void
    {
        $this->theProductPageShouldShowTheImages('""');
    }

    #[When('/^I add the product to the wishlist from the product page$/')]
    public function iAddTheProductToTheWishlistFromTheProductPage(): void
    {
        $this->productDetail->addToWishlist();
    }

    #[When('/^I remove the product from the wishlist on the product page$/')]
    public function iRemoveTheProductFromTheWishlistOnTheProductPage(): void
    {
        $this->productDetail->removeFromWishlist();
    }

    #[Then('/^the product page should show the product (not )?in the wishlist$/')]
    public function theProductPageShouldShowTheProductInTheWishlist(?string $not = null): void
    {
        $in = '' === (string) $not;

        Assert::same($this->productDetail->isInWishlist(), $in, $this->failure(sprintf('The product page shows the product %s the wishlist.', $in ? 'not in' : 'in')));
        Assert::same($this->productDetail->canAddToWishlist(), !$in, $this->failure(sprintf('The product page %s the add-to-wishlist button.', $in ? 'still shows' : 'does not show')));
    }

    /**
     * Every attribute of the variant selector in the order shown: columns `group`, `attribute`,
     * `state` (`selected`, `enabled`, `disabled`).
     */
    #[Then('/^the product page should offer the attributes:$/')]
    public function theProductPageShouldOfferTheAttributes(TableNode $table): void
    {
        $actual = [];

        foreach ($this->productDetail->getAttributeGroups() as $group => $attributes) {
            foreach ($attributes as $attribute) {
                $actual[] = ['group' => (string) $group, 'attribute' => $attribute['name'], 'state' => $attribute['state']];
            }
        }

        $this->assertRows($table, $actual, 'attributes of the variant selector');
    }

    #[Then('/^the product page should offer no attributes$/')]
    public function theProductPageShouldOfferNoAttributes(): void
    {
        Assert::same($this->productDetail->getAttributeGroups(), [], $this->failure('The product page offers attributes.'));
    }

    #[When('/^I choose ("[^"]+") of ("[^"]+") on the product page$/')]
    public function iChooseTheAttributeOnTheProductPage(string $attribute, string $group): void
    {
        $this->productDetail->chooseAttribute($this->unquote($group), $this->unquote($attribute), false);
    }

    #[When('/^I choose ("[^"]+") of ("[^"]+") on the product page and get to its variant$/')]
    public function iChooseTheAttributeAndGetToItsVariant(string $attribute, string $group): void
    {
        $this->productDetail->chooseAttribute($this->unquote($group), $this->unquote($attribute), true);
        JavascriptHelper::waitForVariantsToBeReady($this->session);
    }

    #[Then('/^I should be on the page of the (product(?: "[^"]+")?|variant)$/')]
    public function iShouldBeOnThePageOfTheProduct(ProductInterface $product): void
    {
        $path = $product instanceof Concrete ? (string) $product->getClass()->getLinkGenerator()?->generate($product, ['_locale' => 'en']) : '';

        Assert::same($this->storefrontPage->getCurrentPath(), $path, $this->failure('The storefront shows "%s", expected the page of the product, "%s".'));
    }

    /**
     * Compares the `rule` (`price rule`, `specific price rule`) and `type` columns of the examples of
     * the feature with the registered product price rule actions (type registry "product price rule
     * action" of the testing kit).
     */
    #[Then('/^every product price rule action should be covered by the examples of this feature$/')]
    public function everyProductPriceRuleActionShouldBeCovered(): void
    {
        $problems = $this->types->findCoverageProblems('product price rule action', $this->rowsOfTheExamples($this->feature?->getFile()));

        if ([] !== $problems) {
            throw new \RuntimeException(sprintf("The product price rule actions and the examples do not match:\n%s", implode("\n", $problems)));
        }
    }

    private function assertPrices(string $price, string $old, string $discount): void
    {
        $prices = $this->productDetail->getPrices();
        $actual = [$prices['price'], $prices['old'], $prices['discount']];
        $expected = [$price, '' === $old ? [] : [$old], '' === $discount ? null : sprintf('(-%s)', $discount)];

        if ($actual !== $expected) {
            throw new \RuntimeException(sprintf(
                'The product page shows the price "%s", the old price(s) "%s" and the discount "%s"; expected "%s", "%s", "%s": %s',
                (string) $prices['price'],
                implode(', ', $prices['old']),
                (string) $prices['discount'],
                $price,
                $old,
                '' === $discount ? '' : $expected[2],
                $this->storefrontPage->describe(),
            ));
        }
    }

    /**
     * @param list<array<string, string>> $actual
     */
    private function assertRows(TableNode $table, array $actual, string $what): void
    {
        $expected = $table->getColumnsHash();
        $columns = array_keys($expected[0] ?? []);
        $actual = array_map(
            static function (array $row) use ($columns): array {
                $compared = [];

                foreach ($columns as $column) {
                    $compared[$column] = (string) ($row[$column] ?? '?');
                }

                return $compared;
            },
            $actual,
        );

        if ($expected !== $actual) {
            throw new \RuntimeException(sprintf(
                "Expected the %s\n%s\ngot\n%s\n(%s)",
                $what,
                json_encode($expected, \JSON_UNESCAPED_UNICODE | \JSON_PRETTY_PRINT),
                json_encode($actual, \JSON_UNESCAPED_UNICODE | \JSON_PRETTY_PRINT),
                $this->storefrontPage->describe(),
            ));
        }
    }

    /**
     * @param list<string> $actual
     */
    private function assertList(string $expected, array $actual, string $what): void
    {
        $expected = '' === trim($expected) ? [] : array_values(array_map('trim', explode(',', $expected)));

        if ($expected !== $actual) {
            throw new \RuntimeException(sprintf('Expected the %s "%s", got "%s": %s', $what, implode(', ', $expected), implode(', ', $actual), $this->storefrontPage->describe()));
        }
    }

    /**
     * A failure message for Webmozart's assertions (which fill in `%s`) with the current page.
     */
    private function failure(string $message): string
    {
        return $message . ' (' . str_replace('%', '%%', $this->storefrontPage->describe()) . ')';
    }
}
