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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for the fields of the CoreShop Studio forms. Fields are addressed by their form field
 * name, see {@see FormElementInterface} for nested fields and collection rows.
 */
final class FormContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    public function __construct(
        private FormElementInterface $form,
    ) {
    }

    #[When('/^I set the ("[^"]+") field to ("[^"]*")$/')]
    public function iSetTheField(string $field, string $value): void
    {
        $field = $this->unquote($field);
        $value = $this->unquote($value);

        $this->form->setValue($field, $value);
    }

    /**
     * Picks data objects by their full path ("/john-example.com", or several separated by ", ") in
     * the element selector of Studio that is open, e.g. after "Create Order" in the main navigation.
     */
    #[When('/^I pick ("[^"]+") in the element selector$/')]
    public function iPickInTheElementSelector(string $paths): void
    {
        $this->form->pickElements(array_map('trim', explode(',', $this->unquote($paths))));
    }

    #[When('/^I clear the ("[^"]+") field$/')]
    public function iClearTheField(string $field): void
    {
        $field = $this->unquote($field);

        $this->form->setValue($field, '');
    }

    #[When('/^I switch (on|off) the ("[^"]+") field$/')]
    public function iSwitchTheField(string $state, string $field): void
    {
        $field = $this->unquote($field);

        $this->form->switchTo($field, 'on' === $state);
    }

    #[When('/^I select ("[^"]+") in the ("[^"]+") field$/')]
    public function iSelectInTheField(string $option, string $field): void
    {
        $option = $this->unquote($option);
        $field = $this->unquote($field);

        $this->form->select($field, $option);
    }

    #[When('/^I deselect ("[^"]+") in the ("[^"]+") field$/')]
    public function iDeselectInTheField(string $option, string $field): void
    {
        $option = $this->unquote($option);
        $field = $this->unquote($field);

        $this->form->deselect($field, $option);
    }

    #[When('/^I add the tag ("[^"]+") to the ("[^"]+") field$/')]
    public function iAddTheTagToTheField(string $tag, string $field): void
    {
        $tag = $this->unquote($tag);
        $field = $this->unquote($field);

        $this->form->addTag($field, $tag);
    }

    #[When('/^I add a row to the ("[^"]+") field$/')]
    public function iAddARowToTheField(string $field): void
    {
        $field = $this->unquote($field);

        $this->form->addRow($field);
    }

    #[When('/^I remove row (\d+) from the ("[^"]+") field$/')]
    public function iRemoveARowFromTheField(string $row, string $field): void
    {
        $field = $this->unquote($field);

        $this->form->removeRow($field, (int) $row);
    }

    #[Then('/^the ("[^"]+") field should be ("[^"]*")$/')]
    public function theFieldShouldBe(string $field, string $value): void
    {
        $this->assertValue($this->unquote($field), $this->unquote($value));
    }

    #[Then('/^the ("[^"]+") field should be empty$/')]
    public function theFieldShouldBeEmpty(string $field): void
    {
        $this->assertValue($this->unquote($field), '');
    }

    #[Then('/^the ("[^"]+") field should be switched (on|off)$/')]
    public function theFieldShouldBeSwitched(string $field, string $state): void
    {
        $this->assertValue($this->unquote($field), $state);
    }

    #[Then('/^the ("[^"]+") field should have (\d+) rows?$/')]
    public function theFieldShouldHaveRows(string $field, string $rows): void
    {
        $field = $this->unquote($field);

        $actual = $this->waitFor(
            fn (): int => $this->form->countRows($field),
            static fn (int $actual): bool => (int) $rows === $actual,
        );

        Assert::same($actual, (int) $rows, sprintf('The field "%s" should have %d rows, it has %d.', $field, (int) $rows, $actual));
    }

    #[Then('/^the ("[^"]+") field should offer ("[^"]+")$/')]
    public function theFieldShouldOffer(string $field, string $option): void
    {
        $field = $this->unquote($field);
        $option = $this->unquote($option);

        $options = $this->form->getOptions($field);

        Assert::inArray($option, $options, sprintf('The field "%s" does not offer "%s", it offers: "%s".', $field, $option, implode('", "', $options)));
    }

    /**
     * Compares the options of a select with a list, in any order: fails for an option that is
     * missing and for one that is not expected. For selects whose options come from tagged
     * services, so that a new service fails the scenario until it is added.
     */
    #[Then('/^the ("[^"]+") field should offer exactly ("[^"]*")$/')]
    public function theFieldShouldOfferExactly(string $field, string $options): void
    {
        $this->assertOfferedExactly(
            $this->unquote($field),
            array_values(array_filter(array_map('trim', explode(',', $this->unquote($options))), static fn (string $option): bool => '' !== $option)),
        );
    }

    /**
     * Like `should offer exactly "a, b"`, one option per row.
     */
    #[Then('/^the ("[^"]+") field should offer exactly:$/')]
    public function theFieldShouldOfferExactlyTheOptions(string $field, TableNode $table): void
    {
        $this->assertOfferedExactly(
            $this->unquote($field),
            array_map(static fn (array $row): string => (string) $row[0], $table->getRows()),
        );
    }

    /**
     * Fills in several fields at once with {@see FormElementInterface::fill()}, which detects the
     * widget: `on`/`off` for switches, labels for selects (", " between the options of a multiple
     * select), full paths for relations.
     */
    #[When('I fill in the form with:')]
    public function iFillInTheFormWith(TableNode $table): void
    {
        foreach ($table->getRowsHash() as $field => $value) {
            $this->form->fill((string) $field, (string) $value);
        }
    }

    /**
     * The table lists fields and the values they should show.
     */
    #[Then('the form should show:')]
    public function theFormShouldShow(TableNode $table): void
    {
        foreach ($table->getRowsHash() as $field => $expected) {
            $this->assertValue((string) $field, (string) $expected);
        }
    }

    #[Then('/^the ("[^"]+") field should not offer ("[^"]+")$/')]
    public function theFieldShouldNotOffer(string $field, string $option): void
    {
        $field = $this->unquote($field);
        $option = $this->unquote($option);

        Assert::false(
            in_array($option, $this->form->getOptions($field), true),
            sprintf('The field "%s" offers "%s".', $field, $option),
        );
    }

    #[Then('/^the ("[^"]+") field should show the error ("[^"]+")$/')]
    public function theFieldShouldShowTheError(string $field, string $message): void
    {
        $field = $this->unquote($field);
        $message = $this->unquote($message);

        $errors = $this->waitFor(
            fn (): array => $this->form->getFieldErrors($field),
            static fn (array $errors): bool => in_array($message, $errors, true),
        );

        Assert::inArray($message, $errors, sprintf('The field "%s" does not show the error "%s", it shows: "%s".', $field, $message, implode('", "', $errors)));
    }

    #[Then('/^the ("[^"]+") field should be read-only$/')]
    public function theFieldShouldBeReadOnly(string $field): void
    {
        $field = $this->unquote($field);

        Assert::true($this->form->isDisabled($field), sprintf('The field "%s" can be edited.', $field));
    }

    /**
     * The label Studio shows for a field, in the language of the user: a field must never show
     * its name or a translation key.
     */
    #[Then('/^the ("[^"]+") field should be labelled ("[^"]+")$/')]
    public function theFieldShouldBeLabelled(string $field, string $expected): void
    {
        $field = $this->unquote($field);
        $expected = $this->unquote($expected);
        $label = $this->waitFor(
            fn (): string => $this->form->getLabel($field),
            static fn (string $label): bool => $label === $expected,
        );

        Assert::same($label, $expected, sprintf('The field "%s" should be labelled "%s", it is labelled "%s".', $field, $expected, $label));
    }

    #[Then('/^there should be a ("[^"]+") field$/')]
    public function thereShouldBeAField(string $field): void
    {
        $field = $this->unquote($field);

        // Looking at the value waits for the field to show up.
        $this->form->getValue($field);
    }

    /**
     * The field is gone (a field that disappears after a change of another one, e.g. a factory
     * switch, is waited for). Before the form has loaded it has no field either: assert something
     * the loaded form shows first (`there should be a "…" field`, a value).
     */
    #[Then('/^there should be no ("[^"]+") field$/')]
    public function thereShouldBeNoField(string $field): void
    {
        $field = $this->unquote($field);

        Assert::false(
            $this->waitFor(fn (): bool => $this->form->hasField($field), static fn (bool $has): bool => !$has),
            sprintf('There is a field "%s".', $field),
        );
    }

    #[When('/^I open the ("[^"]+") section of the form$/')]
    public function iOpenTheSectionOfTheForm(string $section): void
    {
        $this->form->openSection($this->unquote($section));
    }

    #[When('/^I open the ("[^"]+") tab of the form$/')]
    public function iOpenTheTabOfTheForm(string $tab): void
    {
        $this->form->openTab($this->unquote($tab));
    }

    #[Then('/^the ("[^"]+") tab of the form should be open$/')]
    public function theTabOfTheFormShouldBeOpen(string $tab): void
    {
        $tab = $this->unquote($tab);

        Assert::true($this->form->isTabOpen($tab), sprintf('The tab "%s" is not open.', $tab));
    }

    #[Then('/^the ("[^"]+") tab of the form should be (enabled|disabled)$/')]
    public function theTabOfTheFormShouldBe(string $tab, string $state): void
    {
        $tab = $this->unquote($tab);

        $disabled = $this->waitFor(
            fn (): bool => $this->form->isTabDisabled($tab),
            static fn (bool $disabled): bool => ('disabled' === $state) === $disabled,
        );

        Assert::same($disabled, 'disabled' === $state, sprintf('The tab "%s" should be %s.', $tab, $state));
    }

    /**
     * @param list<string> $expected
     */
    private function assertOfferedExactly(string $field, array $expected): void
    {
        // Options that come from the server show up a moment after the select.
        $offered = $this->waitFor(
            fn (): array => $this->form->getOptions($field),
            static fn (array $offered): bool => [] === array_diff($expected, $offered) && [] === array_diff($offered, $expected),
        );

        $missing = array_values(array_diff($expected, $offered));
        $unexpected = array_values(array_diff($offered, $expected));

        Assert::true([] === $missing && [] === $unexpected, sprintf(
            'The field "%s" does not offer the expected options. Not offered: "%s". Offered, but not expected: "%s".',
            $field,
            implode('", "', $missing),
            implode('", "', $unexpected),
        ));
    }

    private function assertValue(string $field, string $expected): void
    {
        Assert::true(
            $this->form->waitForValue($field, $expected),
            sprintf('The field "%s" should be "%s", but it is "%s".', $field, $expected, $this->form->getValue($field)),
        );
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FormContext::class, 'CoreShop\Behat\Context\Ui\Studio\FormContext');
