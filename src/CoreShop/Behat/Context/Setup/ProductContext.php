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

namespace CoreShop\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Core\Model\CategoryInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use CoreShop\Component\Core\Model\ProductStoreValuesInterface;
use CoreShop\Component\Core\Model\ProductUnitDefinitionPriceInterface;
use CoreShop\Component\Core\Model\StoreInterface;
use CoreShop\Component\Core\Product\Cloner\ProductQuantityPriceRulesCloner;
use CoreShop\Component\Core\Product\Cloner\ProductUnitDefinitionsCloner;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Currency\Model\Money;
use CoreShop\Component\Product\Model\ManufacturerInterface;
use CoreShop\Component\Product\Model\ProductUnitDefinitionInterface;
use CoreShop\Component\Product\Model\ProductUnitDefinitionsInterface;
use CoreShop\Component\Product\Model\ProductUnitInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use CoreShop\Component\Resource\Model\AbstractObject;
use CoreShop\Component\Taxation\Model\TaxRuleGroupInterface;
use CoreShop\Component\Variant\Model\AttributeGroupInterface;
use CoreShop\Component\Variant\Model\AttributeInterface;
use Pimcore\File;
use Pimcore\Model\DataObject\Concrete;
use Pimcore\Model\DataObject\Folder;
use Pimcore\Model\DataObject\Service;
use Pimcore\Tool;
use Webmozart\Assert\Assert;

final class ProductContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private FactoryInterface $productFactory,
        private FactoryInterface $productUnitDefinitions,
        private FactoryInterface $productUnitDefinition,
        private FactoryInterface $productUnitDefinitionPriceFactory,
        private ProductUnitDefinitionsCloner $unitDefinitionsCloner,
        private ProductQuantityPriceRulesCloner $quantityPriceRulesCloner,
    ) {
    }

    #[Given('/^the site has a product "([^"]+)"$/')]
    #[Given('/^the site has another product "([^"]+)"$/')]
    public function theSiteHasAProduct(string $productName): void
    {
        $product = $this->createSimpleProduct($productName);

        $this->saveProduct($product);
    }

    #[Given('/^the site has a product "([^"]+)" with key "([^"]+)"$/')]
    #[Given('/^the site has another product "([^"]+)" with key "([^"]+)"$/')]
    public function theSiteHasAProductWithKey(string $productName, string $key): void
    {
        $product = $this->createSimpleProduct($productName);

        $product->setKey($key);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has a meta title "([^"]+)"$/')]
    #[Given('/^the (products) meta title is "([^"]+)"$/')]
    public function theProductHasAMetaTitle(ProductInterface $product, $metaTitle): void
    {
        $product->setPimcoreMetaTitle($metaTitle);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has a meta description "([^"]+)"$/')]
    #[Given('/^the (products) meta description is "([^"]+)"$/')]
    public function theProductHasAMetaDescription(ProductInterface $product, $metaDescription): void
    {
        $product->setPimcoreMetaDescription($metaDescription);

        $this->saveProduct($product);
    }

    #[Given('/^the site has a product "([^"]+)" priced at (\d+)$/')]
    #[Given('/^the site has a product "([^"]+)" priced at (\d+) for (store "[^"]+")$/')]
    public function theSiteHasAProductPricedAt(string $productName, int $price = 100, ?StoreInterface $store = null): void
    {
        $product = $this->createProduct($productName, $price, $store);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is (?:also )?priced at (\d+) for (store "[^"]+")$/')]
    #[Given('/^the (product) is priced at (\d+) for (store "[^"]+")$/')]
    public function theProductIsPriced(ProductInterface $product, int $price, StoreInterface $store): void
    {
        $product->setStores(array_merge($product->getStores() ?? [], [$store->getId()]));
        $product->setStoreValuesOfType('price', $price, $store);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has a variant "([^"]+)" priced at ([^"]+)$/')]
    #[Given('/^the (product "[^"]+") has a variant "([^"]+)" priced at ([^"]+) for (store "[^"]+")$/')]
    #[Given('/^the (product) has a variant "([^"]+)" priced at ([^"]+)$/')]
    public function theProductHasAVariantPricedAt(
        ProductInterface $product,
        string $productName,
        int $price = 100,
        ?StoreInterface $store = null,
    ): void {
        $variant = $this->createVariant($product, $productName, $price, $store);

        $this->saveProduct($variant);
    }

    #[Given('/^the (product "[^"]+") has a variant "([^"]+)"$/')]
    #[Given('/^the (product) has a variant "([^"]+)"$/')]
    public function theProductHasAVariant(
        ProductInterface $product,
        string $productName,
    ): void {
        $variant = $this->createSimpleVariant($product, $productName);

        $variant->setKey(File::getValidFilename($productName));

        $this->saveProduct($variant);
    }

    #[Given('/^the (product) has variants for all values of (attribute group "[^"]+") and (attribute group "[^"]+")$/')]
    public function theProductHasVaraintsForAllValuesOfAttributeGroup(
        ProductInterface $product,
        AttributeGroupInterface $group1,
        AttributeGroupInterface $group2,
    ): void {
        $product->setAllowedAttributeGroups([$group1, $group2]);
        $product->save();

        /**
         * @var AttributeInterface $attribute1
         */
        foreach ($group1->getChildren([AbstractObject::OBJECT_TYPE_OBJECT]) as $attribute1) {
            /**
             * @var AttributeInterface $attribute2
             */
            foreach ($group2->getChildren([AbstractObject::OBJECT_TYPE_OBJECT]) as $attribute2) {
                $variant = $this->createSimpleVariant(
                    $product,
                    sprintf(
                        '%s %s %s',
                        $product->getName(),
                        $attribute1->getName(),
                        $attribute2->getName(),
                    ),
                );
                $variant->setKey(File::getValidFilename(sprintf(
                    '%s %s %s',
                    $product->getName(),
                    $attribute1->getName(),
                    $attribute2->getName(),
                )));
                $variant->setAttributes([
                    $attribute1,
                    $attribute2,
                ]);
                $variant->setPublished(true);
                $this->saveProduct($variant);
            }
        }
    }

    #[Given('/^the (product) has variants for all values of (attribute group "[^"]+") and (attribute group "[^"]+") and (attribute group "[^"]+")$/')]
    public function theProductHasVaraintsForAllValuesOf3AttributeGroups(
        ProductInterface $product,
        AttributeGroupInterface $group1,
        AttributeGroupInterface $group2,
        AttributeGroupInterface $group3,
    ): void {
        $product->setAllowedAttributeGroups([$group1, $group2, $group3]);
        $product->save();

        /**
         * @var AttributeInterface $attribute1
         */
        foreach ($group1->getChildren([AbstractObject::OBJECT_TYPE_OBJECT]) as $attribute1) {
            /**
             * @var AttributeInterface $attribute2
             */
            foreach ($group2->getChildren([AbstractObject::OBJECT_TYPE_OBJECT]) as $attribute2) {
                /**
                 * @var AttributeInterface $attribute3
                 */
                foreach ($group3->getChildren([AbstractObject::OBJECT_TYPE_OBJECT]) as $attribute3) {
                    $variant = $this->createSimpleVariant(
                        $product,
                        sprintf(
                            '%s %s %s %s',
                            $product->getName(),
                            $attribute1->getName(),
                            $attribute2->getName(),
                            $attribute3->getName(),
                        ),
                    );
                    $variant->setKey(File::getValidFilename(sprintf(
                        '%s %s %s %s',
                        $product->getName(),
                        $attribute1->getName(),
                        $attribute2->getName(),
                        $attribute3->getName(),
                    )));
                    $variant->setAttributes([
                        $attribute1,
                        $attribute2,
                        $attribute3,
                    ]);
                    $variant->setPublished(true);
                    $this->saveProduct($variant);
                }
            }
        }
    }

    #[Given('/^the (product "[^"]+") is in (category "[^"]+")$/')]
    #[Given('/^([^"]+) is in (category "[^"]+")$/')]
    public function theProductIsInCategory(ProductInterface $product, CategoryInterface $category): void
    {
        $product->setCategories([$category]);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has been deleted$/')]
    public function theProductHasBeenDeleted(ProductInterface $product): void
    {
        Assert::isInstanceOf($product, Concrete::class);

        $product->delete();
    }

    #[Given('/^the (product "[^"]+") is named "([^"]+)" in locale "([^"]+)"$/')]
    public function theProductIsNamedInLocale(ProductInterface $product, string $name, string $locale): void
    {
        $product->setName($name, $locale);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is also in (category "[^"]+")$/')]
    public function theProductIsAlsoInCategory(ProductInterface $product, CategoryInterface $category): void
    {
        $product->setCategories([...($product->getCategories() ?? []), $category]);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has (tax rule group "[^"]+")$/')]
    #[Given('/^the (product) has the (tax rule group "[^"]+")$/')]
    public function theProductHasTaxRuleGroup(ProductInterface $product, TaxRuleGroupInterface $taxRuleGroup): void
    {
        $store = $this->sharedStorage->get('store');

        $product->setStoreValuesOfType('taxRule', $taxRuleGroup, $store);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") short description is "([^"]+)"$/')]
    #[Given('/^the (products) short description is "([^"]+)"$/')]
    public function theProductHasAShortDescription(ProductInterface $product, $description): void
    {
        $product->setShortDescription($description);

        $this->saveProduct($product);
    }

    /**
     * The long description (HTML, shown in the description tab of the product page).
     */
    #[Given('/^the (product "[^"]+") description is "(.+)"$/')]
    #[Given('/^the (products) description is "(.+)"$/')]
    public function theProductHasADescription(ProductInterface $product, string $description): void
    {
        $product->setDescription($description);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") weighs ([^"]+)kg$/')]
    #[Given('/^the (product) weighs ([^"]+)kg$/')]
    public function theProductWeighsKg(ProductInterface $product, float $kg): void
    {
        $product->setWeight($kg);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") measurements are ([^"]+)x([^"]+)x([^"]+)$/')]
    #[Given('/^the (product) measurements are ([^"]+)x([^"]+)x([^"]+)$/')]
    public function theProductsMeasurementsAre(ProductInterface $product, float $width, float $height, float $depth): void
    {
        $product->setWidth($width);
        $product->setHeight($height);
        $product->setDepth($depth);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is active and published and available for (store "[^"]+")$/')]
    #[Given('/^the (product) is active and published and available for (store "[^"]+")$/')]
    #[Given('/^the (product) is active and published and available$/')]
    public function theProductIsActivePublishedAndAvailableForStore(ProductInterface $product, ?StoreInterface $store = null): void
    {
        $product->setActive(true);
        $product->setPublished(true);

        if (null !== $store) {
            $product->setStores([$store->getId()]);
        }

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is also available for (store "[^"]+")$/')]
    public function theProductIsAlsoAvailableForStore(ProductInterface $product, StoreInterface $store): void
    {
        $stores = array_map('intval', $product->getStores() ?? []);
        $stores[] = (int) $store->getId();

        $product->setStores(array_values(array_unique($stores)));

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") ean is "([^"]+)"$/')]
    #[Given('/^the (products) ean is "([^"]+)"$/')]
    public function theProductsEanIs(ProductInterface $product, $ean): void
    {
        $product->setEan($ean);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is active$/')]
    #[Given('/^the (product) is active$/')]
    public function theProductIsActive(ProductInterface $product): void
    {
        $product->setActive(true);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is not active$/')]
    #[Given('/^the (product) is not active$/')]
    public function theProductIsNotActive(ProductInterface $product): void
    {
        $product->setActive(false);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is stock tracked$/')]
    #[Given('/^the (product) is stock tracked$/')]
    public function theProductIsTracked(ProductInterface $product): void
    {
        $product->setIsTracked(true);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is not stock tracked$/')]
    #[Given('/^the (product) is not stock tracked$/')]
    public function theProductIsNotTracked(ProductInterface $product): void
    {
        $product->setIsTracked(false);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has (\d+) on hand$/')]
    #[Given('/^the (product) has (\d+) on hand$/')]
    public function theProductHasOnHand(ProductInterface $product, int $onHand): void
    {
        $product->setOnHand($onHand);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has (\d+) on hold$/')]
    #[Given('/^the (product) has (\d+) on hold$/')]
    public function theProductHasOnHold(ProductInterface $product, int $onHold): void
    {
        $product->setOnHold($onHold);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is published$/')]
    #[Given('/^the (product) is published$/')]
    #[Given('/^the (variant "[^"]+") is published$/')]
    #[Given('/^the (variant) is published$/')]
    public function theProductIsPublished(ProductInterface $product): void
    {
        $product->setPublished(true);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is not published$/')]
    #[Given('/^the (product) is not published$/')]
    #[Given('/^the (variant "[^"]+") is not published$/')]
    #[Given('/^the (variant) is not published$/')]
    public function theProductIsNotPublished(ProductInterface $product): void
    {
        $product->setPublished(false);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") sku is "([^"]+)"$/')]
    #[Given('/^the (products) sku is "([^"]+)"$/')]
    public function theProductsSkuIs(ProductInterface $product, $sku): void
    {
        $product->setSku($sku);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has (manufacturer "[^"]+")$/')]
    #[Given('/^the (products) has (manufacturer "[^"]+")$/')]
    public function theProductHasManufacturer(ProductInterface $product, ManufacturerInterface $manufacturer): void
    {
        $product->setManufacturer($manufacturer);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has a price of ([^"]+) for (store "[^"]+")$/')]
    #[Given('/^the (products) price is ([^"]+) for (store "[^"]+")$/')]
    public function theProductHasAPriceOfForStore(ProductInterface $product, int $price, StoreInterface $store): void
    {
        $product->setStoreValuesOfType('price', $price, $store);

        $this->saveProduct($product);
    }

    #[Given('/^the (variant "[^"]+") has a price of ([^"]+) for (store "[^"]+")$/')]
    #[Given('/^the (variants) price is ([^"]+) for (store "[^"]+")$/')]
    public function theVariantHasAPriceOfForStore(ProductInterface $product, int $price, StoreInterface $store): void
    {
        $product->setStoreValuesOfType('price', $price, $store);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has a minimum order quantity of "([^"]+)"$/')]
    #[Given('/^the (product) has a minimum order quantity of "([^"]+)"$/')]
    public function theProductHasAMinimumOrderQuantity(ProductInterface $product, int $miminumQuantity): void
    {
        $product->setMinimumQuantityToOrder($miminumQuantity);
        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has a maximum order quantity of "([^"]+)"$/')]
    #[Given('/^the (product) has a maximum order quantity of "([^"]+)"$/')]
    public function theProductHasAMaximumOrderQuantity(ProductInterface $product, int $maximumQuantity): void
    {
        $product->setMaximumQuantityToOrder($maximumQuantity);
        $this->saveProduct($product);
    }

    #[Given('/^the (product) has the default (unit "[^"]+")$/')]
    #[Given('/^the (product "[^"]+") has the default (unit "[^"]+")"$/')]
    public function theProductHasTheDefaultUnit(ProductInterface $product, ProductUnitInterface $unit): void
    {
        $definitions = $this->getOrCreateUnitDefinitions($product->getUnitDefinitions());

        /**
         * @var ProductUnitDefinitionInterface $defaultUnitDefinition
         */
        $defaultUnitDefinition = $this->productUnitDefinition->createNew();
        $defaultUnitDefinition->setUnit($unit);

        $definitions->setDefaultUnitDefinition($defaultUnitDefinition);

        $product->setUnitDefinitions($definitions);

        $this->saveProduct($product);
    }

    #[Given('/^the (product) has an additional (unit "[^"]+") with conversion rate ("\d+")$/')]
    #[Given('/^the (product "[^"]+") has an additional (unit "[^"]+") with conversion rate ("\d+")$/')]
    #[Given('/^the (product) has an additional (unit "[^"]+") with conversion rate ("[^"]+") and price (\d+)$/')]
    #[Given('/^the (product) has an additional (unit "[^"]+") with conversion rate ("\d+") and price (\d+) and precision (\d+)$/')]
    #[Given('/^the (product "[^"]+") has an additional (unit "[^"]+") with conversion rate ("\d+") and price (\d+)$/')]
    #[Given('/^the (product "[^"]+") has an additional (unit "[^"]+") with conversion rate ("\d+") and price (\d+) and precision (\d+)$/')]
    public function theProductHasAnAdditionalUnit(
        ProductInterface $product,
        ProductUnitInterface $unit,
        $conversionRate,
        ?int $price = null,
        int $precison = 0,
    ): void {
        $definitions = $this->getOrCreateUnitDefinitions($product->getUnitDefinitions());

        /**
         * @var ProductUnitDefinitionInterface $defaultUnitDefinition
         */
        $defaultUnitDefinition = $this->productUnitDefinition->createNew();
        $defaultUnitDefinition->setUnit($unit);
        $defaultUnitDefinition->setConversionRate((float) $conversionRate);
        $defaultUnitDefinition->setPrecision($precison);

        $definitions->addAdditionalUnitDefinition($defaultUnitDefinition);

        $product->setUnitDefinitions($definitions);

        if (null !== $price) {
            $store = $this->sharedStorage->get('store');

            /**
             * @var ProductUnitDefinitionPriceInterface $productUnitDefinitionPrice
             */
            $productUnitDefinitionPrice = $this->productUnitDefinitionPriceFactory->createNew();
            $productUnitDefinitionPrice->setUnitDefinition($defaultUnitDefinition);
            $productUnitDefinitionPrice->setPrice($price);

            /**
             * @var ProductStoreValuesInterface $storeValues
             */
            $storeValues = $product->getStoreValuesForStore($store);
            $storeValues->addProductUnitDefinitionPrice($productUnitDefinitionPrice);

            $product->setStoreValuesForStore($storeValues, $store);
        }

        $this->saveProduct($product);
    }

    /**
     * Unlike the steps above this one takes the numbers as they are, so the unit really gets the
     * conversion rate: `"12"` with its quotes casts to 0.
     */
    #[Given('/^the (product "[^"]+") has the additional (unit "[^"]+") with a conversion rate of ([0-9.]+) and a precision of (\d+)$/')]
    #[Given('/^the (product "[^"]+") has the additional (unit "[^"]+") with a conversion rate of ([0-9.]+) and a precision of (\d+) priced at (\d+) for (store "[^"]+")$/')]
    public function theProductHasTheAdditionalUnit(
        ProductInterface $product,
        ProductUnitInterface $unit,
        string $conversionRate,
        string $precision,
        ?string $price = null,
        ?StoreInterface $store = null,
    ): void {
        $definitions = $this->getOrCreateUnitDefinitions($product->getUnitDefinitions());

        /** @var ProductUnitDefinitionInterface $unitDefinition */
        $unitDefinition = $this->productUnitDefinition->createNew();
        $unitDefinition->setUnit($unit);
        $unitDefinition->setConversionRate((float) $conversionRate);
        $unitDefinition->setPrecision((int) $precision);

        $definitions->addAdditionalUnitDefinition($unitDefinition);

        $product->setUnitDefinitions($definitions);

        if (null !== $price && null !== $store) {
            /** @var ProductUnitDefinitionPriceInterface $unitPrice */
            $unitPrice = $this->productUnitDefinitionPriceFactory->createNew();
            $unitPrice->setUnitDefinition($unitDefinition);
            $unitPrice->setPrice((int) $price);

            /** @var ProductStoreValuesInterface $storeValues */
            $storeValues = $product->getStoreValuesForStore($store);
            $storeValues->addProductUnitDefinitionPrice($unitPrice);

            $product->setStoreValuesForStore($storeValues, $store);
        }

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has the default (unit "[^"]+") with a precision of (\d+)$/')]
    public function theProductHasTheDefaultUnitWithPrecision(ProductInterface $product, ProductUnitInterface $unit, string $precision): void
    {
        $definitions = $this->getOrCreateUnitDefinitions($product->getUnitDefinitions());

        /** @var ProductUnitDefinitionInterface $unitDefinition */
        $unitDefinition = $this->productUnitDefinition->createNew();
        $unitDefinition->setUnit($unit);
        $unitDefinition->setPrecision((int) $precision);

        $definitions->setDefaultUnitDefinition($unitDefinition);

        $product->setUnitDefinitions($definitions);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has a wholesale price of (\d+)$/')]
    public function theProductHasAWholesalePrice(ProductInterface $product, string $price): void
    {
        // A field of the test class, not of the product interface
        Assert::isInstanceOf($product, Concrete::class);
        $product->setValue('wholesalePrice', (int) $price);

        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") has a wholesale buying price of (\d+) in (currency "[^"]+")$/')]
    public function theProductHasAWholesaleBuyingPrice(ProductInterface $product, string $price, CurrencyInterface $currency): void
    {
        Assert::isInstanceOf($product, Concrete::class);
        $product->setValue('wholesaleBuyingPrice', new Money((int) $price, $currency));

        $this->saveProduct($product);
    }

    /**
     * Assigns the product to a store id that starts with the id of the given store (`12` → `121`):
     * a query matching store ids as substrings (`stores LIKE '%12%'`) wrongly finds it. The store
     * id does not need to exist; the field does not enforce its options.
     */
    #[Given('/^the (product "[^"]+") is only available for a store whose id starts with the id of (store "[^"]+")$/')]
    public function theProductIsOnlyAvailableForAStoreWhoseIdStartsWith(ProductInterface $product, StoreInterface $store): void
    {
        $product->setStores([$store->getId() . '1']);
        $this->saveProduct($product);
    }

    /**
     * Products created in the same second have no order by creation date (latest products).
     */
    #[Given('/^the (product "[^"]+") was created (\d+) days? ago$/')]
    public function theProductWasCreatedDaysAgo(ProductInterface $product, int $days): void
    {
        $product->setCreationDate(time() - $days * 86400);
        $this->saveProduct($product);
    }

    #[Given('/^the (product "[^"]+") is available in (store "[^"]+")$/')]
    public function theProductIsAvailableInStore(ProductInterface $product, StoreInterface $store): void
    {
        $product->setStores(array_values(array_unique([...($product->getStores() ?? []), $store->getId()])));

        $this->saveProduct($product);
    }

    #[Given('/^I copy the (product)$/')]
    public function iCopyTheProduct(ProductInterface $product): void
    {
        $objectService = new Service();
        $newObject = $objectService->copyAsChild($product->getParent(), $product);

        $newObject->setKey($product->getKey() . '-copy');
        $newObject->save();

        $this->sharedStorage->set('copied-object', $newObject);
    }

    #[Given('/^I copy the (products) unit-definitions and quantity-price-rules to all variants$/')]
    public function iCopyTheUnitDefinitionsAndQuantityPriceRulesToAllVariants(ProductInterface $product): void
    {
        /**
         * @var Concrete $product
         */
        Assert::isInstanceOf($product, Concrete::class);

        foreach ($product->getChildren([AbstractObject::OBJECT_TYPE_VARIANT], true) as $variant) {
            if (!$variant instanceof ProductInterface) {
                continue;
            }

            $this->unitDefinitionsCloner->clone($variant, $product, false);
            $this->quantityPriceRulesCloner->clone($variant, $product, false);
            $variant->save();
        }
    }

    private function getOrCreateUnitDefinitions(?ProductUnitDefinitionsInterface $definitions = null)
    {
        if (null === $definitions) {
            $definitions = $this->productUnitDefinitions->createNew();
        }

        return $definitions;
    }

    private function createSimpleProduct(string $productName): ProductInterface
    {
        /** @var ProductInterface $product */
        $product = $this->productFactory->createNew();
        $product->setKey(File::getValidFilename(sprintf('%s - %s', $productName, uniqid('', true))));
        $product->setParent(Folder::getByPath('/'));

        foreach (Tool::getValidLanguages() as $lang) {
            $product->setName($productName, $lang);
        }

        return $product;
    }

    private function createProduct(string $productName, int $price = 100, ?StoreInterface $store = null): ProductInterface
    {
        /** @var ProductInterface $product */
        $product = $this->createSimpleProduct($productName);

        if (null === $store && $this->sharedStorage->has('store')) {
            $store = $this->sharedStorage->get('store');
        }

        if (null !== $store) {
            $product->setStores([$store->getId()]);
            $product->setStoreValuesOfType('price', $price, $store);
        }

        return $product;
    }

    private function createSimpleVariant(
        ProductInterface $product,
        string $productName,
    ): ProductInterface {
        $variant = $this->createSimpleProduct($productName);
        $variant->setParent($product);

        if ($variant instanceof Concrete) {
            $variant->setType(AbstractObject::OBJECT_TYPE_VARIANT);
        }

        return $variant;
    }

    private function createVariant(
        ProductInterface $product,
        string $productName,
        int $price = 100,
        ?StoreInterface $store = null,
    ): ProductInterface {
        $variant = $this->createSimpleVariant($product, $productName);

        if (null === $store && $this->sharedStorage->has('store')) {
            $store = $this->sharedStorage->get('store');
        }

        if (null !== $store) {
            $variant->setStores([$store->getId()]);
            $variant->setStoreValuesOfType('price', $price, $store);
        }

        return $variant;
    }

    private function saveProduct(ProductInterface $product): void
    {
        $product->save();

        if ($product->getType() === 'variant') {
            $this->sharedStorage->set('variant', $product);
        } else {
            $this->sharedStorage->set('product', $product);
        }
    }
}
