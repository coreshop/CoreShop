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

namespace CoreShop\Component\Order\Modifier;

use CoreShop\Component\Currency\Converter\CurrencyConverterInterface;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Order\Factory\CartPriceRuleVoucherCodeCustomerFactoryInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCodeCustomerInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCodeInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherCodeCustomerRepositoryInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherRepositoryInterface;
use CoreShop\Component\Resource\Exception\ImplementedByPimcoreException;
use Doctrine\ORM\EntityManagerInterface;
use Pimcore\Model\DataObject\Fieldcollection;

class VoucherModifier implements VoucherModifierInterface
{
    public function __construct(
        protected EntityManagerInterface $entityManager,
        protected CartPriceRuleVoucherRepositoryInterface $voucherCodeRepository,
        protected CartPriceRuleVoucherCodeCustomerRepositoryInterface $codePerUserRepository,
        protected CartPriceRuleVoucherCodeCustomerFactoryInterface $voucherCodeCustomerFactory,
        protected ?CurrencyConverterInterface $currencyConverter = null,
    ) {
        if (null === $currencyConverter) {
            trigger_deprecation(
                'coreshop/order',
                '2026.3.2',
                'Not passing a "%s" to "%s" is deprecated and will be required in 2027.1. Without it, the discount of an order is booked unconverted on a voucher code whose credit currency is neither the base currency nor the currency of the order.',
                CurrencyConverterInterface::class,
                self::class,
            );
        }
    }

    public function increment(OrderInterface $order): void
    {
        $priceRuleItems = $order->getPriceRuleItems();
        if (!$priceRuleItems instanceof Fieldcollection) {
            return;
        }

        foreach ($priceRuleItems->getItems() as $item) {
            if (!$item instanceof PriceRuleItemInterface) {
                continue;
            }

            if (!$item->getVoucherCode()) {
                continue;
            }

            $voucherCode = $this->voucherCodeRepository->findByCode($item->getVoucherCode());
            if ($voucherCode instanceof CartPriceRuleVoucherCodeInterface) {
                $voucherCode->setUsed(true);
                $voucherCode->setUses($voucherCode->getUses() + 1);

                if ($voucherCode->isCreditCode()) {
                    // A credit code can pay several orders until its credit is spent. Since 2027.1 the credit of the
                    // core action voucherCredit is a payment (VoucherCreditPaymentManager books it) and its item has
                    // no discount: only an action that still discounts a credit code (custom) takes its credit here.
                    $voucherCode->setCreditUsed($voucherCode->getCreditUsed() + $this->getCreditDiscount($order, $item, $voucherCode));
                }

                $this->entityManager->persist($voucherCode);
            }

            $customer = $order->getCustomer();

            if (!$customer) {
                continue;
            }

            foreach ($item->getCartPriceRule()?->getConditions() ?: [] as $conditions) {
                if ($conditions->getType() === 'voucher') {
                    $maxUsagePerCustomer = $conditions->getConfiguration()['maxUsagePerUser'] ?? null;

                    if ($maxUsagePerCustomer !== null) {
                        $perCustomerEntry = $this->codePerUserRepository->findUsesByCustomer($customer, $voucherCode);

                        if ($perCustomerEntry instanceof CartPriceRuleVoucherCodeCustomerInterface) {
                            $perCustomerEntry->incrementUses();

                            $this->entityManager->persist($perCustomerEntry);
                        }

                        if (null === $perCustomerEntry) {
                            $perCustomerEntry = $this->voucherCodeCustomerFactory->createWithInitialData($customer, $voucherCode);

                            $this->entityManager->persist($perCustomerEntry);
                        }
                    }
                }
            }
        }

        $this->entityManager->flush();
    }

    public function decrement(OrderInterface $order): void
    {
        $priceRuleItems = $order->getPriceRuleItems();
        if (!$priceRuleItems instanceof Fieldcollection) {
            return;
        }

        foreach ($priceRuleItems->getItems() as $item) {
            if (!$item instanceof PriceRuleItemInterface) {
                continue;
            }

            if (!$item->getVoucherCode()) {
                continue;
            }

            $voucherCode = $this->voucherCodeRepository->findByCode($item->getVoucherCode());
            if ($voucherCode instanceof CartPriceRuleVoucherCodeInterface) {
                if ($voucherCode->getUses() !== 0) {
                    $voucherCode->setUses($voucherCode->getUses() - 1);
                    $voucherCode->setUsed($voucherCode->getUses() !== 0);

                    if ($voucherCode->isCreditCode()) {
                        // orders whose credit was booked as a discount (before 2027.1, custom actions); the credit of
                        // a voucher payment comes back with the refund of the payment
                        $voucherCode->setCreditUsed(max(0, $voucherCode->getCreditUsed() - $this->getCreditDiscount($order, $item, $voucherCode)));
                    }

                    $this->entityManager->persist($voucherCode);
                }
            }

            $customer = $order->getCustomer();

            if (!$customer) {
                continue;
            }

            foreach ($item->getCartPriceRule()?->getConditions() ?: [] as $conditions) {
                if ($conditions->getType() === 'voucher') {
                    $maxUsagePerCustomer = $conditions->getConfiguration()['maxUsagePerUser'] ?? null;

                    if ($maxUsagePerCustomer !== null) {
                        $perCustomerEntry = $this->codePerUserRepository->findUsesByCustomer($customer, $voucherCode);

                        if ($perCustomerEntry instanceof CartPriceRuleVoucherCodeCustomerInterface) {
                            $perCustomerEntry->decrementUses();

                            if ($perCustomerEntry->getUses() === 0) {
                                $this->entityManager->remove($perCustomerEntry);
                            } else {
                                $this->entityManager->persist($perCustomerEntry);
                            }
                        }
                    }
                }
            }
        }

        $this->entityManager->flush();
    }

    /**
     * Returns the discount of the item as a positive amount in the credit currency of the voucher code,
     * calculated from the amounts stored with the order, so that decrement() books back exactly what
     * increment() booked:
     *
     * - credit currency = base currency of the order (the currency of its store): the discount of the
     *   price rule item, which is in the base currency.
     * - credit currency = currency of the order: the converted discount of the price rule item. Orders
     *   placed before it was stored fall back to the conversion ratio of the order.
     * - any other credit currency: the discount converted from the base currency with the currency
     *   converter, at the current exchange rate (the order stores no rate into that currency).
     */
    protected function getCreditDiscount(
        OrderInterface $order,
        PriceRuleItemInterface $item,
        CartPriceRuleVoucherCodeInterface $voucherCode,
    ): int {
        $discount = -1 * $item->getDiscount(true);
        $creditCurrency = $voucherCode->getCreditCurrency();
        $baseCurrency = $order->getBaseCurrency();
        $orderCurrency = $order->getCurrency();

        if (
            0 === $discount ||
            !$creditCurrency instanceof CurrencyInterface ||
            !$baseCurrency instanceof CurrencyInterface ||
            $this->isSameCurrency($creditCurrency, $baseCurrency)
        ) {
            return $discount;
        }

        if ($orderCurrency instanceof CurrencyInterface && $this->isSameCurrency($creditCurrency, $orderCurrency)) {
            $convertedDiscount = $this->getStoredConvertedDiscount($item);

            if (0 !== $convertedDiscount) {
                return $convertedDiscount;
            }

            return $this->convertWithOrderRatio($order, $discount);
        }

        if (null === $this->currencyConverter) {
            return $discount;
        }

        return $this->currencyConverter->convert(
            $discount,
            $baseCurrency->getIsoCode(),
            $creditCurrency->getIsoCode(),
        );
    }

    private function getStoredConvertedDiscount(PriceRuleItemInterface $item): int
    {
        try {
            return -1 * $item->getConvertedDiscount(true);
        } catch (ImplementedByPimcoreException) {
            // the fieldcollection definition does not have the converted discount yet
            return 0;
        }
    }

    /**
     * Converts an amount from the base currency into the currency of the order with the ratio of the
     * converted to the non-converted subtotal of the order, which were converted at the rate the order was
     * placed with. The subtotal is used rather than the total, since a credit that covers the whole order
     * makes the total 0. Rounded half up.
     */
    private function convertWithOrderRatio(OrderInterface $order, int $amount): int
    {
        foreach ([
            [$order->getSubtotal(true), $order->getConvertedSubtotal(true)],
            [$order->getTotal(true), $order->getConvertedTotal(true)],
        ] as [$value, $convertedValue]) {
            if (0 !== $value) {
                return (int) round($amount * $convertedValue / $value);
            }
        }

        return $amount;
    }

    private function isSameCurrency(CurrencyInterface $currency, CurrencyInterface $otherCurrency): bool
    {
        return $currency->getIsoCode() === $otherCurrency->getIsoCode();
    }
}
