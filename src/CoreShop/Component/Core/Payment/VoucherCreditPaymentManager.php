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

namespace CoreShop\Component\Core\Payment;

use CoreShop\Bundle\WorkflowBundle\Applier\StateMachineApplierInterface;
use CoreShop\Component\Currency\Converter\CurrencyConverterInterface;
use CoreShop\Component\Currency\Model\CurrencyInterface;
use CoreShop\Component\Order\Model\AdjustmentInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCodeInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\OrderPaymentInterface;
use CoreShop\Component\Order\Model\PriceRuleItemInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherRepositoryInterface;
use CoreShop\Component\Order\StateResolver\StateResolverInterface;
use CoreShop\Component\Payment\Model\PaymentInterface;
use CoreShop\Component\Payment\Repository\PaymentRepositoryInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use CoreShop\Component\Rule\Model\ActionInterface;
use Doctrine\ORM\EntityManagerInterface;
use Pimcore\Model\DataObject\Fieldcollection;

final class VoucherCreditPaymentManager implements VoucherCreditPaymentManagerInterface
{
    public function __construct(
        private CartPriceRuleVoucherRepositoryInterface $voucherCodeRepository,
        private CurrencyConverterInterface $currencyConverter,
        private FactoryInterface $paymentFactory,
        private PaymentRepositoryInterface $paymentRepository,
        private EntityManagerInterface $entityManager,
        private StateMachineApplierInterface $stateMachineApplier,
        private StateResolverInterface $orderPaymentStateResolver,
        private int $decimalFactor,
        private int $decimalPrecision,
    ) {
    }

    public function getRemainingCredit(CartPriceRuleVoucherCodeInterface $voucherCode, string $currencyCode): int
    {
        $creditCurrency = $voucherCode->getCreditCurrency();

        if (!$voucherCode->isCreditCode() || !$creditCurrency instanceof CurrencyInterface) {
            return 0;
        }

        $remaining = $voucherCode->getCreditAvailable() - $voucherCode->getCreditUsed();

        if ($remaining <= 0) {
            return 0;
        }

        return $this->currencyConverter->convert($remaining, $creditCurrency->getIsoCode(), $currencyCode);
    }

    public function getCreditVoucherCodes(OrderInterface $cart): array
    {
        $priceRuleItems = $cart->getPriceRuleItems();

        if (!$priceRuleItems instanceof Fieldcollection) {
            return [];
        }

        $codes = [];

        foreach ($priceRuleItems->getItems() as $item) {
            if (!$item instanceof PriceRuleItemInterface || !$this->isCreditRule($item)) {
                continue;
            }

            $voucherCode = $this->voucherCodeRepository->findByCode((string) $item->getVoucherCode());

            if ($voucherCode instanceof CartPriceRuleVoucherCodeInterface) {
                $codes[] = $voucherCode;
            }
        }

        return $codes;
    }

    public function getVoucherCredit(OrderInterface $order): int
    {
        if ($order->isImmutable()) {
            return max(0, -1 * $order->getNeutralAdjustmentsTotal(AdjustmentInterface::VOUCHER_CREDIT, true));
        }

        $currency = $order->getStore()?->getCurrency();

        if (!$currency instanceof CurrencyInterface) {
            return 0;
        }

        $credit = 0;

        foreach ($this->getCreditVoucherCodes($order) as $voucherCode) {
            $credit += $this->getRemainingCredit($voucherCode, $currency->getIsoCode());
        }

        return $credit;
    }

    public function bookPayments(OrderInterface $order): void
    {
        $currencyCode = $this->getAmountCurrencyCode($order);
        $booked = false;

        foreach ($order->getAdjustments(AdjustmentInterface::VOUCHER_CREDIT) as $adjustment) {
            $code = (string) $adjustment->getLabel();
            $voucherCode = $this->voucherCodeRepository->findByCode($code);

            if (null === $currencyCode || !$voucherCode instanceof CartPriceRuleVoucherCodeInterface || !$voucherCode->getCreditCurrency() instanceof CurrencyInterface) {
                continue;
            }

            // the credit may have been spent by another order since the cart was calculated
            $remaining = $this->getRemainingCredit($voucherCode, $currencyCode);
            $amount = min(-1 * $adjustment->getAmount(true), $remaining);

            if ($amount <= 0) {
                continue;
            }

            $creditLeft = $voucherCode->getCreditAvailable() - $voucherCode->getCreditUsed();
            $creditCurrencyCode = $voucherCode->getCreditCurrency()->getIsoCode();

            // in the currency of the credit; paying everything that is left takes exactly the rest (no rounding left over)
            $creditAmount = $amount >= $remaining ? $creditLeft : min(
                $creditLeft,
                $this->currencyConverter->convert($amount, $currencyCode, $creditCurrencyCode),
            );

            $voucherCode->setCreditUsed($voucherCode->getCreditUsed() + $creditAmount);
            $this->entityManager->persist($voucherCode);

            $this->entityManager->persist($this->createPayment($order, $code, $amount, $creditAmount, $creditCurrencyCode));
            $booked = true;
        }

        if (!$booked) {
            return;
        }

        $this->entityManager->flush();

        // nothing left to pay: the order is paid by its vouchers (and confirmed by the payment state callbacks)
        if ($this->getAmountToPay($order) <= 0) {
            $this->orderPaymentStateResolver->resolve($order);
        }
    }

    public function refundPayments(OrderInterface $order): void
    {
        foreach ($this->paymentRepository->findForPayable($order) as $payment) {
            if ($this->isVoucherCreditPayment($payment) && PaymentInterface::STATE_COMPLETED === $payment->getState()) {
                // the transition's callback gives the credit back (returnCredit)
                $this->stateMachineApplier->apply($payment, 'coreshop_payment', 'refund');
            }
        }
    }

    public function returnCredit(PaymentInterface $payment): void
    {
        if (!$this->isVoucherCreditPayment($payment)) {
            return;
        }

        $details = $payment->getDetails();
        $voucherCode = $this->voucherCodeRepository->findByCode((string) $details[self::DETAIL_VOUCHER_CODE]);

        if (!$voucherCode instanceof CartPriceRuleVoucherCodeInterface) {
            return;
        }

        $creditAmount = (int) ($details[self::DETAIL_CREDIT_AMOUNT] ?? 0);

        $voucherCode->setCreditUsed(max(0, $voucherCode->getCreditUsed() - $creditAmount));

        $this->entityManager->persist($voucherCode);
        $this->entityManager->flush();
    }

    /**
     * @psalm-suppress DocblockTypeContradiction a voucher payment has no payment provider
     */
    public function isVoucherCreditPayment(PaymentInterface $payment): bool
    {
        return null === $payment->getPaymentProvider() && isset($payment->getDetails()[self::DETAIL_VOUCHER_CODE]);
    }

    public function getAmountToPay(OrderInterface $order): int
    {
        $paid = 0;

        foreach ($this->paymentRepository->findForPayable($order) as $payment) {
            if (PaymentInterface::STATE_COMPLETED === $payment->getState()) {
                $paid += $payment->getTotalAmount();
            }
        }

        return max(0, (int) $order->getPaymentTotal() - $paid);
    }

    private function isCreditRule(PriceRuleItemInterface $item): bool
    {
        if (!$item->getVoucherCode()) {
            return false;
        }

        foreach ($item->getCartPriceRule()?->getActions() ?? [] as $action) {
            if ($action instanceof ActionInterface && 'voucherCredit' === $action->getType()) {
                return true;
            }
        }

        return false;
    }

    private function createPayment(OrderInterface $order, string $code, int $amount, int $creditAmount, string $creditCurrencyCode): PaymentInterface
    {
        /**
         * @var OrderPaymentInterface $payment
         */
        $payment = $this->paymentFactory->createNew();
        $payment->setNumber(sprintf(
            '%s_voucher_%s',
            (string) preg_replace('/[^A-Za-z0-9\-_]/', '', str_replace(' ', '_', (string) $order->getOrderNumber())),
            $code,
        ));
        // in minor units of 100 like the payment total of the order and the payments of the payment providers
        $payment->setTotalAmount((int) round(round($amount / $this->decimalFactor, $this->decimalPrecision) * 100));
        $payment->setState(PaymentInterface::STATE_COMPLETED);
        $payment->setDatePayment(new \DateTime());
        $payment->setCurrency($order->getCurrency());
        $payment->setCurrencyCode($order->getCurrency()->getIsoCode());
        $payment->setOrder($order);
        $payment->setDescription(sprintf('Voucher %s', $code));
        $payment->setDetails([
            self::DETAIL_VOUCHER_CODE => $code,
            self::DETAIL_CREDIT_AMOUNT => $creditAmount,
            self::DETAIL_CREDIT_CURRENCY => $creditCurrencyCode,
        ]);

        return $payment;
    }

    /**
     * The currency of the order's amounts: the currency of its store (the base currency).
     */
    private function getAmountCurrencyCode(OrderInterface $order): ?string
    {
        $currency = $order->getBaseCurrency() ?? $order->getStore()?->getCurrency();

        return $currency instanceof CurrencyInterface ? $currency->getIsoCode() : null;
    }
}
