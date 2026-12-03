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

namespace CoreShop\Component\Core\Order\Modifier;

use CoreShop\Component\Core\Model\OrderItemInterface;
use CoreShop\Component\Core\Model\ProductInterface;
use CoreShop\Component\Order\CartEvents;
use CoreShop\Component\Product\Model\ProductUnitDefinitionInterface;
use CoreShop\Component\StorageList\Model\StorageListItemInterface;
use CoreShop\Component\StorageList\StorageListItemQuantityModifierInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\EventDispatcher\GenericEvent;
use Webmozart\Assert\Assert;

class CartItemQuantityModifier implements StorageListItemQuantityModifierInterface
{
    public function __construct(
        protected bool $allowZeroQuantity = false,
        protected ?EventDispatcherInterface $eventDispatcher = null,
    ) {
    }

    public function modify(StorageListItemInterface $item, float $targetQuantity): void
    {
        /**
         * @var OrderItemInterface $item
         */
        Assert::isInstanceOf($item, OrderItemInterface::class);

        $currentQuantity = $item->getQuantity();
        if (!$this->allowZeroQuantity && 0 >= $targetQuantity) {
            return;
        }

        if ($currentQuantity === $targetQuantity) {
            // The unit may have changed (the add-to-cart form presets the quantity before the unit is
            // chosen): the quantity in the default unit follows it.
            $this->updateDefaultUnitQuantity($item);

            return;
        }

        $cleanTargetQuantity = $this->roundQuantity($item, $targetQuantity);

        $this->eventDispatcher?->dispatch(
            new GenericEvent($item, ['targetQuantity' => $cleanTargetQuantity]),
            CartEvents::PRE_UPDATE_ITEM,
        );

        $item->setQuantity($cleanTargetQuantity);

        $this->updateDefaultUnitQuantity($item);

        $this->eventDispatcher?->dispatch(
            new GenericEvent($item, ['targetQuantity' => $cleanTargetQuantity]),
            CartEvents::POST_UPDATE_ITEM,
        );
    }

    protected function updateDefaultUnitQuantity(OrderItemInterface $item): void
    {
        if ($item->hasUnitDefinition()) {
            $item->setDefaultUnitQuantity(($item->getUnitDefinition()?->getConversionRate() ?? 1.0) * $item->getQuantity());
        } else {
            $item->setDefaultUnitQuantity($item->getQuantity() ?? 1.0);
        }
    }

    public function roundQuantity(StorageListItemInterface $item, float $targetQuantity): float
    {
        if (!$item instanceof OrderItemInterface) {
            return $targetQuantity;
        }

        if (!$item->hasUnitDefinition()) {
            return $targetQuantity;
        }

        $product = $item->getProduct();
        if (!$product instanceof ProductInterface) {
            return $targetQuantity;
        }

        $scale = $this->getScale($item);
        if ($scale === null) {
            return $targetQuantity;
        }

        $quantity = (float) str_replace(',', '.', (string) $targetQuantity);
        $formattedQuantity = round($quantity, $scale, \PHP_ROUND_HALF_UP);

        if ($quantity !== $formattedQuantity) {
            return $formattedQuantity;
        }

        return $targetQuantity;
    }

    protected function getScale(OrderItemInterface $cartItem): ?int
    {
        $productUnitDefinition = $cartItem->getUnitDefinition();
        if (!$productUnitDefinition instanceof ProductUnitDefinitionInterface) {
            return null;
        }

        $precision = $productUnitDefinition->getPrecision();

        if (is_int($precision)) {
            return $precision;
        }

        return null;
    }
}
