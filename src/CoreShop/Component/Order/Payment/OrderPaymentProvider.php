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

namespace CoreShop\Component\Order\Payment;

use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Model\OrderPaymentInterface;
use CoreShop\Component\Payment\Model\PaymentInterface;
use CoreShop\Component\Payment\Model\PaymentSettingsAwareInterface;
use CoreShop\Component\Payment\Repository\PaymentRepositoryInterface;
use CoreShop\Component\Resource\Factory\FactoryInterface;
use CoreShop\Component\Resource\TokenGenerator\UniqueTokenGenerator;
use Symfony\Contracts\Translation\TranslatorInterface;

class OrderPaymentProvider implements OrderPaymentProviderInterface
{
    public function __construct(
        private FactoryInterface $paymentFactory,
        private int $decimalFactor,
        private int $decimalPrecision,
        private TranslatorInterface $translator,
        private ?PaymentRepositoryInterface $paymentRepository = null,
    ) {
    }

    public function provideOrderPayment(OrderInterface $order): PaymentInterface
    {
        $tokenGenerator = new UniqueTokenGenerator(true);
        $uniqueId = $tokenGenerator->generate(15);
        $orderNumber = preg_replace(
            '/[^A-Za-z0-9\-_]/',
            '',
            str_replace(' ', '_', $order->getOrderNumber()),
        ) . '_' . $uniqueId;

        /**
         * @var OrderPaymentInterface $payment
         */
        $payment = $this->paymentFactory->createNew();
        $payment->setNumber($orderNumber);
        $payment->setTotalAmount($this->getAmountToPay($order));
        $payment->setPaymentProvider($order->getPaymentProvider());
        $payment->setState(PaymentInterface::STATE_NEW);
        $payment->setDatePayment(new \DateTime());
        $payment->setCurrency($order->getCurrency());
        $payment->setOrder($order);

        if ($order instanceof PaymentSettingsAwareInterface) {
            $payment->setDetails($order->getPaymentSettings() ?? []);
        }

        $description = $this->translator->trans(
            'coreshop.order_payment.total',
            [
                '%items%' => count($order->getItems()),
                '%total%' => round($order->getTotal() / $this->decimalFactor, $this->decimalPrecision),
            ],
        );

        $payment->setDescription($description);
        $payment->setCurrencyCode($payment->getCurrency()->getIsoCode());

        return $payment;
    }

    /**
     * The payment total minus what completed payments of the order already paid (a credit voucher, a payment added
     * in Studio). An order nothing is left to pay for only gets here if paying settled orders is allowed
     * (core_shop_order.allow_payment_of_settled_orders): it is paid again, except for what credit vouchers paid.
     *
     * @psalm-suppress DocblockTypeContradiction a voucher payment has no payment provider
     */
    private function getAmountToPay(OrderInterface $order): int
    {
        $amount = (int) $order->getPaymentTotal();

        if (null === $this->paymentRepository || null === $order->getId()) {
            return $amount;
        }

        $paid = 0;
        $paidWithoutProvider = 0;

        foreach ($this->paymentRepository->findForPayable($order) as $payment) {
            if (PaymentInterface::STATE_COMPLETED !== $payment->getState()) {
                continue;
            }

            $paid += $payment->getTotalAmount();

            if (null === $payment->getPaymentProvider()) {
                $paidWithoutProvider += $payment->getTotalAmount();
            }
        }

        return max(0, $amount - ($paid < $amount ? $paid : $paidWithoutProvider));
    }
}
