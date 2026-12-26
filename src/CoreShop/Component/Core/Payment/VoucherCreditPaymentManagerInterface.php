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

use CoreShop\Component\Order\Model\CartPriceRuleVoucherCodeInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Payment\Model\PaymentInterface;

/**
 * A credit voucher (cart price rule action `voucherCredit`) is a means of payment (a multi-purpose voucher): it pays
 * the order, it does not reduce its price. The cart carries what a voucher pays as a neutral `voucher_credit`
 * adjustment (`CartVoucherCreditProcessor`); placing the order books it as a completed payment without payment
 * provider, which takes the amount from the credit of the code. Refunding that payment (cancelling the order, or
 * by hand in Studio) gives the credit back.
 */
interface VoucherCreditPaymentManagerInterface
{
    /**
     * Payment details of a voucher payment: the voucher code.
     */
    public const string DETAIL_VOUCHER_CODE = 'voucher_code';

    /**
     * Payment details of a voucher payment: what the payment took from the credit of the code, in the currency of
     * the credit (minor units of the shop's money factor), and that currency.
     */
    public const string DETAIL_CREDIT_AMOUNT = 'voucher_credit_amount';

    public const string DETAIL_CREDIT_CURRENCY = 'voucher_credit_currency';

    /**
     * The credit left on the code, converted into the given currency (0 for a code without credit).
     */
    public function getRemainingCredit(CartPriceRuleVoucherCodeInterface $voucherCode, string $currencyCode): int;

    /**
     * The credit voucher codes applied to the cart (codes of price rules with the action `voucherCredit`), in the
     * order of its price rules.
     *
     * @return CartPriceRuleVoucherCodeInterface[]
     */
    public function getCreditVoucherCodes(OrderInterface $cart): array;

    /**
     * What credit vouchers pay or can pay of the order, in the currency of its store: for a cart the remaining credit
     * of its credit voucher codes, for an immutable (placed) order what its `voucher_credit` adjustments pay.
     */
    public function getVoucherCredit(OrderInterface $order): int;

    /**
     * Books the `voucher_credit` adjustments of a newly created order as completed payments and takes their amounts
     * from the credit of the codes. When the vouchers pay the whole order, its payment state is resolved (paid).
     */
    public function bookPayments(OrderInterface $order): void;

    /**
     * Refunds the completed voucher payments of the order (cancellation); the refund gives the credit back.
     */
    public function refundPayments(OrderInterface $order): void;

    /**
     * Gives the credit of a voucher payment back to its code (payment transition `refund`). Other payments are ignored.
     */
    public function returnCredit(PaymentInterface $payment): void;

    public function isVoucherCreditPayment(PaymentInterface $payment): bool;

    /**
     * What is left to pay with a payment provider (minor units of 100, like `getPaymentTotal()`): the payment total
     * minus the completed payments of the order (the voucher payments among them).
     */
    public function getAmountToPay(OrderInterface $order): int;
}
