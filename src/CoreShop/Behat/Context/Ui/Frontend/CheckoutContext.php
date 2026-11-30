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
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Frontend\CheckoutElementInterface;
use CoreShop\Behat\Page\Frontend\Checkout\AddressPageInterface;
use CoreShop\Behat\Page\Frontend\Checkout\CustomerPageInterface;
use CoreShop\Behat\Page\Frontend\Checkout\PaymentPageInterface;
use CoreShop\Behat\Page\Frontend\Checkout\ShippingPageInterface;
use CoreShop\Behat\Page\Frontend\Checkout\SummaryPageInterface;
use CoreShop\Behat\Page\Frontend\Checkout\ThankYouPageInterface;
use CoreShop\Behat\Service\CheckoutEventRecorder;
use CoreShop\Bundle\TestBundle\Element\Frontend\FrontendFormElementInterface;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use CoreShop\Component\Address\Model\AddressInterface;
use CoreShop\Component\Core\Model\CountryInterface;
use CoreShop\Component\Core\Model\PaymentProviderInterface;
use Webmozart\Assert\Assert;

final class CheckoutContext implements Context
{
    public function __construct(
        private CustomerPageInterface $customerPage,
        private AddressPageInterface $addressPage,
        private ShippingPageInterface $shippingPage,
        private PaymentPageInterface $paymentPage,
        private SummaryPageInterface $summaryPage,
        private ThankYouPageInterface $thankYouPage,
        private ?CheckoutElementInterface $checkout = null,
        private ?StorefrontPageInterface $storefront = null,
        private ?CheckoutEventRecorder $checkoutEvents = null,
        private ?FrontendFormElementInterface $form = null,
    ) {
    }

    #[BeforeScenario]
    public function forgetTheCheckoutEvents(): void
    {
        $this->checkoutEvents?->clear();
    }

    #[When('/^I open the checkout step ("[^"]+")$/')]
    public function iOpenTheCheckoutStep(string $step): void
    {
        $this->storefront()->openRoute('coreshop_checkout', ['stepIdentifier' => trim($step, '"')]);
    }

    #[Then('/^I should be on the checkout step ("[^"]+")$/')]
    public function iShouldBeOnTheCheckoutStep(string $step): void
    {
        $step = trim($step, '"');

        Assert::same($this->storefront()->getCurrentRoute(), 'coreshop_checkout', sprintf('Expected the checkout step "%s", the browser shows %s.', $step, $this->storefront()->describe()));
        Assert::same($this->checkout()->getCurrentStep(), $step, sprintf('Expected the checkout step "%s", the browser shows %s.', $step, $this->storefront()->describe()));
    }

    #[Then('/^the checkout step should show the error ("[^"]+")$/')]
    public function theCheckoutStepShouldShowTheError(string $error): void
    {
        Assert::same($this->checkout()->getStepError(), trim($error, '"'), sprintf('The step shows the error "%s".', (string) $this->checkout()->getStepError()));
    }

    /**
     * Columns `step` and `state` (`current`, `done`, `open`): every step of the progress bar in its order.
     */
    #[Then('/^the checkout progress should show:$/')]
    public function theCheckoutProgressShouldShow(TableNode $table): void
    {
        $expected = [];

        foreach ($table->getColumnsHash() as $row) {
            $expected[$row['step']] = $row['state'];
        }

        Assert::same($this->checkout()->getProgress(), $expected, sprintf('The progress bar shows %s.', json_encode($this->checkout()->getProgress())));
    }

    #[When('/^I go back to the checkout step ("[^"]+") through the progress bar$/')]
    public function iGoBackToTheCheckoutStepThroughTheProgressBar(string $step): void
    {
        $this->checkout()->openStepThroughProgressBar(trim($step, '"'));
    }

    /**
     * The address select contains the text (e.g. the street) in the label of the address.
     */
    #[When('/^I choose the (invoice|shipping) address ("[^"]+")$/')]
    public function iChooseTheAddress(string $kind, string $text): void
    {
        'invoice' === $kind ? $this->checkout()->chooseInvoiceAddress(trim($text, '"')) : $this->checkout()->chooseShippingAddress(trim($text, '"'));
    }

    #[When('/^I want the order shipped to (the invoice address|another address)$/')]
    public function iWantTheOrderShippedTo(string $where): void
    {
        $this->checkout()->useInvoiceAsShippingAddress('the invoice address' === $where);
    }

    #[When('/^I follow the link to add (an invoice|a shipping) address$/')]
    public function iFollowTheLinkToAddAnAddress(string $kind): void
    {
        $this->checkout()->followAddAddressLink('an invoice' === $kind ? 'invoice' : 'shipping');
    }

    #[Then('/^the address step should say that I have no address$/')]
    public function theAddressStepShouldSayThatIHaveNoAddress(): void
    {
        Assert::true($this->storefront()->hasTestElement('no-address-found'), sprintf('The page does not say that there is no address: %s', $this->storefront()->describe()));
    }

    #[Then('/^the address step should (show|hide) the shipping address$/')]
    public function theAddressStepShouldShowTheShippingAddress(string $show): void
    {
        $this->waitFor(fn (): bool => $this->checkout()->isShippingAddressShown() === ('show' === $show), sprintf('The address step should %s the shipping address.', $show));
    }

    #[Then('/^the address step should (not )?offer adding a shipping address$/')]
    public function theAddressStepShouldOfferAddingAShippingAddress(string $not = ''): void
    {
        $this->waitFor(fn (): bool => $this->checkout()->canAddShippingAddress() === ('' === $not), sprintf('The address step should %soffer adding a shipping address.', $not));
    }

    /**
     * The lines of the address as the page shows it (address step, summary step, thank-you, revise, order detail),
     * separated by " / ".
     */
    #[Then('/^the page should show the (invoice|shipping) address ("[^"]*")$/')]
    public function thePageShouldShowTheAddress(string $kind, string $address): void
    {
        $expected = trim($address, '"');
        $actual = '';

        $this->waitFor(function () use ($kind, $expected, &$actual): bool {
            $actual = implode(' / ', $this->checkout()->getAddress($kind));

            return $actual === $expected;
        }, sprintf('The page should show the %s address "%s"', $kind, $expected), static function () use (&$actual): string { return sprintf('it shows "%s"', $actual); });
    }

    #[Then('/^the page should show no shipping address$/')]
    public function thePageShouldShowNoShippingAddress(): void
    {
        Assert::isEmpty($this->checkout()->getAddress('shipping'), 'The page shows a shipping address.');
    }

    /**
     * Columns (any subset): `carrier` (title), `price` (as shown), `description`; every carrier in the order shown.
     */
    #[Then('/^the shipping step should offer the carriers:$/')]
    public function theShippingStepShouldOfferTheCarriersTable(TableNode $table): void
    {
        $this->assertRecords('carriers of the shipping step', $this->checkout()->getCarriers(), $table);
    }

    #[Then('/^the shipping step should offer the carriers ("[^"]*")$/')]
    public function theShippingStepShouldOfferTheCarriers(string $carriers): void
    {
        $expected = $this->splitList($carriers);
        $actual = array_column($this->checkout()->getCarriers(), 'carrier');

        Assert::same($actual, $expected, sprintf('The shipping step offers the carriers "%s".', implode(', ', $actual)));
    }

    #[Then('/^the shipping step should offer no carrier$/')]
    public function theShippingStepShouldOfferNoCarrier(): void
    {
        Assert::isEmpty($this->checkout()->getCarriers(), sprintf('The shipping step offers %s.', json_encode($this->checkout()->getCarriers())));
        Assert::true($this->checkout()->showsNoCarrier(), 'The shipping step does not say that no carrier was found.');
    }

    #[Then('/^the shipping step should have the carrier ("[^"]+") chosen$/')]
    public function theShippingStepShouldHaveTheCarrierChosen(string $carrier): void
    {
        Assert::same($this->checkout()->getChosenCarrier(), trim($carrier, '"'));
    }

    #[When('/^I choose the carrier ("[^"]+")$/')]
    public function iChooseTheCarrier(string $carrier): void
    {
        $this->checkout()->chooseCarrier(trim($carrier, '"'));
    }

    #[Then('/^the payment step should offer the payment providers ("[^"]*")$/')]
    public function thePaymentStepShouldOfferThePaymentProviders(string $providers): void
    {
        $expected = $this->splitList($providers);
        $actual = $this->checkout()->getPaymentProviders();

        Assert::same($actual, $expected, sprintf('The payment step offers the payment providers "%s".', implode(', ', $actual)));
    }

    #[When('/^I choose the payment provider ("[^"]+")$/')]
    public function iChooseThePaymentProvider(string $provider): void
    {
        $this->checkout()->choosePaymentProvider(trim($provider, '"'));
    }

    /**
     * The fields of the payment settings form the page shows for the chosen provider (`""` for none).
     */
    #[Then('/^the page should show the payment settings ("[^"]*")$/')]
    public function thePageShouldShowThePaymentSettings(string $fields): void
    {
        $expected = $this->splitList($fields);
        $actual = [];

        $this->waitFor(function () use ($expected, &$actual): bool {
            $actual = $this->checkout()->getPaymentSettingsFields();

            return $actual === $expected;
        }, sprintf('The page should show the payment settings "%s"', implode(', ', $expected)), static function () use (&$actual): string { return sprintf('it shows "%s"', implode(', ', $actual)); });
    }

    /**
     * Every line of the totals block of the page (summary step, thank-you, revise, order detail), exactly these:
     * `subtotal`, `subtotal-excl`, `discount`, `discount-excl`, `shipping`, `shipping-excl`, `tax <tax name>`,
     * `payment-fee`, `total-tax`, `total`, `voucher-payment <code>`, `amount-to-pay`, `comment`.
     */
    #[Then('/^the page should show the order totals:$/')]
    public function thePageShouldShowTheOrderTotals(TableNode $table): void
    {
        $expected = $table->getRowsHash();
        $actual = $this->checkout()->getTotals();
        ksort($expected);
        ksort($actual);

        Assert::same($actual, $expected, sprintf('The page shows the totals %s, expected %s.', json_encode($actual, \JSON_UNESCAPED_UNICODE), json_encode($expected, \JSON_UNESCAPED_UNICODE)));
    }

    /**
     * Some lines as `<line> <amount>` separated by `;`; `discount`, `shipping`, `payment-fee`,
     * `voucher-payment <code>` (what a credit voucher pays) and `amount-to-pay` must not be shown unless listed.
     */
    #[Then('/^the page should show the order totals ("[^"]+")$/')]
    public function thePageShouldShowTheOrderTotalsInline(string $totals): void
    {
        $expected = [];

        foreach (array_filter(array_map('trim', explode(';', trim($totals, '"')))) as $entry) {
            $position = (int) strrpos($entry, ' ');
            $expected[substr($entry, 0, $position)] = substr($entry, $position + 1);
        }

        $shown = $this->checkout()->getTotals();
        $actual = array_intersect_key($shown, $expected);

        // lines that must not be shown unless listed (a voucher payment is `voucher-payment <code>`)
        foreach ($shown as $line => $amount) {
            $optional = in_array($line, ['discount', 'shipping', 'payment-fee', 'amount-to-pay'], true) || str_starts_with($line, 'voucher-payment ');

            if ($optional && !isset($expected[$line])) {
                $actual[$line] = $amount;
            }
        }

        ksort($expected);
        ksort($actual);

        Assert::same($actual, $expected, sprintf('The page shows the totals %s, expected %s.', json_encode($shown, \JSON_UNESCAPED_UNICODE), json_encode($expected, \JSON_UNESCAPED_UNICODE)));
    }

    /**
     * Columns (any subset): `name`, `gift` (`yes`/`no`), `removable` (`yes`/`no`), `unitPrice`, `total`; every item
     * of the order on the page in its order.
     */
    #[Then('/^the page should show the order items:$/')]
    public function thePageShouldShowTheOrderItems(TableNode $table): void
    {
        $this->assertRecords('items on the page', $this->checkout()->getItems(), $table);
    }

    /**
     * Columns (any subset): `rule` (name), `discount` (as shown: incl. tax, net in brackets); header only = none.
     */
    #[Then('/^the page should show the order price rules:$/')]
    public function thePageShouldShowTheOrderPriceRules(TableNode $table): void
    {
        $this->assertRecords('price rules on the page', $this->checkout()->getPriceRules(), $table);
    }

    #[When('/^I remove ("[^"]+") on the summary step$/')]
    public function iRemoveOnTheSummaryStep(string $name): void
    {
        $this->checkout()->removeItem(trim($name, '"'));
    }

    /**
     * From the address step on with what the steps preselect (the customer's address, the first carrier) up to
     * the placed order: the carrier and the payment provider by their titles, the terms accepted.
     */
    #[When('/^I check out with the carrier ("[^"]+") and the payment provider ("[^"]+")$/')]
    public function iCheckOutWithTheCarrierAndThePaymentProvider(string $carrier, string $provider): void
    {
        $this->iCheckOutUpToTheSummary($carrier, $provider);
        $this->summaryPage->acceptTermsOfService();
        $this->summaryPage->submitOrder();
    }

    #[When('/^I check out up to the summary with the carrier ("[^"]+") and the payment provider ("[^"]+")$/')]
    public function iCheckOutUpToTheSummary(string $carrier, string $provider): void
    {
        // in the language of the page the browser shows (a customer of the German shop checks out in German)
        $parameters = ['stepIdentifier' => 'address'];

        if (1 === preg_match('#^/([a-z]{2}(?:_[A-Z]{2})?)/shop(?:/|$)#', $this->storefront()->getCurrentPath(), $match)) {
            $parameters['_locale'] = $match[1];
        }

        $this->storefront()->openRoute('coreshop_checkout', $parameters);
        $this->iShouldBeOnTheCheckoutStep('address');
        $this->addressPage->submitStep();

        if ('shipping' === $this->checkout()->getCurrentStep()) {
            $this->checkout()->chooseCarrier(trim($carrier, '"'));
            $this->shippingPage->submitStep();
        }

        if ('payment' === $this->checkout()->getCurrentStep()) {
            $this->checkout()->choosePaymentProvider(trim($provider, '"'));
            $this->paymentPage->submitStep();
        }

        $this->iShouldBeOnTheCheckoutStep('summary');
    }

    /**
     * The guest form of the customer step with fixed data (Max Mustermann, Freiung 9-11, 4600 Wels, Austria) and
     * the given email, terms accepted; guest checkout must be enabled.
     */
    #[When('/^I continue as the guest ("[^"]+")$/')]
    public function iContinueAsTheGuest(string $email): void
    {
        Assert::notNull($this->form, 'The storefront form element is not available.');

        $email = trim($email, '"');
        $this->form->fillAll('guest', [
            'firstname' => 'Max',
            'lastname' => 'Mustermann',
            'email.first' => $email,
            'email.second' => $email,
            'address.firstname' => 'Max',
            'address.lastname' => 'Mustermann',
            'address.street' => 'Freiung',
            'address.number' => '9-11',
            'address.postcode' => '4600',
            'address.city' => 'Wels',
            'address.country' => 'Austria',
            'termsAccepted' => 'true',
        ]);
        $this->form->submit('guest');
    }

    /**
     * Opens the checkout and goes on with what the steps preselect (a visitor continues as the guest
     * "max@example.com") until the step is shown.
     */
    #[When('/^I go through the checkout up to the step ("[^"]+")$/')]
    public function iGoThroughTheCheckoutUpToTheStep(string $step): void
    {
        $target = trim($step, '"');
        $this->storefront()->openRoute('coreshop_checkout', ['stepIdentifier' => 'customer']);

        for ($i = 0; $i < 6; ++$i) {
            $current = $this->checkout()->getCurrentStep();

            if ($current === $target) {
                return;
            }

            match ($current) {
                'customer' => $this->iContinueAsTheGuest('"max@example.com"'),
                'address' => $this->addressPage->submitStep(),
                'shipping' => $this->shippingPage->submitStep(),
                'payment' => $this->paymentPage->submitStep(),
                default => throw new \RuntimeException(sprintf('The checkout does not reach the step "%s": %s', $target, $this->storefront()->describe())),
            };
        }

        $this->iShouldBeOnTheCheckoutStep($step);
    }

    #[Then('/^I should see the thank-you page of the order ("[^"]+")$/')]
    public function iShouldSeeTheThankYouPageOfTheOrder(string $number): void
    {
        Assert::same($this->storefront()->getCurrentRoute(), 'coreshop_checkout_thank_you', sprintf('Expected the thank-you page, the browser shows %s.', $this->storefront()->describe()));
        Assert::same($this->checkout()->getOrderNumber(), trim($number, '"'));
    }

    #[Then('/^I should see the revise page of the order ("[^"]+")$/')]
    public function iShouldSeeTheRevisePageOfTheOrder(string $number): void
    {
        Assert::same($this->storefront()->getCurrentRoute(), 'coreshop_order_revise', sprintf('Expected the revise page, the browser shows %s.', $this->storefront()->describe()));
        Assert::same($this->checkout()->getOrderNumber(), trim($number, '"'));
    }

    /**
     * The "do" events of the checkout the web server dispatched in this scenario, in their order (short names:
     * `do.pre`, `payment.pre`, `do.post`).
     */
    #[Then('/^the checkout should have dispatched the events ("[^"]*")$/')]
    public function theCheckoutShouldHaveDispatchedTheEvents(string $events): void
    {
        Assert::notNull($this->checkoutEvents, 'The checkout event recorder is not available.');

        $actual = array_map(static fn (string $event): string => (string) preg_replace('/^coreshop\.checkout\./', '', $event), $this->checkoutEvents->getRecorded());

        Assert::same($actual, $this->splitList($events), sprintf('The checkout dispatched "%s".', implode(', ', $actual)));
    }

    private function checkout(): CheckoutElementInterface
    {
        Assert::notNull($this->checkout, 'The checkout element is not available.');

        return $this->checkout;
    }

    private function storefront(): StorefrontPageInterface
    {
        Assert::notNull($this->storefront, 'The storefront page is not available.');

        return $this->storefront;
    }

    /**
     * @return list<string>
     */
    private function splitList(string $list): array
    {
        return array_values(array_filter(array_map('trim', explode(',', trim($list, '"'))), static fn (string $entry): bool => '' !== $entry));
    }

    /**
     * @param list<array<string, string>> $records
     */
    private function assertRecords(string $description, array $records, TableNode $table): void
    {
        $expected = $table->getColumnsHash();

        Assert::count($records, count($expected), sprintf('Expected %d %s, found %d: %s', count($expected), $description, count($records), json_encode($records, \JSON_UNESCAPED_UNICODE)));

        foreach ($expected as $index => $columns) {
            foreach ($columns as $column => $value) {
                Assert::same($records[$index][$column] ?? null, (string) $value, sprintf('Entry %d of the %s: %s', $index + 1, $description, json_encode($records, \JSON_UNESCAPED_UNICODE)));
            }
        }
    }

    /**
     * @param callable(): bool          $condition
     * @param (callable(): string)|null $describe
     */
    private function waitFor(callable $condition, string $message, ?callable $describe = null): void
    {
        $end = microtime(true) + 10;
        $error = null;

        do {
            try {
                if ($condition()) {
                    return;
                }
            } catch (\Throwable $exception) {
                $error = $exception;
            }

            usleep(50000);
        } while (microtime(true) < $end);

        throw new \RuntimeException($message . (null !== $describe ? ': ' . $describe() : '') . '.', 0, $error);
    }

    #[When('I am at the address checkout step')]
    #[When('I try to open the address checkout step')]
    public function IAmAtTheAddressCheckoutStep(): void
    {
        $this->addressPage->tryToOpen();
    }

    #[When('I should be on the address checkout step')]
    public function IShouldBeOnTheAddressCheckoutStep(): void
    {
        $this->addressPage->verify();
    }

    #[When('/^I use the last (address) as invoice address$/')]
    public function IUseTheLastAddressAsInvoiceAddress(AddressInterface $address): void
    {
        $this->addressPage->useInvoiceAddress($address);
    }

    #[When('/^I submit the address step$/')]
    public function ISubmitTheAddressStep(): void
    {
        $this->addressPage->submitStep();
    }

    #[When('I am at the customer checkout step')]
    #[When('I try to open the customer checkout step')]
    public function IAmAtTheCustomerCheckoutStep(): void
    {
        $this->customerPage->tryToOpen();
    }

    #[When('I should be on the customer checkout step')]
    public function IShouldBeOnTheCustomerCheckoutStep(): void
    {
        $this->customerPage->tryToOpen();
    }

    #[When('I am at the shipping checkout step')]
    #[When('I try to open the shipping checkout step')]
    public function IAmAtTheShippingCheckoutStep(): void
    {
        $this->shippingPage->tryToOpen();
    }

    #[When('I should be on the shipping checkout step')]
    public function IShouldBeOnTheShippingCheckoutStep(): void
    {
        $this->shippingPage->verify();
    }

    #[When('/^I should not see carrier "([^"]+)"$/')]
    public function IShouldNotSeeCarrier($carrier): void
    {
        Assert::false(in_array($carrier, $this->shippingPage->getCarriers(), true));
    }

    #[When('/^I submit the shipping step$/')]
    public function ISubmitTheShippingStep(): void
    {
        $this->shippingPage->submitStep();
    }

    #[When('I am at the payment checkout step')]
    #[When('I try to open the payment checkout step')]
    public function IAmAtThePaymentCheckoutStep(): void
    {
        $this->paymentPage->tryToOpen();
    }

    #[When('I should be on the payment checkout step')]
    public function IShouldBeOnThePaymentCheckoutStep(): void
    {
        $this->paymentPage->verify();
    }

    #[When('/^I select the (payment provider "[^"]+")$/')]
    public function ISelectThePaymentProvider(PaymentProviderInterface $provider): void
    {
        $this->paymentPage->selectPaymentProvider($provider);
    }

    #[When('/^I submit the payment step$/')]
    public function ISubmitThePaymentStep(): void
    {
        $this->paymentPage->submitStep();
    }

    #[When('I am at the summary checkout step')]
    #[When('I try to open the summary checkout step')]
    public function IAmAtTheSummaryCheckoutStep(): void
    {
        $this->summaryPage->tryToOpen();
    }

    #[When('I should be on the summary checkout step')]
    public function IShouldBeOnTheSummaryCheckoutStep(): void
    {
        $this->summaryPage->verify();
    }

    #[When('I accept the checkout terms of service')]
    public function IAcceptTheTermsOfService(): void
    {
        $this->summaryPage->acceptTermsOfService();
    }

    #[When('I decline the checkout terms of service')]
    public function IDeclineTheTermsOfService(): void
    {
        $this->summaryPage->declineTermsOfService();
    }

    #[When('I submit the order')]
    public function ISubmitTheOrder(): void
    {
        $this->summaryPage->submitOrder();
    }

    #[When('I submit the quote')]
    public function ISubmitTheQuote(): void
    {
        $this->summaryPage->submitQuote();
    }

    #[When('I should be on the thank you page')]
    public function IShouldBeOnTheThankYouPage(): void
    {
        $this->thankYouPage->verify(['token' => $this->thankYouPage->getToken()]);
    }

    #[When('The order total should be :total')]
    public function theOrderTotalShouldBe(string $orderTotal): void
    {
        Assert::same($this->thankYouPage->getOrderTotal(), $orderTotal);
    }

    #[When('I re-capture payment for same order')]
    public function IRecapturePaymentForSameOrder(): void
    {
        $this->thankYouPage->recapturePaymentForThisOrder();
    }

    #[Given('I specify the guest checkout firstname :firstname')]
    public function iSpecifyTheGuestCheckoutFirstname(?string $firstname = null): void
    {
        $this->customerPage->specifyGuestFirstname($firstname);
    }

    #[Given('I specify the guest checkout lastname :lastname')]
    public function iSpecifyTheGuestCheckoutLastname(?string $lastname = null): void
    {
        $this->customerPage->specifyGuestLastname($lastname);
    }

    #[Given('I specify the guest checkout email address :email')]
    public function iSpecifyTheGuestCheckoutEmail(?string $email = null): void
    {
        $this->customerPage->specifyGuestEmail($email);
        $this->customerPage->specifyGuestEmailRepeat($email);
    }

    #[Given('I specify the guest checkout address firstname :firstname')]
    public function iSpecifyTheGuestCheckoutAddressFirstname(?string $firstname = null): void
    {
        $this->customerPage->specifyGuestAddressFirstname($firstname);
    }

    #[Given('I specify the guest checkout address lastname :lastname')]
    public function iSpecifyTheGuestCheckoutAddressLastname(?string $lastname = null): void
    {
        $this->customerPage->specifyGuestAddressLastname($lastname);
    }

    #[Given('I specify the guest checkout address street :street')]
    public function iSpecifyTheGuestCheckoutAddressStreet(?string $street = null): void
    {
        $this->customerPage->specifyGuestAddressStreet($street);
    }

    #[Given('I specify the guest checkout address number :number')]
    public function iSpecifyTheGuestCheckoutAddressNumber(?string $number = null): void
    {
        $this->customerPage->specifyGuestAddressNumber($number);
    }

    #[Given('I specify the guest checkout address postcode :postcode')]
    public function iSpecifyTheGuestCheckoutAddressPostcode(?string $postcode = null): void
    {
        $this->customerPage->specifyGuestAddressPostcode($postcode);
    }

    #[Given('I specify the guest checkout address city :city')]
    public function iSpecifyTheGuestCheckoutAddressCity(?string $city = null): void
    {
        $this->customerPage->specifyGuestAddressCity($city);
    }

    #[Given('I specify the guest checkout address phone number :number')]
    public function iSpecifyTheGuestCheckoutAddressPhoneNumber(?string $number = null): void
    {
        $this->customerPage->specifyGuestAddressPhoneNumber($number);
    }

    #[Given('/^I specify the guest checkout address (country "[^"]+")$/')]
    public function iSpecifyTheAddressCountry(?CountryInterface $country = null): void
    {
        $this->customerPage->specifyGuestAddressCountry($country ? $country->getId() : null);
    }

    #[Given('I accept the guest checkout terms of service')]
    public function iAcceptTheGuestCheckoutTermsOfService(): void
    {
        $this->customerPage->acceptTermsOfService();
    }

    #[When('I submit the guest checkout')]
    public function iSubmitTheGuestCheckout(): void
    {
        $this->customerPage->submitGuestCheckout();
    }
}
