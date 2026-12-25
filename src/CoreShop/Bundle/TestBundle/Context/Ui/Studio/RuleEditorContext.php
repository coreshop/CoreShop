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
use CoreShop\Bundle\TestBundle\Element\Studio\RuleEditorElementInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for the conditions and actions of a rule, whatever the rule engine. Types are addressed
 * by their identifier, entries by their position: `condition 2`, `action 1`,
 * `condition 1 of condition 3` (see {@see RuleEditorElementInterface}).
 */
final class RuleEditorContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    // An entry is captured as a whole ("condition 1 of action 2"), never as a bare "condition":
    // the argument transformations of the transform contexts would pick that up.
    private const ENTRY = '((?:pre-condition|condition|action) \d+(?: of (?:pre-condition|condition|action) \d+)*)';

    public function __construct(
        private RuleEditorElementInterface $ruleEditor,
        private FormElementInterface $form,
    ) {
    }

    #[When('/^I add the condition ("[^"]+")$/')]
    #[When('/^I add the condition ("[^"]+") to ' . self::ENTRY . '$/')]
    public function iAddTheCondition(string $type, ?string $parent = null): void
    {
        $this->ruleEditor->add(RuleEditorElementInterface::CONDITION, $this->unquote($type), $parent);
    }

    /**
     * The pre-conditions of a product filter, see {@see RuleEditorElementInterface::PRE_CONDITION}.
     */
    #[When('/^I add the pre-condition ("[^"]+")$/')]
    #[When('/^I add the pre-condition ("[^"]+") to ' . self::ENTRY . '$/')]
    public function iAddThePreCondition(string $type, ?string $parent = null): void
    {
        $this->ruleEditor->add(RuleEditorElementInterface::PRE_CONDITION, $this->unquote($type), $parent);
    }

    #[When('/^I add the action ("[^"]+")$/')]
    #[When('/^I add the action ("[^"]+") to ' . self::ENTRY . '$/')]
    public function iAddTheAction(string $type, ?string $parent = null): void
    {
        $this->ruleEditor->add(RuleEditorElementInterface::ACTION, $this->unquote($type), $parent);
    }

    /**
     * Builds up a rule with many entries at once, the way a user does: every type of the table
     * (column `type`) is added in turn, and the types that cannot be saved without some fields
     * get them right after being added (optional column `mandatory fields`, written as
     * `field = value; field = value`). The entries are numbered in the order of the table, after
     * the entries the rule has already.
     */
    #[When('I add these conditions:')]
    public function iAddTheseConditions(TableNode $table): void
    {
        $this->addEntries(RuleEditorElementInterface::CONDITION, $table, null);
    }

    #[When('I add these pre-conditions:')]
    public function iAddThesePreConditions(TableNode $table): void
    {
        $this->addEntries(RuleEditorElementInterface::PRE_CONDITION, $table, null);
    }

    #[When('/^I add these pre-conditions to ' . self::ENTRY . ':$/')]
    public function iAddThesePreConditionsTo(string $parent, TableNode $table): void
    {
        $this->addEntries(RuleEditorElementInterface::PRE_CONDITION, $table, $parent);
    }

    #[When('I add these actions:')]
    public function iAddTheseActions(TableNode $table): void
    {
        $this->addEntries(RuleEditorElementInterface::ACTION, $table, null);
    }

    #[When('/^I add these conditions to ' . self::ENTRY . ':$/')]
    public function iAddTheseConditionsTo(string $parent, TableNode $table): void
    {
        $this->addEntries(RuleEditorElementInterface::CONDITION, $table, $parent);
    }

    #[When('/^I add these actions to ' . self::ENTRY . ':$/')]
    public function iAddTheseActionsTo(string $parent, TableNode $table): void
    {
        $this->addEntries(RuleEditorElementInterface::ACTION, $table, $parent);
    }

    /**
     * Like "I add these conditions:", for both kinds at once: the column `kind` says `condition`
     * or `action` for each row.
     */
    #[When('I add these conditions and actions:')]
    public function iAddTheseConditionsAndActions(TableNode $table): void
    {
        foreach ($this->byKind($table) as $kind => $rows) {
            $this->addEntries($kind, $rows, null);
        }
    }

    #[When('/^I add these conditions and actions to ' . self::ENTRY . ':$/')]
    public function iAddTheseConditionsAndActionsTo(string $parent, TableNode $table): void
    {
        foreach ($this->byKind($table) as $kind => $rows) {
            $this->addEntries($kind, $rows, $parent);
        }
    }

    #[When('/^I remove ' . self::ENTRY . '$/')]
    public function iRemoveTheEntry(string $entry): void
    {
        $this->ruleEditor->remove($entry);
    }

    #[When('/^I move ' . self::ENTRY . ' (up|down)$/')]
    public function iMoveTheEntry(string $entry, string $direction): void
    {
        if ('up' === $direction) {
            $this->ruleEditor->moveUp($entry);

            return;
        }

        $this->ruleEditor->moveDown($entry);
    }

    /**
     * The table lists form field names and the values to set, see
     * {@see FormElementInterface::fill()}.
     */
    #[When('/^I configure ' . self::ENTRY . ' with:$/')]
    public function iConfigureTheEntryWith(string $entry, TableNode $table): void
    {
        foreach ($table->getRowsHash() as $field => $value) {
            $this->form->fill((string) $field, (string) $value, $this->ruleEditor->getEntry($entry));
        }
    }

    /**
     * The short form for scenario outlines: `I configure action 1 with "amount = 10; currency = EURO"`.
     */
    #[When('/^I configure ' . self::ENTRY . ' with ("[^"]+")$/')]
    public function iConfigureTheEntryWithFields(string $entry, string $fields): void
    {
        $this->configure($entry, $this->unquote($fields));
    }

    #[When('/^I open the ("[^"]+") tab of ' . self::ENTRY . '$/')]
    public function iOpenTheTabOfTheEntry(string $tab, string $entry): void
    {
        $this->form->openTab($this->unquote($tab), $this->ruleEditor->getEntry($entry));
    }

    #[When('/^I set the ("[^"]+") field of ' . self::ENTRY . ' to ("[^"]*")$/')]
    public function iSetTheFieldOfTheEntry(string $field, string $entry, string $value): void
    {
        $this->form->fill($this->unquote($field), $this->unquote($value), $this->ruleEditor->getEntry($entry));
    }

    #[Then('/^' . self::ENTRY . ' should be configured with:$/')]
    public function theEntryShouldBeConfiguredWith(string $entry, TableNode $table): void
    {
        foreach ($table->getRowsHash() as $field => $expected) {
            $this->assertFieldValue($entry, (string) $field, (string) $expected);
        }
    }

    /**
     * The name the editor shows for the type of an entry, in the language of the user.
     */
    #[Then('/^' . self::ENTRY . ' should be titled ("[^"]+")$/')]
    public function theEntryShouldBeTitled(string $entry, string $expected): void
    {
        $expected = $this->unquote($expected);
        $title = $this->waitFor(
            fn (): string => $this->ruleEditor->getTitle($entry),
            static fn (string $title): bool => $title === $expected,
        );

        Assert::same($title, $expected, sprintf('%s should be titled "%s", it is titled "%s".', ucfirst($entry), $expected, $title));
    }

    #[Then('/^the ("[^"]+") field of ' . self::ENTRY . ' should be ("[^"]*")$/')]
    public function theFieldOfTheEntryShouldBe(string $field, string $entry, string $expected): void
    {
        $this->assertFieldValue($entry, $this->unquote($field), $this->unquote($expected));
    }

    /**
     * The options of a select of an entry, in any order: fails for a missing and for an unexpected
     * one (options loaded from the server are waited for).
     */
    #[Then('/^the ("[^"]+") field of ' . self::ENTRY . ' should offer exactly ("[^"]*")$/')]
    public function theFieldOfTheEntryShouldOfferExactly(string $field, string $entry, string $options): void
    {
        $field = $this->unquote($field);
        $expected = $this->splitList($options);

        $offered = $this->waitFor(
            fn (): array => $this->form->getOptions($field, $this->ruleEditor->getEntry($entry)),
            static fn (array $offered): bool => [] === array_diff($expected, $offered) && [] === array_diff($offered, $expected),
        );

        Assert::true([] === array_diff($expected, $offered) && [] === array_diff($offered, $expected), sprintf(
            'The field "%s" of %s should offer "%s", it offers "%s".',
            $field,
            $entry,
            implode(', ', $expected),
            implode(', ', $offered),
        ));
    }

    #[Then('/^the opened rule should have the conditions ("[^"]+")$/')]
    #[Then('/^the opened filter should have the conditions ("[^"]+")$/')]
    public function theRuleShouldHaveTheConditions(string $types): void
    {
        $this->assertTypes(RuleEditorElementInterface::CONDITION, $this->splitList($types), null);
    }

    #[Then('/^' . self::ENTRY . ' should have the conditions ("[^"]+")$/')]
    public function theEntryShouldHaveTheConditions(string $parent, string $types): void
    {
        $this->assertTypes(RuleEditorElementInterface::CONDITION, $this->splitList($types), $parent);
    }

    #[Then('/^the opened rule should have the actions ("[^"]+")$/')]
    public function theRuleShouldHaveTheActions(string $types): void
    {
        $this->assertTypes(RuleEditorElementInterface::ACTION, $this->splitList($types), null);
    }

    #[Then('/^' . self::ENTRY . ' should have the actions ("[^"]+")$/')]
    public function theEntryShouldHaveTheActions(string $parent, string $types): void
    {
        $this->assertTypes(RuleEditorElementInterface::ACTION, $this->splitList($types), $parent);
    }

    /**
     * The table lists the types in the order of the entries (column `type`; further columns, such
     * as the `mandatory fields` of the table the entries were added with, are ignored). One
     * failure lists every type that is missing, every type that is not expected and every entry
     * that is not rendered properly.
     */
    #[Then('the opened rule should have these conditions:')]
    #[Then('the opened filter should have these conditions:')]
    public function theRuleShouldHaveTheseConditions(TableNode $table): void
    {
        $this->assertTypes(RuleEditorElementInterface::CONDITION, $this->typesOf($table), null);
    }

    #[Then('the opened rule should have these actions:')]
    public function theRuleShouldHaveTheseActions(TableNode $table): void
    {
        $this->assertTypes(RuleEditorElementInterface::ACTION, $this->typesOf($table), null);
    }

    #[Then('/^' . self::ENTRY . ' should have these conditions:$/')]
    public function theEntryShouldHaveTheseConditions(string $parent, TableNode $table): void
    {
        $this->assertTypes(RuleEditorElementInterface::CONDITION, $this->typesOf($table), $parent);
    }

    #[Then('/^' . self::ENTRY . ' should have these actions:$/')]
    public function theEntryShouldHaveTheseActions(string $parent, TableNode $table): void
    {
        $this->assertTypes(RuleEditorElementInterface::ACTION, $this->typesOf($table), $parent);
    }

    /**
     * Checks the conditions and the actions (column `kind`) in one go: one failure lists the
     * mismatches of both kinds.
     */
    #[Then('the opened rule should have these conditions and actions:')]
    public function theRuleShouldHaveTheseConditionsAndActions(TableNode $table): void
    {
        $this->assertTypesByKind($table, null);
    }

    #[Then('/^' . self::ENTRY . ' should have these conditions and actions:$/')]
    public function theEntryShouldHaveTheseConditionsAndActions(string $parent, TableNode $table): void
    {
        $this->assertTypesByKind($table, $parent);
    }

    #[Then('the opened rule should have no conditions')]
    #[Then('the opened filter should have no conditions')]
    #[Then('/^' . self::ENTRY . ' should have no conditions$/')]
    public function thereShouldBeNoConditions(?string $parent = null): void
    {
        $this->assertTypes(RuleEditorElementInterface::CONDITION, [], $parent);
    }

    #[Then('/^the opened filter should have the pre-conditions ("[^"]+")$/')]
    public function theFilterShouldHaveThePreConditions(string $types): void
    {
        $this->assertTypes(RuleEditorElementInterface::PRE_CONDITION, $this->splitList($types), null);
    }

    #[Then('the opened filter should have these pre-conditions:')]
    public function theFilterShouldHaveThesePreConditions(TableNode $table): void
    {
        $this->assertTypes(RuleEditorElementInterface::PRE_CONDITION, $this->typesOf($table), null);
    }

    #[Then('/^' . self::ENTRY . ' should have these pre-conditions:$/')]
    public function theEntryShouldHaveThesePreConditions(string $parent, TableNode $table): void
    {
        $this->assertTypes(RuleEditorElementInterface::PRE_CONDITION, $this->typesOf($table), $parent);
    }

    #[Then('the opened filter should have no pre-conditions')]
    public function theFilterShouldHaveNoPreConditions(): void
    {
        $this->assertTypes(RuleEditorElementInterface::PRE_CONDITION, [], null);
    }

    #[Then('the opened filter should offer exactly these pre-conditions:')]
    public function theFilterShouldOfferThePreConditions(TableNode $table): void
    {
        $this->assertOfferedTypes(RuleEditorElementInterface::PRE_CONDITION, $table, null);
    }

    #[Then('/^' . self::ENTRY . ' should offer exactly these pre-conditions:$/')]
    public function theEntryShouldOfferThePreConditions(string $parent, TableNode $table): void
    {
        $this->assertOfferedTypes(RuleEditorElementInterface::PRE_CONDITION, $table, $parent);
    }

    /**
     * Pre-conditions and user conditions of a filter (column `kind`: `pre-condition` or
     * `condition`) in one go: one failure lists the mismatches of both.
     */
    #[Then('the opened filter should have these pre-conditions and conditions:')]
    public function theFilterShouldHaveThesePreConditionsAndConditions(TableNode $table): void
    {
        $this->assertTypesByKind($table, null, [RuleEditorElementInterface::PRE_CONDITION, RuleEditorElementInterface::CONDITION]);
    }

    #[When('I add these pre-conditions and conditions:')]
    public function iAddThesePreConditionsAndConditions(TableNode $table): void
    {
        foreach ($this->byKind($table, [RuleEditorElementInterface::PRE_CONDITION, RuleEditorElementInterface::CONDITION]) as $kind => $rows) {
            $this->addEntries($kind, $rows, null);
        }
    }

    #[Then('the opened rule should have no actions')]
    #[Then('/^' . self::ENTRY . ' should have no actions$/')]
    public function thereShouldBeNoActions(?string $parent = null): void
    {
        $this->assertTypes(RuleEditorElementInterface::ACTION, [], $parent);
    }

    /**
     * The table lists every type the menu has to offer, one per row, in any order. The step
     * fails for a type that is missing and for one that is not expected: a new type has to be
     * added to the scenarios that cover the types.
     */
    #[Then('the opened rule should offer exactly these conditions:')]
    #[Then('the opened filter should offer exactly these conditions:')]
    public function theRuleShouldOfferTheConditions(TableNode $table): void
    {
        $this->assertOfferedTypes(RuleEditorElementInterface::CONDITION, $table, null);
    }

    #[Then('/^' . self::ENTRY . ' should offer exactly these conditions:$/')]
    public function theEntryShouldOfferTheConditions(string $parent, TableNode $table): void
    {
        $this->assertOfferedTypes(RuleEditorElementInterface::CONDITION, $table, $parent);
    }

    #[Then('the opened rule should offer exactly these actions:')]
    public function theRuleShouldOfferTheActions(TableNode $table): void
    {
        $this->assertOfferedTypes(RuleEditorElementInterface::ACTION, $table, null);
    }

    #[Then('/^' . self::ENTRY . ' should offer exactly these actions:$/')]
    public function theEntryShouldOfferTheActions(string $parent, TableNode $table): void
    {
        $this->assertOfferedTypes(RuleEditorElementInterface::ACTION, $table, $parent);
    }

    /**
     * @param list<string> $expected
     */
    private function assertTypes(string $kind, array $expected, ?string $parent): void
    {
        $mismatch = $this->typeMismatch($kind, $expected, $parent);

        if (null !== $mismatch) {
            throw new \RuntimeException($mismatch);
        }
    }

    /**
     * @param list<string> $expected
     */
    private function typeMismatch(string $kind, array $expected, ?string $parent): ?string
    {
        $actual = $this->waitFor(
            fn (): array => $this->ruleEditor->getTypes($kind, $parent),
            static fn (array $actual): bool => $expected === $actual,
        );

        $problems = $this->ruleEditor->getProblems($kind, $parent);

        if ($expected === $actual && [] === $problems) {
            return null;
        }

        return sprintf(
            'The %s does not have the expected %ss. Missing: "%s". Not expected: "%s". Not rendered properly: "%s". Expected in this order: "%s", it has: "%s".',
            $parent ?? 'opened rule',
            $kind,
            implode('", "', self::listDiff($expected, $actual)),
            implode('", "', self::listDiff($actual, $expected)),
            implode('", "', $problems),
            implode(', ', $expected),
            implode(', ', $actual),
        );
    }

    /**
     * The entries of the first list that the second one lacks, counting duplicates.
     *
     * @param list<string> $list
     * @param list<string> $other
     *
     * @return list<string>
     */
    private static function listDiff(array $list, array $other): array
    {
        $missing = [];

        foreach ($list as $entry) {
            $index = array_search($entry, $other, true);

            if (false === $index) {
                $missing[] = $entry;

                continue;
            }

            unset($other[$index]);
        }

        return $missing;
    }

    /**
     * @param TableNode|list<array<string, string>> $rows
     */
    private function addEntries(string $kind, TableNode|array $rows, ?string $parent): void
    {
        $position = count($this->ruleEditor->getTypes($kind, $parent));

        foreach ($rows instanceof TableNode ? $rows->getColumnsHash() : $rows as $row) {
            $this->ruleEditor->add($kind, (string) $row['type'], $parent);
            ++$position;

            $fields = trim((string) ($row['mandatory fields'] ?? ''));

            if ('' !== $fields) {
                $this->configure(sprintf('%s %d', $kind, $position) . (null !== $parent ? ' of ' . $parent : ''), $fields);
            }
        }
    }

    /**
     * @param string $fields `field = value; field = value`
     */
    private function configure(string $entry, string $fields): void
    {
        foreach (explode(';', $fields) as $assignment) {
            [$field, $value] = array_map('trim', explode('=', $assignment, 2)) + [1 => ''];

            $this->form->fill($field, $value, $this->ruleEditor->getEntry($entry));
        }
    }

    /**
     * The rows of a table with the column `kind`, in the order of the kinds (conditions first,
     * by default).
     *
     * @param list<string> $kinds
     *
     * @return array<string, list<array<string, string>>>
     */
    private function byKind(TableNode $table, array $kinds = [RuleEditorElementInterface::CONDITION, RuleEditorElementInterface::ACTION]): array
    {
        $rows = array_fill_keys($kinds, []);

        foreach ($table->getColumnsHash() as $row) {
            $kind = (string) $row['kind'];

            if (!isset($rows[$kind])) {
                throw new \InvalidArgumentException(sprintf('The kind of an entry is "%s", not "%s".', implode('" or "', $kinds), $kind));
            }

            $rows[$kind][] = $row;
        }

        return $rows;
    }

    /**
     * @param list<string> $kinds
     */
    private function assertTypesByKind(TableNode $table, ?string $parent, array $kinds = [RuleEditorElementInterface::CONDITION, RuleEditorElementInterface::ACTION]): void
    {
        $mismatches = [];

        foreach ($this->byKind($table, $kinds) as $kind => $rows) {
            $mismatch = $this->typeMismatch($kind, array_map(static fn (array $row): string => (string) $row['type'], $rows), $parent);

            if (null !== $mismatch) {
                $mismatches[] = $mismatch;
            }
        }

        if ([] !== $mismatches) {
            throw new \RuntimeException(implode(' ', $mismatches));
        }
    }

    /**
     * @return list<string>
     */
    private function typesOf(TableNode $table): array
    {
        return array_map(static fn (array $row): string => (string) $row['type'], $table->getColumnsHash());
    }

    private function assertOfferedTypes(string $kind, TableNode $table, ?string $parent): void
    {
        $expected = array_map(static fn (array $row): string => (string) $row[0], $table->getRows());
        $offered = $this->ruleEditor->getOfferedTypes($kind, $parent);

        $missing = array_values(array_diff($expected, $offered));
        $unexpected = array_values(array_diff($offered, $expected));

        Assert::true([] === $missing && [] === $unexpected, sprintf(
            'The %ss offered for the %s differ from the expected ones. Not offered: "%s". Offered, but not expected: "%s".',
            $kind,
            $parent ?? 'opened rule',
            implode(', ', $missing),
            implode(', ', $unexpected),
        ));
    }

    private function assertFieldValue(string $entry, string $field, string $expected): void
    {
        $scope = $this->ruleEditor->getEntry($entry);

        Assert::true(
            $this->form->waitForValue($field, $expected, $scope),
            sprintf('The field "%s" of %s should be "%s", but it is "%s".', $field, $entry, $expected, $this->form->getValue($field, $scope)),
        );
    }

    /**
     * @return list<string>
     */
    private function splitList(string $list): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->unquote($list))), static fn (string $item): bool => '' !== $item));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(RuleEditorContext::class, 'CoreShop\Behat\Context\Ui\Studio\RuleEditorContext');
