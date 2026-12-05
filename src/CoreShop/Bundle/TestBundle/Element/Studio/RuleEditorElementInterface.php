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

namespace CoreShop\Bundle\TestBundle\Element\Studio;

use Behat\Mink\Element\NodeElement;

/**
 * The conditions and actions of a rule, for every rule engine (cart price rules, product price
 * rules, shipping rules, payment provider rules, notification rules): they all render the same
 * lists, as do nested conditions and the conditions and actions of a cart item action.
 *
 * Types are addressed by their identifier (`amount`, `discountPercent`, `order.orderState`),
 * the way the backend registers them.
 *
 * An entry is addressed by its kind and its position in its list, starting at 1, innermost
 * first: `condition 2`, `action 1`, `pre-condition 1`, `condition 1 of condition 3` (the first condition inside the
 * nested condition that is the third condition of the rule), `action 2 of action 1` (an action
 * of a cart item action). Where a method takes a $parent, `null` means the rule itself.
 *
 * $root is the element that holds the rule form. It defaults to the opened entry of the panel,
 * or to what {@see useRoot()} has set for rule editors that are embedded elsewhere (the price
 * rules of a product in the data object editor).
 */
interface RuleEditorElementInterface
{
    public const CONDITION = 'condition';

    public const ACTION = 'action';

    /**
     * The pre-conditions of a product filter (IndexBundle), which renders its condition lists with
     * the test ids of the rule editor. Its user conditions are the kind `condition`.
     */
    public const PRE_CONDITION = 'pre-condition';

    /**
     * Makes all methods work on another rule form when they are called without a $root: the
     * locator is asked for the element that holds the form every time. `null` restores the
     * default, the opened entry of the panel.
     *
     * @param (\Closure(): NodeElement)|null $locator
     */
    public function useRoot(?\Closure $locator): void;

    /**
     * Adds an entry of the given type to the end of a list and waits until its form has been
     * rendered.
     */
    public function add(string $kind, string $type, ?string $parent = null, ?NodeElement $root = null): void;

    /**
     * Type identifiers the "add" menu of a list offers, in the order of the menu.
     *
     * @return list<string>
     */
    public function getOfferedTypes(string $kind, ?string $parent = null, ?NodeElement $root = null): array;

    /**
     * Type identifiers of the entries of a list, in the order of the list.
     *
     * @return list<string>
     */
    public function getTypes(string $kind, ?string $parent = null, ?NodeElement $root = null): array;

    public function remove(string $entry, ?NodeElement $root = null): void;

    public function moveUp(string $entry, ?NodeElement $root = null): void;

    public function moveDown(string $entry, ?NodeElement $root = null): void;

    /**
     * The element of an entry, to be used as the scope of {@see FormElementInterface}. Waits
     * until the form of the entry has been rendered.
     */
    public function getEntry(string $entry, ?NodeElement $root = null): NodeElement;

    public function getType(string $entry, ?NodeElement $root = null): string;

    /**
     * The name the editor shows for the type of an entry ("Condition: Customer Groups").
     */
    public function getTitle(string $entry, ?NodeElement $root = null): string;

    /**
     * What is wrong with the entries of a list: an entry without a component for its type
     * ("Unknown condition type"), a form that could not be loaded. Empty when all is well.
     *
     * @return list<string>
     */
    public function getProblems(string $kind, ?string $parent = null, ?NodeElement $root = null): array;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(RuleEditorElementInterface::class, 'CoreShop\Behat\Element\Studio\RuleEditorElementInterface');
