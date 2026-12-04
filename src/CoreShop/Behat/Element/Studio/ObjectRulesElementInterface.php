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

namespace CoreShop\Behat\Element\Studio;

use Behat\Mink\Element\NodeElement;

/**
 * The price rules a product carries in a field of its own: the product specific price rules
 * (`specificPriceRules`) and the quantity price rules (`quantityPriceRules`). Both fields show
 * one tab per rule, a button to add a rule and the form of the rule that is open.
 *
 * $field is the name of the object field, see {@see ObjectEditorElementInterface}. Rules are
 * addressed by their name.
 */
interface ObjectRulesElementInterface
{
    /**
     * Names of the rules of the field, in the order of their tabs.
     *
     * @return list<string>
     */
    public function getRuleNames(string $field): array;

    /**
     * Adds a rule through the "add" dialog and waits until its form is shown.
     */
    public function addRule(string $field, string $name): void;

    /**
     * Whether the "add" dialog can be confirmed with the given name.
     */
    public function canAddRule(string $field, string $name): bool;

    /**
     * Opens the tab of a rule and returns the element that holds its form: the root for
     * {@see RuleEditorElementInterface} and the scope for {@see FormElementInterface}.
     */
    public function openRule(string $field, string $name): NodeElement;

    /**
     * The form of the rule whose tab is open.
     */
    public function getOpenRule(string $field): NodeElement;

    /**
     * Closes the tab of a rule and confirms that the rule should be deleted.
     */
    public function deleteRule(string $field, string $name): void;

    /**
     * Whether the tab of a rule shows it as active (inactive rules are marked).
     */
    public function isRuleActive(string $field, string $name): bool;

    /**
     * Chooses the language the localized fields of the rules (the label) are edited in and
     * waits until the form of the open rule shows them in it.
     */
    public function switchLocale(string $field, string $locale): void;
}
