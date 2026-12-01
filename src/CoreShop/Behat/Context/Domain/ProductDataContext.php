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

namespace CoreShop\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use CoreShop\Component\Core\Model\ProductInterface;
use CoreShop\Component\Product\Model\ProductUnitDefinitionInterface;
use CoreShop\Component\Store\Model\StoreInterface;
use Doctrine\Persistence\ObjectRepository;
use Pimcore\Model\DataObject\AbstractObject;
use Pimcore\Model\DataObject\Concrete;
use Webmozart\Assert\Assert;

/**
 * What the database holds for the CoreShop fields of a product that have no plain property to
 * compare: the values per store, the unit definitions and the price rules of the product. The
 * plain properties are covered by {@see ResourceDataContext}.
 *
 * Products, stores and units are addressed by their name, captured with the quotes (see
 * {@see ResourceDataContext} for the reason). Prices are compared the way they are stored, as
 * integers: 383.12 is 38312.
 */
final class ProductDataContext implements Context
{
    /**
     * @param ObjectRepository<ProductInterface> $productRepository
     * @param ObjectRepository<StoreInterface>   $storeRepository
     */
    public function __construct(
        private ObjectRepository $productRepository,
        private ObjectRepository $storeRepository,
    ) {
    }

    #[Then('/^the stored product ("[^"]+") should have the price (\d+) in the store ("[^"]+")$/')]
    public function theStoredProductShouldHaveThePriceInTheStore(string $product, string $price, string $store): void
    {
        $actual = $this->getProduct($product)->getStoreValuesOfType('price', $this->getStore($store));

        Assert::same((int) $actual, (int) $price, sprintf('The product %s should have the price %d in the store %s, it has %s.', $product, (int) $price, $store, var_export($actual, true)));
    }

    #[Then('/^the stored product ("[^"]+") should have the price (\d+) for the unit ("[^"]+") in the store ("[^"]+")$/')]
    public function theStoredProductShouldHaveThePriceForTheUnit(string $product, string $price, string $unit, string $store): void
    {
        $prices = $this->getUnitPrices($product, $store);
        $unit = trim($unit, '"');

        Assert::keyExists($prices, $unit, sprintf('The product %s has no price for the unit "%s" in the store %s, it has prices for: "%s".', $product, $unit, $store, implode('", "', array_keys($prices))));
        Assert::same($prices[$unit], (int) $price, sprintf('The product %s should have the price %d for the unit "%s" in the store %s, it has %d.', $product, (int) $price, $unit, $store, $prices[$unit]));
    }

    #[Then('/^the stored product ("[^"]+") should have no price for the unit ("[^"]+") in the store ("[^"]+")$/')]
    public function theStoredProductShouldHaveNoPriceForTheUnit(string $product, string $unit, string $store): void
    {
        $prices = $this->getUnitPrices($product, $store);
        $unit = trim($unit, '"');

        Assert::keyNotExists($prices, $unit, sprintf('The product %s has the price %d for the unit "%s" in the store %s.', $product, $prices[$unit] ?? 0, $unit, $store));
    }

    #[Then('/^the stored product ("[^"]+") should have the default unit ("[^"]+") with a precision of (\d+)$/')]
    public function theStoredProductShouldHaveTheDefaultUnit(string $product, string $unit, string $precision): void
    {
        $definition = $this->getProduct($product)->getUnitDefinitions()?->getDefaultUnitDefinition();

        Assert::notNull($definition, sprintf('The product %s has no default unit.', $product));
        Assert::same($definition->getUnit()?->getName(), trim($unit, '"'), sprintf('The default unit of the product %s should be %s, it is "%%s".', $product, $unit));
        Assert::same((int) $definition->getPrecision(), (int) $precision, sprintf('The default unit of the product %s should have a precision of %d, it has %%s.', $product, (int) $precision));
    }

    #[Then('/^the stored product ("[^"]+") should have no unit definitions$/')]
    public function theStoredProductShouldHaveNoUnitDefinitions(string $product): void
    {
        Assert::null(
            $this->getProduct($product)->getUnitDefinitions()?->getDefaultUnitDefinition(),
            sprintf('The product %s has a default unit.', $product),
        );
    }

    #[Then('/^the stored product ("[^"]+") should have the additional unit ("[^"]+") with a conversion rate of ("[^"]+") and a precision of (\d+)$/')]
    public function theStoredProductShouldHaveTheAdditionalUnit(string $product, string $unit, string $rate, string $precision): void
    {
        $unit = trim($unit, '"');
        $definitions = $this->getAdditionalUnits($product);

        Assert::keyExists($definitions, $unit, sprintf('The product %s has no additional unit "%s", it has: "%s".', $product, $unit, implode('", "', array_keys($definitions))));
        Assert::same((float) $definitions[$unit]->getConversionRate(), (float) trim($rate, '"'), sprintf('The additional unit "%s" of the product %s should have a conversion rate of %s, it has %%s.', $unit, $product, $rate));
        Assert::same((int) $definitions[$unit]->getPrecision(), (int) $precision, sprintf('The additional unit "%s" of the product %s should have a precision of %d, it has %%s.', $unit, $product, (int) $precision));
    }

    #[Then('/^the stored product ("[^"]+") should have the additional units ("[^"]+")$/')]
    public function theStoredProductShouldHaveTheAdditionalUnits(string $product, string $units): void
    {
        $expected = array_map('trim', explode(',', trim($units, '"')));
        $actual = array_keys($this->getAdditionalUnits($product));

        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, sprintf('The product %s should have the additional units "%s", it has "%s".', $product, implode(', ', $expected), implode(', ', $actual)));
    }

    #[Then('/^the stored product ("[^"]+") should have no additional units$/')]
    public function theStoredProductShouldHaveNoAdditionalUnits(string $product): void
    {
        $actual = array_keys($this->getAdditionalUnits($product));

        Assert::isEmpty($actual, sprintf('The product %s should have no additional units, it has "%s".', $product, implode(', ', $actual)));
    }

    #[Then('/^the stored product ("[^"]+") should have the (specific|quantity) price rules ("[^"]+")$/')]
    public function theStoredProductShouldHaveThePriceRules(string $product, string $kind, string $names): void
    {
        $this->assertPriceRules($product, $kind, array_map('trim', explode(',', trim($names, '"'))));
    }

    #[Then('/^the stored product ("[^"]+") should have no (specific|quantity) price rules$/')]
    public function theStoredProductShouldHaveNoPriceRules(string $product, string $kind): void
    {
        $this->assertPriceRules($product, $kind, []);
    }

    /**
     * Every row lists the attributes of one variant, separated by ", ":
     *
     *   | Red, S |
     *   | Red, M |
     */
    #[Then('/^the stored product ("[^"]+") should have variants for the attributes:$/')]
    public function theStoredProductShouldHaveVariantsForTheAttributes(string $product, TableNode $table): void
    {
        $normalize = static function (array $names): string {
            $names = array_map('trim', $names);
            sort($names);

            return implode(', ', $names);
        };

        $expected = array_map(static fn (array $row): string => $normalize(explode(',', $row[0])), $table->getRows());
        $actual = [];

        $object = $this->getProduct($product);

        Assert::isInstanceOf($object, Concrete::class);

        foreach ($object->getChildren([AbstractObject::OBJECT_TYPE_VARIANT], true) as $variant) {
            $names = [];

            foreach ($variant instanceof ProductInterface ? ($variant->getAttributes() ?? []) : [] as $attribute) {
                $names[] = (string) $attribute->getName();
            }

            $actual[] = $normalize($names);
        }

        sort($expected);
        sort($actual);

        Assert::same($actual, $expected, sprintf('The product %s should have variants for "%s", it has variants for "%s".', $product, implode('" / "', $expected), implode('" / "', $actual)));
    }

    /**
     * @param list<string> $expected
     */
    private function assertPriceRules(string $product, string $kind, array $expected): void
    {
        $object = $this->getProduct($product);
        $actual = [];

        foreach (('specific' === $kind ? $object->getSpecificPriceRules() : $object->getQuantityPriceRules()) ?? [] as $rule) {
            $actual[] = (string) $rule->getName();
        }

        Assert::same($actual, $expected, sprintf('The product %s should have the %s price rules "%s", it has "%s".', $product, $kind, implode(', ', $expected), implode(', ', $actual)));
    }

    /**
     * @return array<string, int> name of the unit => price
     */
    private function getUnitPrices(string $product, string $store): array
    {
        $prices = [];

        foreach ($this->getProduct($product)->getStoreValuesForStore($this->getStore($store))?->getProductUnitDefinitionPrices() ?? [] as $price) {
            $prices[(string) $price->getUnitDefinition()?->getUnit()?->getName()] = (int) $price->getPrice();
        }

        return $prices;
    }

    /**
     * @return array<string, ProductUnitDefinitionInterface> name of the unit => definition
     */
    private function getAdditionalUnits(string $product): array
    {
        $definitions = [];

        foreach ($this->getProduct($product)->getUnitDefinitions()?->getAdditionalUnitDefinitions() ?? [] as $definition) {
            $definitions[(string) $definition->getUnit()?->getName()] = $definition;
        }

        return $definitions;
    }

    private function getProduct(string $name): ProductInterface
    {
        $name = trim($name, '"');
        $products = array_values(array_filter(
            $this->productRepository->findAll(),
            static fn (ProductInterface $product): bool => $name === $product->getName(),
        ));

        Assert::count($products, 1, sprintf('%d products are called "%s", expected one.', count($products), $name));

        return $products[0];
    }

    private function getStore(string $name): StoreInterface
    {
        $store = $this->storeRepository->findOneBy(['name' => trim($name, '"')]);

        Assert::isInstanceOf($store, StoreInterface::class, sprintf('There is no store %s.', $name));

        return $store;
    }
}
