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

namespace CoreShop\Behat\Context\Domain;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Order\Cart\Rule\CartPriceRuleProcessorInterface;
use CoreShop\Component\Order\Model\CartPriceRuleInterface;
use CoreShop\Component\Order\Model\CartPriceRuleVoucherCodeInterface;
use CoreShop\Component\Order\Model\OrderInterface;
use CoreShop\Component\Order\Repository\CartPriceRuleVoucherRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Webmozart\Assert\Assert;

final class CartPriceRuleVoucherCodeContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private ?CartPriceRuleVoucherRepositoryInterface $voucherCodeRepository = null,
        private ?EntityManagerInterface $entityManager = null,
        private ?CartPriceRuleProcessorInterface $cartPriceRuleProcessor = null,
    ) {
    }

    /**
     * The credit a credit voucher code has spent (`creditUsed`, minor units of the credit currency), read from the
     * database.
     */
    #[Then('/^the voucher code "([^"]+)" should have used the credit "([^"]+)"$/')]
    public function theVoucherCodeShouldHaveUsedTheCredit(string $code, string $creditUsed): void
    {
        Assert::notNull($this->voucherCodeRepository);

        $voucherCode = $this->voucherCodeRepository->findByCode($code);

        Assert::isInstanceOf($voucherCode, CartPriceRuleVoucherCodeInterface::class, sprintf('There is no voucher code "%s".', $code));

        $this->entityManager?->refresh($voucherCode);

        Assert::same((string) $voucherCode->getCreditUsed(), $creditUsed, sprintf('The voucher code "%s" has used the credit %s, expected %s.', $code, (string) $voucherCode->getCreditUsed(), $creditUsed));
    }

    #[Then('/^the voucher code "([^"]+)" should have been used (\d+) times?$/')]
    public function theVoucherCodeShouldHaveBeenUsedTimes(string $code, int $uses): void
    {
        Assert::notNull($this->voucherCodeRepository);

        $voucherCode = $this->voucherCodeRepository->findByCode($code);

        Assert::isInstanceOf($voucherCode, CartPriceRuleVoucherCodeInterface::class, sprintf('There is no voucher code "%s".', $code));

        $this->entityManager?->refresh($voucherCode);

        Assert::same((int) $voucherCode->getUses(), $uses, sprintf('The voucher code "%s" has been used %d times, expected %d.', $code, (int) $voucherCode->getUses(), $uses));
        Assert::same((bool) $voucherCode->getUsed(), $uses > 0, sprintf('The voucher code "%s" should %s marked as used.', $code, $uses > 0 ? 'be' : 'not be'));
    }

    /**
     * A voucher code that does not apply leaves the cart unchanged, e.g. a credit voucher code whose credit is spent.
     */
    #[Then('/^the voucher code "([^"]+)" should not apply to (my cart)$/')]
    public function theVoucherCodeShouldNotApplyToMyCart(string $code, OrderInterface $cart): void
    {
        Assert::notNull($this->voucherCodeRepository);
        Assert::notNull($this->cartPriceRuleProcessor);

        $voucherCode = $this->voucherCodeRepository->findByCode($code);

        Assert::isInstanceOf($voucherCode, CartPriceRuleVoucherCodeInterface::class, sprintf('There is no voucher code "%s".', $code));

        $this->entityManager?->refresh($voucherCode);

        $cartPriceRule = $voucherCode->getCartPriceRule();

        Assert::isInstanceOf($cartPriceRule, CartPriceRuleInterface::class);
        Assert::false($this->cartPriceRuleProcessor->process($cart, $cartPriceRule, $voucherCode), sprintf('The voucher code "%s" applies to the cart.', $code));
    }

    #[Then('/^the generation of the codes failed$/')]
    public function theGenerationOfTheCodesFailed(): void
    {
        Assert::false($this->sharedStorage->get('code-generation-possible'));
    }

    #[Then('/^the generation of the codes succeeded/')]
    public function theGenerationOfTheCodesSucceeded(): void
    {
        Assert::true($this->sharedStorage->get('code-generation-possible'));
    }
}
