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

namespace CoreShop\Component\Core\Tests\Order\Processor;

use CoreShop\Component\Core\Order\Processor\CartCurrencyConversionProcessor;
use CoreShop\Component\Currency\Converter\CurrencyConverterInterface;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\OrderItemInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Store\Model\StoreInterface;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\Fieldcollection;

final class CartCurrencyConversionProcessorTest extends TestCase
{
    public function testConvertsTheDiscountOfThePriceRuleItemsOfTheCartAndItsItems(): void
    {
        $eur = $this->createCurrency('EUR');
        $usd = $this->createCurrency('USD');

        $converter = $this->createMock(CurrencyConverterInterface::class);
        $converter
            ->method('convert')
            ->willReturnCallback(static function (int $value, string $from, string $to): int {
                return 'EUR' === $from && 'USD' === $to ? (int) round($value * 1.1) : $value;
            })
        ;

        $store = $this->createMock(StoreInterface::class);
        $store->method('getCurrency')->willReturn($eur);

        $converted = [];
        $cartPriceRuleItem = $this->createPriceRuleItem(-4000, -3333, 'cart', $converted);
        $itemPriceRuleItem = $this->createPriceRuleItem(-1000, -833, 'item', $converted);

        $item = $this->createMock(OrderItemInterface::class);
        $item->method('getAdjustments')->willReturn([]);
        $item->method('getPriceRuleItems')->willReturn($this->createFieldcollection([$itemPriceRuleItem]));

        $baseCurrency = null;
        $cart = $this->createMock(OrderInterface::class);
        $cart->method('getStore')->willReturn($store);
        $cart->method('setBaseCurrency')->willReturnCallback(static function (?CurrencyInterface $currency) use (&$baseCurrency): void {
            $baseCurrency = $currency;
        });
        $cart->method('getBaseCurrency')->willReturnCallback(static function () use (&$baseCurrency): ?CurrencyInterface {
            return $baseCurrency;
        });
        $cart->method('getCurrency')->willReturn($usd);
        $cart->method('getItems')->willReturn([$item]);
        $cart->method('getAdjustments')->willReturn([]);
        $cart->method('getPriceRuleItems')->willReturn($this->createFieldcollection([$cartPriceRuleItem]));

        (new CartCurrencyConversionProcessor($converter))->process($cart);

        self::assertSame(
            [
                'item' => ['gross' => -1100, 'net' => -916],
                'cart' => ['gross' => -4400, 'net' => -3666],
            ],
            $converted,
        );
    }

    private function createPriceRuleItem(int $discountGross, int $discountNet, string $name, array &$converted): PriceRuleItemInterface
    {
        $priceRuleItem = $this->createMock(PriceRuleItemInterface::class);
        $priceRuleItem
            ->method('getDiscount')
            ->willReturnCallback(static fn (bool $withTax = true): int => $withTax ? $discountGross : $discountNet)
        ;
        $priceRuleItem
            ->method('setConvertedDiscount')
            ->willReturnCallback(static function (int $convertedDiscount, bool $withTax = true) use ($name, &$converted): void {
                $converted[$name][$withTax ? 'gross' : 'net'] = $convertedDiscount;
            })
        ;

        return $priceRuleItem;
    }

    private function createFieldcollection(array $items): Fieldcollection
    {
        $fieldcollection = $this->createMock(Fieldcollection::class);
        $fieldcollection->method('getItems')->willReturn($items);

        return $fieldcollection;
    }

    private function createCurrency(string $isoCode): CurrencyInterface
    {
        $currency = $this->createMock(CurrencyInterface::class);
        $currency->method('getIsoCode')->willReturn($isoCode);

        return $currency;
    }
}
