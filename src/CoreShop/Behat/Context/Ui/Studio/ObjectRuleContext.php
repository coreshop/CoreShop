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
use Behat\Hook\BeforeScenario;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\ObjectRulesElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Studio\RuleEditorElementInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for the price rules a product carries in a field of its own (product specific price
 * rules, quantity price rules) in the data object editor.
 *
 * Opening or adding a rule makes it "the opened rule": the steps of {@see RuleEditorContext}
 * (conditions and actions) and of {@see FormContext} (the fields of the rule) work on it from
 * then on.
 */
final class ObjectRuleContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    public function __construct(
        private ObjectRulesElementInterface $objectRules,
        private RuleEditorElementInterface $ruleEditor,
    ) {
    }

    #[BeforeScenario]
    public function forgetTheOpenedRule(): void
    {
        $this->ruleEditor->useRoot(null);
    }

    #[When('/^I add the price rule ("[^"]+") to the object field ("[^"]+")$/')]
    public function iAddThePriceRule(string $name, string $field): void
    {
        $field = $this->unquote($field);

        $this->objectRules->addRule($field, $this->unquote($name));
        $this->useRulesOf($field);
    }

    #[When('/^I open the price rule ("[^"]+") of the object field ("[^"]+")$/')]
    public function iOpenThePriceRule(string $name, string $field): void
    {
        $field = $this->unquote($field);

        $this->objectRules->openRule($field, $this->unquote($name));
        $this->useRulesOf($field);
    }

    #[When('/^I delete the price rule ("[^"]+") of the object field ("[^"]+")$/')]
    public function iDeleteThePriceRule(string $name, string $field): void
    {
        $this->objectRules->deleteRule($this->unquote($field), $this->unquote($name));
    }

    #[When('/^I switch the editing language of the object field ("[^"]+") to "([A-Za-z_]+)"$/')]
    public function iSwitchTheEditingLanguageOfTheObjectField(string $field, string $locale): void
    {
        $this->objectRules->switchLocale($this->unquote($field), $locale);
    }

    #[Then('/^the object field ("[^"]+") should list the price rules ("[^"]+")$/')]
    public function theObjectFieldShouldListThePriceRules(string $field, string $names): void
    {
        $this->assertRules($this->unquote($field), array_map('trim', explode(',', $this->unquote($names))));
    }

    #[Then('/^the object field ("[^"]+") should list no price rules$/')]
    public function theObjectFieldShouldListNoPriceRules(string $field): void
    {
        $this->assertRules($this->unquote($field), []);
    }

    #[Then('/^it should not be possible to add a price rule without a name to the object field ("[^"]+")$/')]
    public function itShouldNotBePossibleToAddAPriceRuleWithoutAName(string $field): void
    {
        $field = $this->unquote($field);

        Assert::false($this->objectRules->canAddRule($field, ''), sprintf('A price rule without a name can be added to the object field "%s".', $field));
    }

    #[Then('/^the price rule ("[^"]+") of the object field ("[^"]+") should be shown as (active|inactive)$/')]
    public function thePriceRuleShouldBeShownAs(string $name, string $field, string $state): void
    {
        $name = $this->unquote($name);
        $field = $this->unquote($field);

        $active = $this->waitFor(
            fn (): bool => $this->objectRules->isRuleActive($field, $name),
            static fn (bool $active): bool => ('active' === $state) === $active,
        );

        Assert::same($active, 'active' === $state, sprintf('The price rule "%s" of the object field "%s" should be shown as %s.', $name, $field, $state));
    }

    /**
     * @param list<string> $expected
     */
    private function assertRules(string $field, array $expected): void
    {
        $actual = $this->waitFor(
            fn (): array => $this->objectRules->getRuleNames($field),
            static fn (array $actual): bool => $expected === $actual,
        );

        Assert::same($actual, $expected, sprintf('The object field "%s" should list the price rules "%s", it lists "%s".', $field, implode(', ', $expected), implode(', ', $actual)));
    }

    private function useRulesOf(string $field): void
    {
        $this->ruleEditor->useRoot(fn () => $this->objectRules->getOpenRule($field));
    }
}
