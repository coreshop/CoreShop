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

namespace CoreShop\Behat\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Frontend\AccountElementInterface;
use CoreShop\Bundle\CoreBundle\Test\Service\NotificationRuleListener;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Frontend\FrontendFormElementInterface;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use CoreShop\Component\Core\Notification\Rule\Condition\User\UserTypeChecker;
use Webmozart\Assert\Assert;

/**
 * The customer account of the storefront: logging in through the login form of the page, the mails of the
 * account (password reset, newsletter confirmation) as the customer gets them, the address book, the order
 * history and quotes requested from the cart.
 *
 * Forms of the account (registration `customer`, address/settings/password `coreshop`, login `""`) are filled
 * with the generic steps of {@see \CoreShop\Bundle\TestBundle\Context\Ui\Frontend\StorefrontFormContext}; the
 * stored data is checked with the domain data contexts.
 */
final class AccountContext implements Context
{
    use StepArgumentTrait;

    /**
     * Mails as features name them => the `type` parameter of the user notification.
     */
    private const array MAILS = [
        'registration' => UserTypeChecker::TYPE_REGISTER,
        'password reset' => UserTypeChecker::TYPE_PASSWORD_RESET,
        'newsletter confirmation' => UserTypeChecker::TYPE_NEWSLETTER_DOUBLE_OPT_IN,
        'newsletter confirmed' => UserTypeChecker::TYPE_NEWSLETTER_CONFIRMED,
    ];

    /**
     * The link a mail carries (parameter of the notification).
     */
    private const array LINKS = [
        'password reset' => 'resetLink',
        'newsletter confirmation' => 'confirmLink',
    ];

    public function __construct(
        private StorefrontPageInterface $storefrontPage,
        private FrontendFormElementInterface $form,
        private AccountElementInterface $account,
        private NotificationRuleListener $notifications,
    ) {
    }

    /**
     * Fills the login form of the current page (login page, customer step of the checkout) and submits it.
     */
    #[When('/^I log in to the storefront as ("[^"]+") with the password ("[^"]*")( and remember me)?$/')]
    public function iLogInToTheStorefrontAs(string $username, string $password, string $rememberMe = ''): void
    {
        Assert::true($this->storefrontPage->hasTestElement('login-form'), sprintf('The page shows no login form: %s', $this->storefrontPage->describe()));

        $this->form->fillAll('', [
            '_username' => $this->unquote($username),
            '_password' => $this->unquote($password),
            '_remember_me' => '' !== $rememberMe ? 'true' : 'false',
        ]);
        $this->form->submit('');
    }

    /**
     * The mails of the account as the notification rules get them (`NotificationRuleListener` of the test
     * environment, shared by the web server and Behat through the cache directory of the lane): registration,
     * password reset, newsletter confirmation, newsletter confirmed.
     */
    #[Then('/^(?:a|the) (registration|password reset|newsletter confirmation|newsletter confirmed) mail should have been sent to ("[^"]+")$/')]
    public function aMailShouldHaveBeenSentTo(string $mail, string $recipient): void
    {
        $this->findMail($mail, $this->unquote($recipient));
    }

    #[Then('/^no (registration|password reset|newsletter confirmation|newsletter confirmed) mail should have been sent$/')]
    public function noMailShouldHaveBeenSent(string $mail): void
    {
        $sent = $this->mails($mail);

        Assert::isEmpty($sent, sprintf('%d %s mail(s) have been sent, to %s.', count($sent), $mail, implode(', ', array_map(static fn (array $params): string => (string) ($params['recipient'] ?? ''), $sent))));
    }

    /**
     * Opens the link of the latest mail of that kind to the recipient, like the customer clicking it.
     */
    #[When('/^I follow the link of the (password reset|newsletter confirmation) mail to ("[^"]+")$/')]
    public function iFollowTheLinkOfTheMail(string $mail, string $recipient): void
    {
        $params = $this->findMail($mail, $this->unquote($recipient));
        $link = $params[self::LINKS[$mail]] ?? null;

        Assert::stringNotEmpty($link, sprintf('The %s mail has no link.', $mail));

        $this->storefrontPage->openPath((string) $link);
    }

    /**
     * Columns (any subset): street, number, postcode, city, country (name); rows in the order shown. Opens the
     * address book unless the browser shows it.
     */
    #[Then('/^my address book should list:$/')]
    public function myAddressBookShouldList(TableNode $table): void
    {
        $this->openUnlessShown('coreshop_customer_addresses');
        $this->assertRecords('addresses of the address book', $this->account->getAddressBook(), $table);
    }

    #[Then('/^my address book should be empty$/')]
    public function myAddressBookShouldBeEmpty(): void
    {
        $this->openUnlessShown('coreshop_customer_addresses');

        Assert::same($this->account->getAddressBook(), [], 'The address book lists addresses.');
    }

    #[When('/^I add an address to my address book$/')]
    public function iAddAnAddressToMyAddressBook(): void
    {
        $this->openUnlessShown('coreshop_customer_addresses');
        $this->account->addAddress();
    }

    #[When('/^I edit the address ("[^"]+") in my address book$/')]
    public function iEditTheAddressInMyAddressBook(string $street): void
    {
        $this->openUnlessShown('coreshop_customer_addresses');
        $this->account->editAddress($this->unquote($street));
    }

    #[When('/^I delete the address ("[^"]+") from my address book$/')]
    public function iDeleteTheAddressFromMyAddressBook(string $street): void
    {
        $this->openUnlessShown('coreshop_customer_addresses');
        $this->account->deleteAddress($this->unquote($street));
    }

    /**
     * Columns (any subset): number, date (d.m.Y), total, state; newest first as shown. Opens the order history
     * unless the browser shows it.
     */
    #[Then('/^my order history should list:$/')]
    public function myOrderHistoryShouldList(TableNode $table): void
    {
        $this->openUnlessShown('coreshop_customer_orders');
        $this->assertRecords('orders of the order history', $this->account->getOrderHistory(), $table);
    }

    #[Then('/^my order history should be empty$/')]
    public function myOrderHistoryShouldBeEmpty(): void
    {
        $this->openUnlessShown('coreshop_customer_orders');

        Assert::same($this->account->getOrderHistory(), [], 'The order history lists orders.');
    }

    #[When('/^I open the order ("[^"]+") from my order history$/')]
    public function iOpenTheOrderFromMyOrderHistory(string $number): void
    {
        $this->openUnlessShown('coreshop_customer_orders');
        $this->account->openOrder($this->unquote($number));
    }

    #[Then('/^the cart should (not )?offer requesting a quote$/')]
    public function theCartShouldOfferRequestingAQuote(string $not = ''): void
    {
        $this->openUnlessShown('coreshop_cart_summary');

        Assert::same($this->account->canRequestQuote(), '' === $not, sprintf('The cart should %soffer requesting a quote.', $not));
    }

    #[When('/^I request a quote from the cart$/')]
    public function iRequestAQuoteFromTheCart(): void
    {
        $this->openUnlessShown('coreshop_cart_summary');
        $this->account->requestQuote();
    }

    private function openUnlessShown(string $route): void
    {
        if ($this->storefrontPage->getCurrentRoute() !== $route) {
            $this->storefrontPage->openRoute($route);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mails(string $mail): array
    {
        return array_values(array_filter(
            $this->notifications->getFiredParameters('user'),
            static fn (array $params): bool => ($params['type'] ?? null) === self::MAILS[$mail],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function findMail(string $mail, string $recipient): array
    {
        $sent = array_values(array_filter($this->mails($mail), static fn (array $params): bool => ($params['recipient'] ?? null) === $recipient));

        Assert::notEmpty($sent, sprintf(
            'No %s mail has been sent to %s (sent to: %s).',
            $mail,
            $recipient,
            implode(', ', array_map(static fn (array $params): string => (string) ($params['recipient'] ?? ''), $this->mails($mail))) ?: 'nobody',
        ));

        return $sent[count($sent) - 1];
    }

    /**
     * @param list<array<string, string>> $records
     */
    private function assertRecords(string $description, array $records, TableNode $table): void
    {
        $expected = $table->getColumnsHash();
        $columns = array_keys($expected[0] ?? []);
        $actual = array_map(
            static fn (array $record): array => array_combine($columns, array_map(static fn (string $column): string => (string) ($record[$column] ?? ''), $columns)),
            $records,
        );

        Assert::same($actual, $expected, sprintf('The %s are %s, expected %s.', $description, json_encode($actual, \JSON_UNESCAPED_UNICODE), json_encode($expected, \JSON_UNESCAPED_UNICODE)));
    }
}
