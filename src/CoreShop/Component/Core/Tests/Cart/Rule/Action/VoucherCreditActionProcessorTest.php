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

namespace CoreShop\Component\Core\Tests\Cart\Rule\Action;

use CoreShop\Component\Core\Cart\Rule\Action\VoucherCreditActionProcessor;
use CoreShop\Component\Core\Cart\Rule\Applier\CartRuleApplierInterface;
use CoreShop\Component\Currency\Converter\CurrencyConverterInterface;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCode;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherRepositoryInterface;
use CoreShop\Component\Store\Model\StoreInterface;
use PHPUnit\Framework\TestCase;

final class VoucherCreditActionProcessorTest extends TestCase
{
    private CartPriceRuleVoucherCode $voucherCode;

    private ?int $appliedDiscount = null;

    private VoucherCreditActionProcessor $processor;

    protected function setUp(): void
    {
        $this->voucherCode = new CartPriceRuleVoucherCode();
        $this->voucherCode->setCode('CREDIT');
        $this->voucherCode->setIsCreditCode(true);
        $this->voucherCode->setCreditAvailable(10000);
        $this->voucherCode->setCreditUsed(0);

        $voucherCodeRepository = $this->createMock(CartPriceRuleVoucherRepositoryInterface::class);
        $voucherCodeRepository->method('findByCode')->with('CREDIT')->willReturn($this->voucherCode);

        $cartRuleApplier = $this->createMock(CartRuleApplierInterface::class);
        $cartRuleApplier
            ->method('applyDiscount')
            ->willReturnCallback(function (OrderInterface $cart, PriceRuleItemInterface $item, int $discount): void {
                $this->appliedDiscount = $discount;
            })
        ;

        // 1 EUR = 2 USD
        $converter = $this->createMock(CurrencyConverterInterface::class);
        $converter
            ->method('convert')
            ->willReturnCallback(static function (int $value, string $from, string $to): int {
                return match ([$from, $to]) {
                    ['EUR', 'USD'] => $value * 2,
                    ['USD', 'EUR'] => intdiv($value, 2),
                    default => $value,
                };
            })
        ;

        $this->processor = new VoucherCreditActionProcessor($converter, $cartRuleApplier, $voucherCodeRepository);
    }

    public function testCreditInTheBaseCurrencyIsNotConvertedIntoTheOrderCurrency(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('EUR'));

        $this->applyRule($this->createCart(20000, 'EUR', 'USD'));

        self::assertSame(10000, $this->appliedDiscount);
    }

    public function testCreditInAnotherCurrencyIsConvertedIntoTheBaseCurrency(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        $this->applyRule($this->createCart(20000, 'EUR', 'USD'));

        self::assertSame(5000, $this->appliedDiscount);
    }

    public function testDiscountIsLimitedToTheCartTotalInTheBaseCurrency(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        $this->applyRule($this->createCart(3000, 'EUR', 'EUR'));

        self::assertSame(3000, $this->appliedDiscount);
    }

    public function testRemainingCreditIsConvertedIntoTheBaseCurrency(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));
        $this->voucherCode->setCreditUsed(6000);

        $this->applyRule($this->createCart(20000, 'EUR', 'EUR'));

        self::assertSame(2000, $this->appliedDiscount);
    }

    public function testStoreCurrencyIsTheBaseCurrencyOfACartWithoutOne(): void
    {
        $this->voucherCode->setCreditCurrency($this->createCurrency('USD'));

        $this->applyRule($this->createCart(20000, null, 'USD', 'EUR'));

        self::assertSame(5000, $this->appliedDiscount);
    }

    private function applyRule(OrderInterface $cart): void
    {
        $item = $this->createMock(PriceRuleItemInterface::class);
        $item->method('getVoucherCode')->willReturn('CREDIT');

        self::assertTrue($this->processor->applyRule($cart, [], $item));
    }

    private function createCart(int $total, ?string $baseCurrency, string $currency, ?string $storeCurrency = null): OrderInterface
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getCurrency')->willReturn(null === $storeCurrency ? null : $this->createCurrency($storeCurrency));

        $cart = $this->createMock(OrderInterface::class);
        $cart->method('getTotal')->willReturn($total);
        $cart->method('getBaseCurrency')->willReturn(null === $baseCurrency ? null : $this->createCurrency($baseCurrency));
        $cart->method('getCurrency')->willReturn($this->createCurrency($currency));
        $cart->method('getStore')->willReturn($store);

        return $cart;
    }

    private function createCurrency(string $isoCode): CurrencyInterface
    {
        $currency = $this->createMock(CurrencyInterface::class);
        $currency->method('getIsoCode')->willReturn($isoCode);

        return $currency;
    }
}
