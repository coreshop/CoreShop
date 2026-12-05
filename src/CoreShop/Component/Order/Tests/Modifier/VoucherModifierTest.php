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

use CoreShop\Component\Order\Factory\CartPriceRuleVoucherCodeCustomerFactoryInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCode;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Order\Modifier\VoucherModifier;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherCodeCustomerRepositoryInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Pimcore\Model\DataObject\Fieldcollection;

final class VoucherModifierTest extends TestCase
{
    private CartPriceRuleVoucherCode $voucherCode;

    private VoucherModifier $modifier;

    protected function setUp(): void
    {
        $this->voucherCode = new CartPriceRuleVoucherCode();
        $this->voucherCode->setCode('CREDIT');
        $this->voucherCode->setIsCreditCode(true);
        $this->voucherCode->setCreditAvailable(20000);
        $this->voucherCode->setCreditUsed(12000);
        $this->voucherCode->setUses(1);
        $this->voucherCode->setUsed(true);

        $voucherCodeRepository = $this->createMock(CartPriceRuleVoucherRepositoryInterface::class);
        $voucherCodeRepository
            ->method('findByCode')
            ->with('CREDIT')
            ->willReturn($this->voucherCode)
        ;

        $this->modifier = new VoucherModifier(
            $this->createMock(EntityManagerInterface::class),
            $voucherCodeRepository,
            $this->createMock(CartPriceRuleVoucherCodeCustomerRepositoryInterface::class),
            $this->createMock(CartPriceRuleVoucherCodeCustomerFactoryInterface::class),
        );
    }

    public function testIncrementAddsTheDiscountToTheUsedCredit(): void
    {
        $this->modifier->increment($this->createOrderWithCreditDiscount(-8000));

        self::assertSame(20000, $this->voucherCode->getCreditUsed());
        self::assertSame(2, $this->voucherCode->getUses());
        self::assertTrue($this->voucherCode->getUsed());
    }

    public function testDecrementRevertsIncrement(): void
    {
        $order = $this->createOrderWithCreditDiscount(-8000);

        $this->modifier->increment($order);
        $this->modifier->decrement($order);

        self::assertSame(12000, $this->voucherCode->getCreditUsed());
        self::assertSame(1, $this->voucherCode->getUses());
        self::assertTrue($this->voucherCode->getUsed());
    }

    private function createOrderWithCreditDiscount(int $discount): OrderInterface
    {
        $item = $this->createMock(PriceRuleItemInterface::class);
        $item->method('getVoucherCode')->willReturn('CREDIT');
        $item->method('getDiscount')->with(true)->willReturn($discount);
        $item->method('getCartPriceRule')->willReturn(null);

        $priceRuleItems = $this->createMock(Fieldcollection::class);
        $priceRuleItems->method('getItems')->willReturn([$item]);

        $order = $this->createMock(OrderInterface::class);
        $order->method('getPriceRuleItems')->willReturn($priceRuleItems);
        $order->method('getCustomer')->willReturn(null);

        return $order;
    }
}
