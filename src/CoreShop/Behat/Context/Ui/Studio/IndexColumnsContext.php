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
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\IndexColumnsElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use CoreShop\Bundle\TestBundle\Service\ClassStorageInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for the columns of the opened index ("Fields" tab). Fields of the class are addressed as
 * `section > field` (`fields > sku`, `localizedfields > name`, `Attribute > val`), columns by
 * their name. Object bricks and field collections created by the fixtures of the scenario
 * (`there is a pimcore brick "Attribute"`) are sections named after them, the name the fixture
 * gave them; the column dialog is a form, its fields are set with the form steps or the tables
 * of the steps below (see {@see IndexColumnsElementInterface}).
 */
final class IndexColumnsContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    private ?bool $applied = null;

    /**
     * @var list<string>
     */
    private array $errors = [];

    public function __construct(
        private IndexColumnsElementInterface $columns,
        private FormElementInterface $form,
        private ClassStorageInterface $classStorage,
    ) {
    }

    #[When('I open the fields of the opened index')]
    public function iOpenTheFieldsOfTheOpenedIndex(): void
    {
        $this->columns->open();
    }

    /**
     * Opens the column dialog for a field of the class; the dialog stays open.
     */
    #[When('/^I add the class field ("[^"]+") to the index columns$/')]
    public function iAddTheClassField(string $field): void
    {
        $this->columns->addClassField($this->resolveClassField($this->unquote($field)));
    }

    /**
     * Adds a column in one go: opens the column dialog for the field, fills in the fields of the
     * table (see {@see FormElementInterface::fill()}) and applies it.
     */
    #[When('/^I add the class field ("[^"]+") as an index column with:$/')]
    public function iAddTheClassFieldAsAColumnWith(string $field, TableNode $table): void
    {
        $this->columns->addClassField($this->resolveClassField($this->unquote($field)));
        $this->fillDialog($table);
        $this->applyDialog(true);
    }

    /**
     * Adds every field of the table as a column: columns `field` (`section > field`), `name`,
     * `columnType` and the optional `settings` (`field = value; field = value`, the other fields
     * of the dialog, e.g. `getter = brick; getterConfig.brickField = attributes`).
     */
    #[When('I add these index columns:')]
    public function iAddTheseIndexColumns(TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $this->columns->addClassField($this->resolveClassField((string) $row['field']));

            $dialog = $this->columns->getColumnDialog();
            $this->form->fill('name', (string) $row['name'], $dialog);

            foreach ($this->parseSettings((string) ($row['settings'] ?? '')) as $field => $value) {
                $this->form->fill($field, $value, $this->columns->getColumnDialog());
            }

            $this->form->fill('columnType', (string) $row['columnType'], $this->columns->getColumnDialog());

            $this->applyDialog(true);
        }
    }

    #[When('/^I open the index column ("[^"]+")$/')]
    public function iOpenTheIndexColumn(string $name): void
    {
        $this->columns->openColumn($this->unquote($name));
    }

    #[When('/^I change the index column ("[^"]+") to:$/')]
    public function iChangeTheIndexColumnTo(string $name, TableNode $table): void
    {
        $this->columns->openColumn($this->unquote($name));
        $this->fillDialog($table);
        $this->applyDialog(true);
    }

    #[When('/^I remove the index column ("[^"]+")$/')]
    public function iRemoveTheIndexColumn(string $name): void
    {
        $this->columns->removeColumn($this->unquote($name));
    }

    #[When('I apply the column dialog')]
    public function iApplyTheColumnDialog(): void
    {
        $this->applyDialog(true);
    }

    #[When('I try to apply the column dialog')]
    public function iTryToApplyTheColumnDialog(): void
    {
        $this->applyDialog(false);
    }

    #[When('I close the column dialog')]
    public function iCloseTheColumnDialog(): void
    {
        $this->columns->closeColumnDialog();
    }

    #[Then('the column dialog should not have been applied')]
    public function theColumnDialogShouldNotHaveBeenApplied(): void
    {
        Assert::false($this->applied, 'The column dialog has been applied.');
        Assert::true($this->columns->isColumnDialogOpen(), 'The column dialog is not open any more.');
    }

    /**
     * The message can be written in single quotes when it contains double quotes.
     */
    #[Then('/^the column dialog should show the error ("[^"]+"|\'[^\']+\')$/')]
    public function theColumnDialogShouldShowTheError(string $message): void
    {
        $message = str_starts_with($message, "'") ? substr($message, 1, -1) : $this->unquote($message);

        Assert::inArray($message, $this->errors, sprintf('The column dialog did not show the error "%s", it showed: "%s".', $message, implode('", "', $this->errors)));
    }

    #[Then('/^the opened index should have the columns ("[^"]*")$/')]
    public function theOpenedIndexShouldHaveTheColumns(string $names): void
    {
        $expected = $this->splitList($this->unquote($names));
        $actual = $this->waitFor(fn (): array => $this->columns->getColumns(), static fn (array $actual): bool => $expected === $actual);

        Assert::same($actual, $expected, sprintf('The opened index should have the columns "%s", it has "%s".', implode(', ', $expected), implode(', ', $actual)));
    }

    #[Then('the opened index should have no columns')]
    public function theOpenedIndexShouldHaveNoColumns(): void
    {
        $this->theOpenedIndexShouldHaveTheColumns('""');
    }

    /**
     * Columns `name` and `columnType`, in the order of the list.
     */
    #[Then('the opened index should have these columns:')]
    public function theOpenedIndexShouldHaveTheseColumns(TableNode $table): void
    {
        $expected = [];

        foreach ($table->getColumnsHash() as $row) {
            $expected[(string) $row['name']] = (string) $row['columnType'];
        }

        $actual = $this->waitFor(fn (): array => $this->columns->getColumnTypes(), static fn (array $actual): bool => $expected === $actual);

        Assert::same($actual, $expected, sprintf(
            'The opened index should have the columns "%s", it has "%s".',
            $this->describeColumns($expected),
            $this->describeColumns($actual),
        ));
    }

    /**
     * Opens the column dialog, compares the fields of the table with what it shows and closes it
     * again without changes.
     */
    #[Then('/^the index column ("[^"]+") should be configured with:$/')]
    public function theIndexColumnShouldBeConfiguredWith(string $name, TableNode $table): void
    {
        $name = $this->unquote($name);

        $this->columns->openColumn($name);

        try {
            foreach ($table->getRowsHash() as $field => $expected) {
                $dialog = $this->columns->getColumnDialog();

                Assert::true(
                    $this->form->waitForValue((string) $field, (string) $expected, $dialog),
                    sprintf('The field "%s" of the column "%s" should be "%s", but it is "%s".', $field, $name, $expected, $this->form->getValue((string) $field, $dialog)),
                );
            }
        } finally {
            $this->columns->closeColumnDialog();
        }
    }

    /**
     * The table lists a section per row (column `section`) and its fields (column `fields`,
     * separated by ", ", in the order of the tree). Fails for a section or a field that is missing
     * and for one the table does not list.
     */
    #[Then('the class tree of the opened index should offer exactly:')]
    public function theClassTreeShouldOfferExactly(TableNode $table): void
    {
        $expected = [];

        foreach ($table->getColumnsHash() as $row) {
            $expected[$this->resolveSection((string) $row['section'])] = $this->splitList((string) $row['fields']);
        }

        $actual = $this->columns->getClassFields();

        Assert::same($actual, $expected, sprintf(
            'The class tree should offer "%s", it offers "%s".',
            $this->describeSections($expected),
            $this->describeSections($actual),
        ));
    }

    #[Then('/^the fields of the opened index should say ("[^"]+")$/')]
    public function theFieldsOfTheOpenedIndexShouldSay(string $message): void
    {
        $message = $this->unquote($message);

        Assert::same($this->columns->getHint(), $message);
    }

    /**
     * `IndexBrick > color` becomes `BehatIndexBrick6b0a… > color` for a brick of the scenario.
     */
    private function resolveClassField(string $field): string
    {
        $parts = array_map('trim', explode('>', $field, 2));

        if (2 !== count($parts)) {
            return $field;
        }

        return sprintf('%s > %s', $this->resolveSection($parts[0]), $parts[1]);
    }

    private function resolveSection(string $section): string
    {
        return $this->classStorage->has($section) ? $this->classStorage->get($section) : $section;
    }

    private function fillDialog(TableNode $table): void
    {
        foreach ($table->getRowsHash() as $field => $value) {
            $this->form->fill((string) $field, (string) $value, $this->columns->getColumnDialog());
        }
    }

    private function applyDialog(bool $mustApply): void
    {
        $this->applied = $this->columns->applyColumnDialog();
        $this->errors = $this->applied ? [] : $this->columns->getColumnDialogErrors();

        if ($mustApply && !$this->applied) {
            throw new \RuntimeException(sprintf('The column dialog did not take the column: "%s".', implode('", "', $this->errors)));
        }
    }

    /**
     * @return array<string, string>
     */
    private function parseSettings(string $settings): array
    {
        $fields = [];

        foreach (explode(';', $settings) as $assignment) {
            if ('' === trim($assignment)) {
                continue;
            }

            [$field, $value] = array_map('trim', explode('=', $assignment, 2)) + [1 => ''];
            $fields[$field] = $value;
        }

        return $fields;
    }

    /**
     * @return list<string>
     */
    private function splitList(string $list): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $list)), static fn (string $item): bool => '' !== $item));
    }

    /**
     * @param array<string, string> $columns
     */
    private function describeColumns(array $columns): string
    {
        return implode(', ', array_map(static fn (string $name, string $type): string => sprintf('%s (%s)', $name, $type), array_keys($columns), $columns));
    }

    /**
     * @param array<string, list<string>> $sections
     */
    private function describeSections(array $sections): string
    {
        return implode('; ', array_map(static fn (string $section, array $fields): string => sprintf('%s > %s', $section, implode(', ', $fields)), array_keys($sections), $sections));
    }
}
