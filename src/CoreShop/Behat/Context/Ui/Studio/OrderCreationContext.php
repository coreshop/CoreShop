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

namespace CoreShop\Behat\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\OrderCreationElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Webmozart\Assert\Assert;

/**
 * Steps for the panel that creates an order or a cart for a customer ("the new sale"). Its
 * fields (store, currency, localeCode, shippingAddress, invoiceAddress, carrier,
 * paymentProvider) are set with the steps of {@see FormContext}.
 */
final class OrderCreationContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    public function __construct(
        private OrderCreationElementInterface $orderCreation,
    ) {
    }

    #[Then('/^the new sale should be for the customer ("[^"]+") with the email ("[^"]+")$/')]
    public function theNewSaleShouldBeForTheCustomer(string $name, string $email): void
    {
        $customer = $this->orderCreation->getCustomer();

        Assert::same($customer['name'], $this->unquote($name));
        Assert::same($customer['email'], $this->unquote($email));
    }

    #[When('/^I add the products ("[^"]+") to the new sale$/')]
    public function iAddTheProducts(string $paths): void
    {
        $this->orderCreation->addProducts(array_map('trim', explode(',', $this->unquote($paths))));
    }

    #[When('/^I change the quantity of ("[^"]+") in the new sale to (\d+)$/')]
    public function iChangeTheQuantity(string $product, string $quantity): void
    {
        $this->orderCreation->setQuantity($this->unquote($product), (int) $quantity);
    }

    /**
     * The price is the decimal amount as typed ("15.50"), the input converts it with the configured
     * decimal factor.
     */
    #[When('/^I change the custom price of ("[^"]+") in the new sale to ("[^"]+")$/')]
    public function iChangeTheCustomPrice(string $product, string $price): void
    {
        $this->orderCreation->setCustomPrice($this->unquote($product), $this->unquote($price));
    }

    #[When('/^I give ("[^"]+") in the new sale a discount of (\d+(?:\.\d+)?)%$/')]
    public function iGiveADiscount(string $product, string $percentage): void
    {
        $this->orderCreation->setCustomDiscount($this->unquote($product), $percentage);
    }

    #[When('/^I remove ("[^"]+") from the new sale$/')]
    public function iRemoveTheProduct(string $product): void
    {
        $this->orderCreation->removeProduct($this->unquote($product));
    }

    #[Then('/^the new sale should list these products:$/')]
    public function theNewSaleShouldListTheseProducts(TableNode $table): void
    {
        $expected = $table->getColumnsHash();
        $items = $this->waitFor(
            fn (): array => $this->orderCreation->getItems(),
            fn (array $items): bool => null === $this->mismatch($items, $expected),
        );

        Assert::null($this->mismatch($items, $expected), (string) $this->mismatch($items, $expected));
    }

    #[Then('/^the new sale should have the summary:$/')]
    public function theNewSaleShouldHaveTheSummary(TableNode $table): void
    {
        $expected = $table->getRowsHash();
        $summary = $this->waitFor(
            fn (): array => $this->orderCreation->getSummary(),
            fn (array $summary): bool => null === $this->mismatch([$summary], [$expected]),
        );

        Assert::null(
            $this->mismatch([$summary], [$expected]),
            sprintf('The summary of the new sale is %s.', json_encode($summary, \JSON_UNESCAPED_UNICODE)),
        );
    }

    #[Then('/^the new sale should show the shipping price ("[^"]+")$/')]
    public function theNewSaleShouldShowTheShippingPrice(string $price): void
    {
        $actual = $this->waitFor(
            fn (): string => $this->orderCreation->getShippingPrice(),
            fn (string $actual): bool => $this->same($this->unquote($price), $actual),
        );

        Assert::true($this->same($this->unquote($price), $actual), sprintf('The new sale shows the shipping price "%s".', $actual));
    }

    #[Then('/^the ("[^"]+") step of the new sale should be disabled$/')]
    public function theStepShouldBeDisabled(string $step): void
    {
        Assert::false($this->orderCreation->isStepEnabled($this->unquote($step)), sprintf('The %s step is enabled.', $step));
    }

    #[Then('/^the ("[^"]+") step of the new sale should be enabled$/')]
    public function theStepShouldBeEnabled(string $step): void
    {
        $enabled = $this->waitFor(fn (): bool => $this->orderCreation->isStepEnabled($this->unquote($step)), static fn (bool $enabled): bool => $enabled);

        Assert::true($enabled, sprintf('The %s step is disabled.', $step));
    }

    #[Then('/^it should be possible to create the new sale$/')]
    public function itShouldBePossibleToCreateTheNewSale(): void
    {
        $possible = $this->waitFor(fn (): bool => $this->orderCreation->canCreate(), static fn (bool $possible): bool => $possible);

        Assert::true($possible, 'The new sale cannot be created.');
    }

    #[Then('/^it should not be possible to create the new sale$/')]
    public function itShouldNotBePossibleToCreateTheNewSale(): void
    {
        Assert::false($this->orderCreation->canCreate(), 'The new sale can be created.');
    }

    #[When('/^I create the new sale as an order$/')]
    public function iCreateTheNewSaleAsAnOrder(): void
    {
        $this->orderCreation->createOrder();
    }

    #[When('/^I create the new sale as a cart named ("[^"]+")$/')]
    public function iCreateTheNewSaleAsACart(string $name): void
    {
        $this->orderCreation->createCart($this->unquote($name));
    }

    #[Then('/^Studio should confirm that an order has been created$/')]
    public function studioShouldConfirmAnOrder(): void
    {
        $this->assertCreated('order');
    }

    #[Then('/^Studio should confirm that a cart has been created$/')]
    public function studioShouldConfirmACart(): void
    {
        $this->assertCreated('cart');
    }

    #[When('/^I open the created sale$/')]
    public function iOpenTheCreatedSale(): void
    {
        $this->orderCreation->openCreatedSale();
    }

    private function assertCreated(string $type): void
    {
        $created = $this->orderCreation->getCreatedSale();

        Assert::same($created['type'], $type, sprintf('A %s has been created, expected a %s.', $created['type'], $type));
        Assert::greaterThan($created['id'], 0, 'The created sale has no id.');
    }

    /**
     * @param list<array<string, string>> $actual
     * @param list<array<string, string>> $expected
     */
    private function mismatch(array $actual, array $expected): ?string
    {
        if (count($actual) !== count($expected)) {
            return sprintf('Expected %d rows, found %d: %s', count($expected), count($actual), json_encode($actual, \JSON_UNESCAPED_UNICODE));
        }

        foreach ($expected as $index => $columns) {
            foreach ($columns as $column => $value) {
                if (!$this->same((string) $value, $actual[$index][$column] ?? '')) {
                    return sprintf('Row %d has "%s" as %s, expected "%s": %s', $index + 1, $actual[$index][$column] ?? '', $column, $value, json_encode($actual, \JSON_UNESCAPED_UNICODE));
                }
            }
        }

        return null;
    }

    private function same(string $expected, string $actual): bool
    {
        $normalize = static fn (string $value): string => trim((string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $value));

        return $normalize($expected) === $normalize($actual);
    }
}
