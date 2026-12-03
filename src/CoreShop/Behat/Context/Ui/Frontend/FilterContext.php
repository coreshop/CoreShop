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
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Gherkin\Node\FeatureNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Frontend\FilterElementInterface;
use CoreShop\Behat\Page\Frontend\CategoryPageInterface;
use CoreShop\Bundle\TestBundle\Context\NumberValueTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Frontend\FeatureExamplesTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Registry\TypeRegistryInterface;
use Webmozart\Assert\Assert;

/**
 * The product filter of a category page. Conditions are addressed by their field name (or the
 * label of a nested condition), options by label or value (see {@see FilterElementInterface}).
 */
final class FilterContext implements Context
{
    use StepArgumentTrait;
    use FeatureExamplesTrait;
    use NumberValueTrait;

    private ?FeatureNode $feature = null;

    public function __construct(
        private CategoryPageInterface $categoryPage,
        private FilterElementInterface $filter,
        private TypeRegistryInterface $types,
    ) {
    }

    #[BeforeScenario]
    public function rememberFeature(BeforeScenarioScope $scope): void
    {
        $this->feature = $scope->getFeature();
    }

    #[Then('/^I should see a filter with label "([^"]+)"$/')]
    public function iShouldSeeFilter(string $label): void
    {
        Assert::same(strtolower($this->categoryPage->getFilterLabel()), strtolower($label));
    }

    #[Then('/^I select filter option "([^"]+)"$/')]
    public function iSelectOption(string $label): void
    {
        $this->categoryPage->iSelectFilterOption($label);
        $this->categoryPage->clickFilterSubmit();
    }

    #[Then('/^I type in search field "([^"]+)"$/')]
    public function iTypeinSearchField(string $query): void
    {
        $this->categoryPage->setSearchField($query);
        $this->categoryPage->clickFilterSubmit();
    }

    /**
     * Table `| condition | type |`: every condition of the filter (inner ones of nested conditions
     * included) in the order shown.
     */
    #[Then('/^the filter should show the conditions:$/')]
    public function theFilterShouldShowTheConditions(TableNode $table): void
    {
        Assert::same($this->filter->getConditions(), array_map(
            static fn (array $row): array => ['condition' => $row['condition'], 'type' => $row['type']],
            $table->getColumnsHash(),
        ));
    }

    /**
     * A condition and the template it is rendered with (`select` also for
     * `select_from_multiselect`, `multiselect` also for `multiselect_from_multiselect`).
     */
    #[Then('/^the filter should show the condition ("[^"]+") as ("[^"]+")$/')]
    public function theFilterShouldShowTheConditionAs(string $condition, string $type): void
    {
        $shown = array_values(array_filter(
            $this->filter->getConditions(),
            fn (array $entry): bool => $entry['condition'] === $this->unquote($condition),
        ));

        Assert::same(array_column($shown, 'type'), [$this->unquote($type)], sprintf('The filter shows the conditions %s.', json_encode($this->filter->getConditions())));
    }

    #[Then('/^the storefront should show no filter$/')]
    public function theStorefrontShouldShowNoFilter(): void
    {
        Assert::false($this->filter->isShown(), 'The page shows a filter.');
    }

    /**
     * The options in any order; a range as `"10 - 40"`, a search offers `""`.
     */
    #[Then('/^the filter ("[^"]+") should offer ("[^"]*")$/')]
    public function theFilterShouldOffer(string $condition, string $options): void
    {
        $this->assertOptions($options, $this->filter->getOffered($this->unquote($condition)), sprintf('options of the filter %s', $condition));
    }

    #[Then('/^the filter ("[^"]+") should have ("[^"]*") chosen$/')]
    public function theFilterShouldHaveChosen(string $condition, string $options): void
    {
        $this->assertOptions($options, $this->filter->getChosen($this->unquote($condition)), sprintf('chosen options of the filter %s', $condition));
    }

    #[Then('/^the filter ("[^"]+") should have nothing chosen$/')]
    public function theFilterShouldHaveNothingChosen(string $condition): void
    {
        $this->assertOptions('""', $this->filter->getChosen($this->unquote($condition)), sprintf('chosen options of the filter %s', $condition));
    }

    /**
     * Options by label or value, comma separated; a range as `"15 - 35"`, a search: the text.
     * Does not apply the filter.
     */
    #[When('/^I choose ("[^"]+") in the filter ("[^"]+")$/')]
    public function iChooseInTheFilter(string $value, string $condition): void
    {
        $this->filter->choose($this->unquote($condition), $this->unquote($value));
    }

    #[When('/^I clear ("[^"]+") in the filter ("[^"]+")$/')]
    public function iClearInTheFilter(string $value, string $condition): void
    {
        $this->filter->clear($this->unquote($condition), $this->unquote($value));
    }

    #[When('/^I apply the filter$/')]
    public function iApplyTheFilter(): void
    {
        $this->filter->apply();
    }

    #[When('/^I filter the products by ("[^"]+") in the filter ("[^"]+")$/')]
    public function iFilterTheProductsBy(string $value, string $condition): void
    {
        $this->iChooseInTheFilter($value, $condition);
        $this->iApplyTheFilter();
    }

    /**
     * Compares the `kind` (`user`, `pre`) and `type` columns of the examples of the feature with
     * the condition types registered for user conditions and pre-conditions
     * (`coreshop.filter.user_condition_types`, `coreshop.filter.pre_condition_types`): the type registry
     * "filter condition" of the testing kit.
     */
    #[Then('/^every filter condition type should be covered by the examples of this feature$/')]
    public function everyFilterConditionTypeShouldBeCovered(): void
    {
        $problems = $this->types->findCoverageProblems('filter condition', $this->rowsOfTheExamples($this->feature?->getFile()));

        if ([] !== $problems) {
            throw new \RuntimeException(sprintf("The filter condition types and the examples do not match:\n%s", implode("\n", $problems)));
        }
    }

    /**
     * Parity of the workers: the examples of this feature (rows of every `Examples:` table, `@wip`
     * ones included) must be exactly those of the other feature, e.g. the OpenSearch feature lists
     * the same conditions with the same expectations as the MySQL one.
     */
    #[Then('/^the examples of this feature should be the same as those of ("[^"]+")$/')]
    public function theExamplesShouldBeTheSameAs(string $otherFeature): void
    {
        $file = $this->feature?->getFile();
        $other = \dirname((string) $file) . '/' . $this->unquote($otherFeature);

        $normalize = static function (array $rows): array {
            $rows = array_map(static fn (array $row): string => (string) json_encode($row), $rows);
            sort($rows);

            return $rows;
        };

        $mine = $normalize($this->rowsOfTheExamples($file));
        $theirs = $normalize($this->rowsOfTheExamples($other));

        $problems = [
            ...array_map(static fn (string $row): string => '- only in this feature: ' . $row, array_diff($mine, $theirs)),
            ...array_map(static fn (string $row): string => sprintf('- only in %s: %s', $otherFeature, $row), array_diff($theirs, $mine)),
        ];

        if ([] !== $problems) {
            throw new \RuntimeException(sprintf("The examples differ:\n%s", implode("\n", $problems)));
        }
    }

    /**
     * Numbers are compared by value (NumberValueTrait).
     *
     * @param list<string> $actual
     */
    private function assertOptions(string $expected, array $actual, string $what): void
    {
        $expected = $this->unquote($expected);
        $expected = '' === trim($expected) ? [] : array_map('trim', explode(',', $expected));
        $expected = array_map(self::normalizeNumbers(...), $expected);
        $actual = array_map(self::normalizeNumbers(...), $actual);
        sort($expected);
        sort($actual);

        if ($expected !== $actual) {
            throw new \RuntimeException(sprintf('Expected the %s "%s", got "%s".', $what, implode(', ', $expected), implode(', ', $actual)));
        }
    }
}
