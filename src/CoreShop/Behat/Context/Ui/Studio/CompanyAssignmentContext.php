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

namespace CoreShop\Behat\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\CompanyAssignmentElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Webmozart\Assert\Assert;

/**
 * Steps for the panels that assign a customer to a company. The panels are opened through the
 * main navigation and the element selector (`I pick "/john-example.com" in the element
 * selector`), their fields are set with the steps of {@see FormContext}.
 */
final class CompanyAssignmentContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    /**
     * @var list<string>
     */
    private array $messages = [];

    public function __construct(
        private CompanyAssignmentElementInterface $assignment,
    ) {
    }

    #[Then('/^the company assignment should be ready$/')]
    public function theCompanyAssignmentShouldBeReady(): void
    {
        Assert::same($this->assignment->getStep(), 'form', 'The company assignment does not show its form.');
    }

    #[When('/^I submit the company assignment$/')]
    public function iSubmitTheCompanyAssignment(): void
    {
        $this->messages = $this->assignment->submit();
    }

    #[Then('/^the company assignment should have succeeded$/')]
    public function theCompanyAssignmentShouldHaveSucceeded(): void
    {
        Assert::same(
            $this->assignment->getStep(),
            'success',
            sprintf('The company assignment did not succeed, Studio says: "%s".', implode('", "', $this->messages)),
        );
    }

    #[Then('/^the company assignment should have been refused with ("[^"]+")$/')]
    public function theCompanyAssignmentShouldHaveBeenRefused(string $message): void
    {
        $message = $this->unquote($message);

        Assert::notSame($this->assignment->getStep(), 'success', 'The company assignment succeeded.');
        Assert::true(
            [] !== array_filter($this->messages, static fn (string $shown): bool => str_contains($shown, $message)),
            sprintf('Studio did not say "%s", it said: "%s".', $message, implode('", "', $this->messages)),
        );
    }

    #[Then('/^the company assignment should say that the customer cannot be assigned$/')]
    public function theCompanyAssignmentShouldSayTheCustomerCannotBeAssigned(): void
    {
        $step = $this->waitFor(fn (): string => $this->assignment->getStep(), static fn (string $step): bool => 'error' === $step);

        Assert::same($step, 'error', 'The company assignment does not say that the customer cannot be assigned.');
    }

    #[Then('/^the company assignment should warn about the possible duplicates ("[^"]+")$/')]
    public function theCompanyAssignmentShouldWarnAboutDuplicates(string $names): void
    {
        $expected = array_map('trim', explode(',', $this->unquote($names)));
        $duplicates = $this->waitFor(fn (): array => $this->assignment->getPossibleDuplicates(), static fn (array $duplicates): bool => $duplicates === $expected);

        Assert::same($duplicates, $expected, sprintf('The company assignment warns about "%s".', implode(', ', $duplicates)));
    }
}
