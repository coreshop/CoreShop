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

namespace CoreShop\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Carbon\Carbon;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use CoreShop\Component\Address\Model\AddressInterface;
use CoreShop\Component\Core\Model\CustomerInterface;
use CoreShop\Component\User\Repository\UserRepositoryInterface;
use Webmozart\Assert\Assert;

/**
 * Account states the storefront reaches through mails: a requested password reset and a
 * pending newsletter confirmation, with tokens the scenario knows; the default address.
 */
final class StorefrontAccountContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
        private UserRepositoryInterface $userRepository,
    ) {
    }

    /**
     * The token is what the reset mail links to (64 hex characters); the user stores its hash.
     * Stored as `password_reset_token`.
     */
    #[Given('/^the user ("[^"]+") requested a password reset with the token ("[0-9a-f]{64}")$/')]
    public function theUserRequestedAPasswordReset(string $loginIdentifier, string $token): void
    {
        $user = $this->userRepository->findByLoginIdentifier(trim($loginIdentifier, '"'));
        Assert::notNull($user, sprintf('There is no user %s.', $loginIdentifier));

        $token = trim($token, '"');
        $user->setPasswordResetHash(hash('sha256', $token));
        $user->setPasswordResetHashCreatedAt(Carbon::now());
        $user->save();

        $this->sharedStorage->set('password_reset_token', $token);
    }

    /**
     * Moves the request of the password reset of the scenario into the past (the reset link is valid for an hour).
     */
    #[Given('/^the password reset of the user ("[^"]+") was requested (\d+) minutes ago$/')]
    public function thePasswordResetWasRequestedMinutesAgo(string $loginIdentifier, string $minutes): void
    {
        $user = $this->userRepository->findByLoginIdentifier(trim($loginIdentifier, '"'));
        Assert::notNull($user, sprintf('There is no user %s.', $loginIdentifier));
        Assert::notNull($user->getPasswordResetHash(), sprintf('The user %s has not requested a password reset.', $loginIdentifier));

        $user->setPasswordResetHashCreatedAt(Carbon::now()->subMinutes((int) $minutes));
        $user->save();
    }

    #[Given('/^the (customer "[^"]+") has to confirm the newsletter with the token ("[^"]+")$/')]
    public function theCustomerHasToConfirmTheNewsletter(CustomerInterface $customer, string $token): void
    {
        $customer->setNewsletterActive(true);
        $customer->setNewsletterConfirmed(false);
        $customer->setNewsletterToken(trim($token, '"'));
        $customer->save();

        $this->sharedStorage->set('newsletter_token', trim($token, '"'));
    }

    /**
     * The address of the scenario (`address` of the shared storage, e.g. from `the customer "…" has an
     * address with …`) becomes the customer's default address: the cart of the customer uses it as
     * invoice and shipping address before the checkout (country/zone conditions, taxes, shipping).
     */
    #[Given('/^the address is the default address of the (customer "[^"]+")$/')]
    public function theAddressIsTheDefaultAddressOfTheCustomer(CustomerInterface $customer): void
    {
        $address = $this->sharedStorage->get('address');
        Assert::isInstanceOf($address, AddressInterface::class);

        $customer->setDefaultAddress($address);
        $customer->save();
    }
}
