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

namespace CoreShop\Component\Order\Tests\Modifier;

use CoreShop\Component\Currency\Converter\CurrencyConverterInterface;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Order\Factory\CartPriceRuleVoucherCodeCustomerFactoryInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCode;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Order\Modifier\VoucherModifier;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherCodeCustomerRepositoryInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherRepositoryInterface;
use CoreShop\Component\Resource\Exception\ImplementedByPimcoreException;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\Fieldcollection;

final class VoucherModifierTest extends TestCase
{
    private CartPriceRuleVoucherCode $voucherCode;

    private VoucherModifier $modifier;

    /**
     * Number of conversions the currency converter did. It returns a different rate on every call,
     * like an exchange rate that changes between placing and cancelling an order.
     */
    private int $conversions = 0;

    protected function setUp(): void
    {
        $this->voucherCode = new CartPriceRuleVoucherCode();
        $this->voucherCode->setCode('CREDIT');
        $this->voucherCode->setIsCreditCode(true);
        $this->voucherCode->setCreditAvailable(20000);
        $this->voucherCode->setCreditUsed(12000);
        $this->voucherCode->setUses(1);
        $this->voucherCode->setUsed(true);

        $this->modifier = $this->createModifier($this->createCurrencyConverter());
    }

    public function testIncrementAddsTheDiscountToTheUsedCredit(): void
    {
        $this->modifier->increment($this->createOrder(-8000));

        self::assertSame(20000, $this->voucherCode->getCreditUsed());
        self::assertSame(2, $this->voucherCode->getUses());
        self::assertTrue($this->voucherCode->getUsed());
    }

    public function testDecrementRevertsIncrement(): void
    {
        $order = $this->createOrder(-8000);

        $this->modifier->increment($order);
        $this->modifier->decrement($order);

        self::assertSame(12000, $this->voucherCode->getCreditUsed());
        self::assertSame(1, $this->voucherCode->getUses());
        self::assertTrue($this->voucherCode->getUsed());
    }

    public function testCreditInTheBaseCurrencyBooksTheDiscount(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('EUR'));

        $this->modifier->increment($this->createOrder(-4000, 'EUR', 'USD', -4400));

        self::assertSame(16000, $this->voucherCode->getCreditUsed());
        self::assertSame(0, $this->conversions);
    }

    public function testCreditInTheOrderCurrencyBooksTheConvertedDiscount(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        $this->modifier->increment($this->createOrder(-4000, 'EUR', 'USD', -4400));

        self::assertSame(16400, $this->voucherCode->getCreditUsed());
        self::assertSame(0, $this->conversions);
    }

    public function testDecrementBooksBackTheConvertedDiscount(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        $this->modifier->decrement($this->createOrder(-4000, 'EUR', 'USD', -4400));

        self::assertSame(7600, $this->voucherCode->getCreditUsed());
    }

    public function testCreditInTheOrderCurrencyWithoutStoredConvertedDiscountUsesTheRatioOfTheSubtotal(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        // A credit that covers the whole order makes its total 0, the subtotal keeps the ratio
        $order = $this->createOrder(-4000, 'EUR', 'USD', 0, [20000, 22000], [0, 0]);

        $this->modifier->increment($order);

        self::assertSame(16400, $this->voucherCode->getCreditUsed());
        self::assertSame(0, $this->conversions);
    }

    public function testRatioFallsBackToTheTotalWithoutSubtotal(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        $this->modifier->increment($this->createOrder(-4000, 'EUR', 'USD', 0, [0, 0], [10000, 11000]));

        self::assertSame(16400, $this->voucherCode->getCreditUsed());
    }

    public function testRatioRoundsHalfUp(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        // 5 * 1.1 = 5.5
        $this->modifier->increment($this->createOrder(-5, 'EUR', 'USD', 0, [20000, 22000]));

        self::assertSame(12006, $this->voucherCode->getCreditUsed());
    }

    public function testFieldcollectionWithoutConvertedDiscountUsesTheRatio(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        $this->modifier->increment($this->createOrder(-4000, 'EUR', 'USD', null, [20000, 22000]));

        self::assertSame(16400, $this->voucherCode->getCreditUsed());
    }

    public function testCreditInAThirdCurrencyIsConvertedFromTheBaseCurrency(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('CHF'));

        $this->modifier->increment($this->createOrder(-4000, 'EUR', 'USD', -4400));

        // first conversion: 1 EUR = 2 CHF
        self::assertSame(20000, $this->voucherCode->getCreditUsed());
        self::assertSame(1, $this->conversions);
    }

    public function testCreditInAThirdCurrencyWithoutConverterIsBookedUnconverted(): void
    {
        $modifier = $this->createModifier(null);
        $this->voucherCode->setCreditCurrency($this->createCurrency('CHF'));

        $modifier->increment($this->createOrder(-4000, 'EUR', 'USD', -4400));

        self::assertSame(16000, $this->voucherCode->getCreditUsed());
    }

    /**
     * @dataProvider provideCurrenciesBookedFromTheOrder
     */
    public function testDecrementBooksBackExactlyWhatIncrementBooked(string $creditCurrency, ?int $convertedDiscount): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency($creditCurrency));
        $order = $this->createOrder(-4000, 'EUR', 'USD', $convertedDiscount, [20000, 22000], [0, 0]);

        $this->modifier->increment($order);
        $this->modifier->decrement($order);

        self::assertSame(12000, $this->voucherCode->getCreditUsed());
    }

    public static function provideCurrenciesBookedFromTheOrder(): iterable
    {
        yield 'base currency' => ['EUR', -4400];
        yield 'order currency, stored converted discount' => ['USD', -4400];
        yield 'order currency, ratio of the order' => ['USD', 0];
    }

    private function createModifier(?CurrencyConverterInterface $currencyConverter): VoucherModifier
    {
        $voucherCodeRepository = $this->createMock(CartPriceRuleVoucherRepositoryInterface::class);
        $voucherCodeRepository
            ->method('findByCode')
            ->with('CREDIT')
            ->willReturn($this->voucherCode)
        ;

        return new VoucherModifier(
            $this->createMock(EntityManagerInterface::class),
            $voucherCodeRepository,
            $this->createMock(CartPriceRuleVoucherCodeCustomerRepositoryInterface::class),
            $this->createMock(CartPriceRuleVoucherCodeCustomerFactoryInterface::class),
            $currencyConverter,
        );
    }

    private function createCurrencyConverter(): CurrencyConverterInterface
    {
        $converter = $this->createMock(CurrencyConverterInterface::class);
        $converter
            ->method('convert')
            ->willReturnCallback(function (int $value, string $from, string $to): int {
                if ($from === $to) {
                    return $value;
                }

                // 1 EUR = 2, then 3, then 4 ... of the other currency
                return $value * (2 + $this->conversions++);
            })
        ;

        return $converter;
    }

    private function createCurrency(string $isoCode): CurrencyInterface
    {
        $currency = $this->createMock(CurrencyInterface::class);
        $currency->method('getIsoCode')->willReturn($isoCode);

        return $currency;
    }

    /**
     * @param int|null   $convertedDiscount null: the fieldcollection has no converted discount
     * @param array{int, int} $subtotal  subtotal and converted subtotal
     * @param array{int, int} $total     total and converted total
     */
    private function createOrder(
        int $discount,
        ?string $baseCurrency = null,
        ?string $currency = null,
        ?int $convertedDiscount = 0,
        array $subtotal = [0, 0],
        array $total = [0, 0],
    ): OrderInterface {
        $item = $this->createMock(PriceRuleItemInterface::class);
        $item->method('getVoucherCode')->willReturn('CREDIT');
        $item->method('getDiscount')->with(true)->willReturn($discount);
        $item->method('getCartPriceRule')->willReturn(null);

        if (null === $convertedDiscount) {
            $item->method('getConvertedDiscount')->willThrowException(new ImplementedByPimcoreException('Item', 'getConvertedDiscountGross'));
        } else {
            $item->method('getConvertedDiscount')->with(true)->willReturn($convertedDiscount);
        }

        $priceRuleItems = $this->createMock(Fieldcollection::class);
        $priceRuleItems->method('getItems')->willReturn([$item]);

        $order = $this->createMock(OrderInterface::class);
        $order->method('getPriceRuleItems')->willReturn($priceRuleItems);
        $order->method('getCustomer')->willReturn(null);
        $order->method('getBaseCurrency')->willReturn(null === $baseCurrency ? null : $this->createCurrency($baseCurrency));
        $order->method('getCurrency')->willReturn(null === $currency ? null : $this->createCurrency($currency));
        $order->method('getSubtotal')->with(true)->willReturn($subtotal[0]);
        $order->method('getConvertedSubtotal')->with(true)->willReturn($subtotal[1]);
        $order->method('getTotal')->with(true)->willReturn($total[0]);
        $order->method('getConvertedTotal')->with(true)->willReturn($total[1]);

        return $order;
    }
}
