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
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Page\Frontend\CartCreatePageInterface;
use CoreShop\Behat\Page\Frontend\CartPageInterface;
use CoreShop\Behat\Page\Frontend\CartsListPageInterface;
use CoreShop\Behat\Page\Frontend\ProductPageInterface;
use CoreShop\Bundle\TestBundle\Service\NotificationCheckerInterface;
use CoreShop\Bundle\TestBundle\Service\NotificationType;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use CoreShop\Component\Product\Model\ProductUnitInterface;
use Pimcore\Model\DataObject\Concrete;
use Webmozart\Assert\Assert;

final class CartContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private NotificationCheckerInterface $notificationChecker,
        private CartPageInterface $cartPage,
        private CartCreatePageInterface $cartCreatePage,
        private CartsListPageInterface $cartsListPage,
        private ProductPageInterface $productPage,
    ) {
    }

    #[When('I see the summary of my cart')]
    public function iOpenCartSummaryPage(): void
    {
        $this->cartPage->open();
    }

    #[Then('my cart should be empty')]
    #[Then('cart should be empty with no value')]
    public function iShouldBeNotifiedThatMyCartIsEmpty(): void
    {
        $this->cartPage->open();

        Assert::true($this->cartPage->isEmpty());
    }

    #[Given('/^I add this (product) to the cart$/')]
    #[Given('/^I add (product "[^"]+") to the cart$/')]
    public function iAddProductToTheCart(ProductInterface $product): void
    {
        $path = null;

        if ($product instanceof Concrete) {
            $path = $product->getClass()->getLinkGenerator()->generate($product, ['_locale' => 'en']);
        }

        $this->productPage->tryToOpenWithUri($path);
        $this->productPage->addToCart();

        $this->sharedStorage->set('product', $product);
    }

    #[Given('/^I add (\d+) of this (product) to the cart$/')]
    public function iAddQuantityProductToTheCart($quantity, ProductInterface $product): void
    {
        $path = null;

        if ($product instanceof Concrete) {
            $path = $product->getClass()->getLinkGenerator()->generate($product, ['_locale' => 'en']);
        }

        $this->productPage->tryToOpenWithUri($path);
        $this->productPage->addToCartWithQuantity($quantity);
    }

    #[Given('/^I add this (product) in (unit "[^"]+") to the cart$/')]
    #[Given('/^I add (product "[^"]+") in (unit "[^"]+") to the cart$/')]
    public function iAddProductInUnitToTheCart(ProductInterface $product, ProductUnitInterface $unit): void
    {
        $unitDefinition = $this->findUnitDefinition($product, $unit);

        $path = null;

        if ($product instanceof Concrete) {
            $path = $product->getClass()->getLinkGenerator()->generate($product, ['_locale' => 'en']);
        }

        $this->productPage->tryToOpenWithUri($path);
        $this->productPage->addToCartInUnit($unitDefinition);

        $this->sharedStorage->set('product', $product);
    }

    #[Given('/^I add (\d+) of this (product) in (unit "[^"]+") to the cart$/')]
    #[Given('/^I add (\d+) of (product "[^"]+") in (unit "[^"]+") to the cart$/')]
    public function iAddQuantityProductInUnitToTheCart($quantity, ProductInterface $product, ProductUnitInterface $unit): void
    {
        $unitDefinition = $this->findUnitDefinition($product, $unit);

        $path = null;

        if ($product instanceof Concrete) {
            $path = $product->getClass()->getLinkGenerator()->generate($product, ['_locale' => 'en']);
        }

        $this->productPage->tryToOpenWithUri($path);
        $this->productPage->addToCartInUnitWithQuantity($unitDefinition, $quantity);

        $this->sharedStorage->set('product', $product);
    }

    #[Given('I removed product :productName from the cart')]
    #[When('I remove product :productName from the cart')]
    public function iRemoveProductFromTheCart(string $productName): void
    {
        $this->cartPage->open();
        $this->cartPage->removeProduct($productName);
    }

    #[Then('/^I should be(?: on| redirected to) the cart summary page$/')]
    public function shouldBeOnMyCartSummaryPage(): void
    {
        $this->cartPage->verify();
    }

    #[Then('I should be notified that the product has been successfully added')]
    public function iShouldBeNotifiedThatItHasBeenSuccessfullyAdded(): void
    {
        $this->notificationChecker->checkNotification('Item added', NotificationType::success());
    }

    #[Then('I should be notified that the voucher has been applied')]
    public function iShouldBeNotifiedThatTheVoucherHasBeenApplied(): void
    {
        $this->notificationChecker->checkNotification('Voucher has been successfully applied', NotificationType::success());
    }

    #[Then('I should be notified that the voucher is invalid')]
    public function iShouldBeNotifiedThatTheVoucherIsInvalid(): void
    {
        $this->notificationChecker->checkNotification('This voucher is invalid', NotificationType::error());
    }

    #[Then('I should be notified that I need to order at least :quantity of :productName')]
    public function iShouldBeNotifiedThatItNeedToOrderAtLeastOf(string $quantity, string $productName): void
    {
        $this->notificationChecker->checkNotification(
            sprintf('You need to order at least %s units of %s.', $quantity, $productName),
            NotificationType::error(),
        );
    }

    #[Then('I should be notified that I can only order a maximum of :quantity of :productName')]
    public function iShouldBeNotifiedThatICanOnlyOrderAMaximumQuantityOf(string $quantity, string $productName): void
    {
        $this->notificationChecker->checkNotification(
            sprintf('You can order a maximum of %s units of %s.', $quantity, $productName),
            NotificationType::error(),
        );
    }

    #[Then('I should be notified that :productName does not have sufficient stock')]
    public function iShouldBeNotifiedThatDoesNotHaveSufficientStock(string $productName): void
    {
        $this->notificationChecker->checkNotification(
            sprintf('%s does not have sufficient stock.', $productName),
            NotificationType::error(),
        );
    }

    #[Then('there should be one item in my cart')]
    public function thereShouldBeOneItemInMyCart(): void
    {
        Assert::true($this->cartPage->isSingleItemOnPage());
    }

    #[Then('this item should have name :itemName')]
    public function thisProductShouldHaveName($itemName): void
    {
        Assert::true($this->cartPage->hasItemNamed($itemName));
    }

    #[Given('/^I apply the voucher code "([^"]+)"$/')]
    public function iApplyTheCartRuleToMyCart($voucherCode): void
    {
        $this->cartPage->applyVoucherCode($voucherCode);
    }

    #[Then('/^I should see "([^"]+)" with unit price "([^"]+)" in my cart$/')]
    public function iShouldSeeProductWithUnitPriceInMyCart($productName, $unitPrice): void
    {
        Assert::same($this->cartPage->getItemUnitPrice($productName), $unitPrice);
    }

    #[Then('/^I should see "([^"]+)" with total price "([^"]+)" in my cart$/')]
    public function iShouldSeeProductWithTotalPriceInMyCart($productName, $totalPrice): void
    {
        Assert::same($this->cartPage->getItemTotalPrice($productName), $totalPrice);
    }

    #[Then('/^I should see (product "[^"]+") in (unit "[^"]+") with unit price "([^"]+)" in my cart$/')]
    public function iShouldSeeProductInUnitWithUnitPriceInMyCart(ProductInterface $product, ProductUnitInterface $unit, $unitPrice): void
    {
        $unitDefinition = $this->findUnitDefinition($product, $unit);

        Assert::same($this->cartPage->getItemUnitPriceWithUnit($product->getName(), $unitDefinition), $unitPrice);
    }

    #[Then('/^I should see (product "[^"]+") in (unit "[^"]+") with total price "([^"]+)" in my cart$/')]
    public function iShouldSeeProductInUnitWithTotalPriceInMyCart(ProductInterface $product, ProductUnitInterface $unit, $totalPrice): void
    {
        $unitDefinition = $this->findUnitDefinition($product, $unit);

        Assert::same($this->cartPage->getItemTotalPriceWithUnit($product->getName(), $unitDefinition), $totalPrice);
    }

    #[Then('/^I should see this (product) with (unit "[^"]+") in my cart$/')]
    #[Then('/^I should see (product "[^"]+") with (unit "[^"]+") in my cart$/')]
    public function iShouldSeeProductWithUnitInMyCart(ProductInterface $product, ProductUnitInterface $unit): void
    {
        $unitDefinition = $this->findUnitDefinition($product, $unit);

        Assert::true($this->cartPage->hasProductInUnit($product->getName(), $unitDefinition));
    }

    #[Then('/^I should see "([^"]+)" with quantity (\d+) in my cart$/')]
    public function iShouldSeeWithQuantityInMyCart($productName, $quantity): void
    {
        Assert::same($this->cartPage->getQuantity($productName), (int) $quantity);
    }

    #[Given('I change :productName quantity to :quantity')]
    public function iChangeQuantityTo($productName, $quantity): void
    {
        $this->cartPage->open();
        $this->cartPage->changeQuantity($productName, $quantity);
    }

    #[When('/^I change "([^"]+)" quantity to "([^"]*)" without the browser\'s validation$/')]
    public function iChangeQuantityWithoutTheBrowsersValidation(string $productName, string $quantity): void
    {
        $this->cartPage->open();
        $this->cartPage->changeQuantity($productName, $quantity, false);
    }

    #[Then('/^the quantity field of "([^"]+)" in my cart should accept steps of "([^"]+)" with the precision "(\d+)"$/')]
    public function theQuantityFieldInMyCartShouldAcceptStepsOf(string $productName, string $step, string $precision): void
    {
        Assert::same($this->cartPage->getQuantityFieldSettings($productName), ['step' => $step, 'precision' => $precision]);
    }

    #[Given('/^I create a new named cart "([^"]+)"$/')]
    public function iCreatedANewNamedCart(string $cartName): void
    {
        $this->cartCreatePage->open();
        $this->cartCreatePage->createNamedCart($cartName);
    }

    #[Then('/^I should be notified that the cart was created$/')]
    public function iShouldBeNotifiedThatTheCartWasCreated(): void
    {
        Assert::true($this->cartCreatePage->checkValidationMessageFor(
            'Cart was created',
        ));
    }

    #[Given('/^I open the cart list page$/')]
    public function iOpenTheCartListPage(): void
    {
        $this->cartsListPage->open();
    }

    #[Given('/^The cart named "([^"]+)" should be selected$/')]
    public function theCartNamedShouldBeSelected(string $name): void
    {
        $this->cartsListPage->open();
        Assert::true($this->cartsListPage->namedCartIsSelected($name));
    }

    #[Given('/^Cart with name "([^"]+)" should have total of "([^"]+)"$/')]
    public function cartWithNameShouldHaveTotal(string $name, string $total): void
    {
        $this->cartsListPage->open();
        Assert::same($this->cartsListPage->getNamedCartTotal($name), $total);
    }

    #[Given('/^I select named cart "([^"]+)"$/')]
    public function iSelectTheNamedCart(string $name): void
    {
        $this->cartsListPage->open();
        $this->cartsListPage->selectNamedCart($name);
    }

    /**
     * The carts of the customer on the cart list page. Columns (any subset): `name` ("My Cart" for an
     * unnamed one), `total`, `selected` (`yes` for the active cart).
     */
    #[Then('/^the cart list should show:$/')]
    public function theCartListShouldShow(TableNode $table): void
    {
        $this->cartsListPage->open();
        $this->assertRecords('carts of the cart list', $this->cartsListPage->getNamedCarts(), $table);
    }

    #[When('/^I delete the named cart ("[^"]+")$/')]
    public function iDeleteTheNamedCart(string $name): void
    {
        $this->cartsListPage->open();
        $this->cartsListPage->deleteNamedCart(trim($name, '"'));
    }

    #[Then('my cart\'s total should be :total')]
    public function myCartsTotalShouldBe($total): void
    {
        $this->cartPage->open();

        Assert::same($this->cartPage->getTotal(), $total);
    }

    /**
     * Every line of the totals block (exactly these): `subtotal`, `subtotal-excl`, `discount`,
     * `discount-excl`, `shipping`, `shipping-excl`, `tax <tax name>`, `payment-fee`, `total-tax`,
     * `total`, `voucher-payment <code>`, `amount-to-pay`, `comment`.
     */
    #[Then('/^the cart should show the totals:$/')]
    public function theCartShouldShowTheTotals(TableNode $table): void
    {
        $this->cartPage->openUnlessShown();

        $expected = $table->getRowsHash();
        $actual = $this->cartPage->getSummaryLines();
        ksort($expected);
        ksort($actual);

        Assert::same($actual, $expected, sprintf('The cart shows the totals %s, expected %s.', json_encode($actual, \JSON_UNESCAPED_UNICODE), json_encode($expected, \JSON_UNESCAPED_UNICODE)));
    }

    /**
     * Some lines of the totals block as `<line> <amount>` separated by `;` (for outlines):
     * `"subtotal €100.00; discount -€10.00; total €100.00"`. The lines listed must show these amounts;
     * `discount`, `shipping`, `payment-fee`, `voucher-payment <code>` and `amount-to-pay` must not be shown unless
     * they are listed.
     */
    #[Then('/^the cart should show the totals ("[^"]+")$/')]
    public function theCartShouldShowTheTotalsInline(string $totals): void
    {
        $this->cartPage->openUnlessShown();

        $expected = [];

        foreach (array_filter(array_map('trim', explode(';', trim($totals, '"')))) as $entry) {
            $position = (int) strrpos($entry, ' ');
            $expected[substr($entry, 0, $position)] = substr($entry, $position + 1);
        }

        $shown = $this->cartPage->getSummaryLines();
        $actual = array_intersect_key($shown, $expected);

        // lines that must not be shown unless listed (a voucher payment is `voucher-payment <code>`)
        foreach ($shown as $line => $amount) {
            $optional = in_array($line, ['discount', 'shipping', 'payment-fee', 'amount-to-pay'], true) || str_starts_with($line, 'voucher-payment ');

            if ($optional && !isset($expected[$line])) {
                $actual[$line] = $amount;
            }
        }

        ksort($expected);
        ksort($actual);

        Assert::same($actual, $expected, sprintf('The cart shows the totals %s, expected %s.', json_encode($shown, \JSON_UNESCAPED_UNICODE), json_encode($expected, \JSON_UNESCAPED_UNICODE)));
    }

    /**
     * Columns (any subset): `rule` (name), `discount` (as shown: incl. tax, net in brackets),
     * `removable` (`yes` for vouchers with a remove button).
     */
    #[Then('/^the cart should show the price rules:$/')]
    public function theCartShouldShowThePriceRules(TableNode $table): void
    {
        $this->cartPage->openUnlessShown();
        $this->assertRecords('price rules of the cart', $this->cartPage->getPriceRules(), $table);
    }

    #[Then('/^the cart price rule ("[^"]+") should (apply|not apply)$/')]
    public function theCartPriceRuleShouldApply(string $rule, string $applies): void
    {
        $this->cartPage->openUnlessShown();

        $names = array_column($this->cartPage->getPriceRules(), 'rule');

        Assert::same(in_array(trim($rule, '"'), $names, true), 'apply' === $applies, sprintf('The cart price rule %s should %s, the cart shows the rules "%s".', $rule, $applies, implode(', ', $names)));
    }

    #[Then('/^the cart should show no price rules$/')]
    public function theCartShouldShowNoPriceRules(): void
    {
        $this->cartPage->openUnlessShown();

        Assert::isEmpty($this->cartPage->getPriceRules(), sprintf('The cart shows the price rules %s.', json_encode($this->cartPage->getPriceRules(), \JSON_UNESCAPED_UNICODE)));
    }

    /**
     * Columns (any subset): `name`, `gift` (`yes`/`no`), `removable` (`yes`/`no`), `quantity` (the
     * value of the quantity field, `read-only` without one), `unitPrice`, `total` (as shown).
     */
    #[Then('/^the cart should show the items:$/')]
    public function theCartShouldShowTheItems(TableNode $table): void
    {
        $this->cartPage->openUnlessShown();
        $this->assertRecords('items of the cart', $this->cartPage->getItems(), $table);
    }

    #[When('/^I remove the voucher ("[^"]+") from the cart$/')]
    public function iRemoveTheVoucherFromTheCart(string $code): void
    {
        $this->cartPage->openUnlessShown();
        $this->cartPage->removeVoucher(trim($code, '"'));
    }

    #[When('/^I apply an empty voucher code$/')]
    public function iApplyAnEmptyVoucherCode(): void
    {
        $this->cartPage->openUnlessShown();
        $this->cartPage->applyVoucherCode('');
    }

    #[When('/^I apply the voucher code ("[^"]+") with the Enter key$/')]
    public function iApplyTheVoucherCodeWithTheEnterKey(string $code): void
    {
        $this->cartPage->openUnlessShown();
        $this->cartPage->applyVoucherCodeWithEnter(trim($code, '"'));
    }

    #[Then('/^the cart should (not )?offer the shipping estimate$/')]
    public function theCartShouldOfferTheShippingEstimate(?string $not = null): void
    {
        $this->cartPage->openUnlessShown();

        Assert::same($this->cartPage->hasShippingCalculator(), '' === (string) $not, sprintf('The cart should %soffer the shipping estimate.', $not));
    }

    #[When('/^I estimate the shipping costs to ("[^"]+") ("[^"]+")$/')]
    public function iEstimateTheShippingCostsTo(string $country, string $postcode): void
    {
        $this->cartPage->openUnlessShown();
        $this->cartPage->estimateShipping(trim($country, '"'), trim($postcode, '"'));
    }

    #[Then('/^the shipping estimate should offer:$/')]
    public function theShippingEstimateShouldOffer(TableNode $table): void
    {
        $expected = [];

        foreach ($table->getColumnsHash() as $row) {
            $expected[$row['carrier']] = $row['price'];
        }

        Assert::same($this->cartPage->getEstimatedCarriers(), $expected, sprintf('The shipping estimate offers %s.', json_encode($this->cartPage->getEstimatedCarriers(), \JSON_UNESCAPED_UNICODE)));
    }

    #[Then('/^the shipping estimate should find no carrier$/')]
    public function theShippingEstimateShouldFindNoCarrier(): void
    {
        Assert::null($this->cartPage->getEstimatedCarriers(), sprintf('The shipping estimate offers %s.', json_encode($this->cartPage->getEstimatedCarriers(), \JSON_UNESCAPED_UNICODE)));
    }

    /**
     * @param list<array<string, string>> $records
     */
    private function assertRecords(string $description, array $records, TableNode $table): void
    {
        $expected = $table->getColumnsHash();
        $columns = array_keys($expected[0] ?? []);
        $actual = array_map(
            static fn (array $record): array => array_combine($columns, array_map(static fn (string $column): string => (string) ($record[$column] ?? ''), $columns)),
            $records,
        );

        Assert::same($actual, $expected, sprintf('The %s are %s, expected %s.', $description, json_encode($actual, \JSON_UNESCAPED_UNICODE), json_encode($expected, \JSON_UNESCAPED_UNICODE)));
    }

    private function findUnitDefinition(ProductInterface $product, ProductUnitInterface $unit)
    {
        $unitDefinition = null;

        Assert::notNull($product->getUnitDefinitions());

        foreach ($product->getUnitDefinitions()->getUnitDefinitions() as $definition) {
            if ($definition->getUnit()->getId() === $unit->getId()) {
                $unitDefinition = $definition;

                break;
            }
        }

        Assert::notNull($unitDefinition);

        return $unitDefinition;
    }
}
