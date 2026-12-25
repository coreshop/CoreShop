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
use Behat\Mink\Session;
use CoreShop\Bundle\TestBundle\Element\Studio\ObjectEditorElementInterface;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class ObjectRulesElement extends Element implements ObjectRulesElementInterface
{
    use StudioInteractionTrait;

    private const PREFIX = 'coreshop-object-rule';

    private const TIMEOUT = 20;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private ObjectEditorElementInterface $objectEditor,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function getRuleNames(string $field): array
    {
        $names = [];

        foreach ($this->objectEditor->getField($field)->findAll('css', $this->testId(self::PREFIX . '-tab')) as $tab) {
            $names[] = (string) $tab->getAttribute('data-coreshop-name');
        }

        return $names;
    }

    public function addRule(string $field, string $name): void
    {
        $names = $this->getRuleNames($field);

        $this->openAddDialog($field, $name);
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . '-add-confirm'), null, self::TIMEOUT));
        $this->waitUntilGone('css', $this->testId(self::PREFIX . '-add-form'), null, self::TIMEOUT);

        $names[] = $name;

        $this->waitUntil(
            fn (): bool => $names === $this->getRuleNames($field),
            sprintf('The rule "%s" did not show up in the object field "%s"', $name, $field),
            self::TIMEOUT,
        );

        // A new rule is opened right away.
        $this->getOpenRule($field);
    }

    public function canAddRule(string $field, string $name): bool
    {
        $this->openAddDialog($field, $name);

        $confirm = $this->waitForVisible('css', $this->testId(self::PREFIX . '-add-confirm'), null, self::TIMEOUT);
        $possible = !$confirm->hasAttribute('disabled');

        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . '-add-cancel'), null, self::TIMEOUT));
        $this->waitUntilGone('css', $this->testId(self::PREFIX . '-add-form'), null, self::TIMEOUT);

        return $possible;
    }

    public function openRule(string $field, string $name): NodeElement
    {
        $tab = $this->getTab($field, $name);

        if ('true' !== $tab->getAttribute('aria-selected')) {
            $this->clickWhenReady($tab);

            $this->waitUntil(
                fn (): bool => 'true' === $this->getTab($field, $name)->getAttribute('aria-selected'),
                sprintf('The rule "%s" of the object field "%s" did not open', $name, $field),
                self::TIMEOUT,
            );
        }

        $rule = $this->getOpenRule($field);

        if ($name !== $rule->getAttribute('data-coreshop-name')) {
            throw new \RuntimeException(sprintf(
                'The object field "%s" shows the rule "%s" instead of "%s".',
                $field,
                (string) $rule->getAttribute('data-coreshop-name'),
                $name,
            ));
        }

        return $rule;
    }

    public function getOpenRule(string $field): NodeElement
    {
        $rule = $this->waitForVisible('css', $this->testId(self::PREFIX), $this->objectEditor->getField($field), self::TIMEOUT);

        $this->waitUntilGone('css', '.ant-spin-spinning, .ant-skeleton', $rule, self::TIMEOUT);

        return $rule;
    }

    public function deleteRule(string $field, string $name): void
    {
        $names = $this->getRuleNames($field);
        $position = array_search($name, $names, true);

        if (false === $position) {
            throw new \RuntimeException(sprintf('The object field "%s" has no rule "%s", it has: "%s".', $field, $name, implode('", "', $names)));
        }

        $close = $this->getTab($field, $name)->find('xpath', sprintf('ancestor::div[%s][1]//button[%s]', $this->xpathClass('ant-tabs-tab'), $this->xpathClass('ant-tabs-tab-remove')));

        if (null === $close) {
            throw new \RuntimeException(sprintf('The rule "%s" of the object field "%s" cannot be deleted.', $name, $field));
        }

        $this->clickWhenReady($close);

        // The confirmation zooms in from the tab: at the real animation speed (recorded runs) a
        // click while it moves misses the button, and nothing happens.
        $confirm = $this->testId(self::PREFIX . '-delete-confirm');
        $this->waitForVisible('css', $confirm, null, self::TIMEOUT);
        $this->interactUntil(
            fn () => $this->clickWhenReady($this->waitForVisible('css', $confirm, null, 1), 1),
            fn (): bool => !$this->hasVisible('css', $confirm),
            sprintf('The deletion of the rule "%s" could not be confirmed', $name),
            self::TIMEOUT,
        );

        array_splice($names, (int) $position, 1);

        $this->waitUntil(
            fn (): bool => $names === $this->getRuleNames($field),
            sprintf('The rule "%s" did not disappear from the object field "%s"', $name, $field),
            self::TIMEOUT,
        );
    }

    public function isRuleActive(string $field, string $name): bool
    {
        return 'true' === $this->getTabLabel($field, $name)->getAttribute('data-coreshop-active');
    }

    public function switchLocale(string $field, string $locale): void
    {
        $select = $this->waitForVisible('css', $this->testId(self::PREFIX . '-locale'), $this->objectEditor->getField($field), self::TIMEOUT);

        if ([strtoupper($locale)] !== $this->getSelectedOptions($select)) {
            $this->chooseSelectOption($select, strtoupper($locale));
        }

        $this->waitUntil(
            function () use ($field, $locale): bool {
                $fields = $this->getOpenRule($field)->findAll('css', '[data-coreshop-locale]');

                foreach ($fields as $localized) {
                    if ($locale !== $localized->getAttribute('data-coreshop-locale')) {
                        return false;
                    }
                }

                return [] !== $fields;
            },
            sprintf('The localized fields of the object field "%s" did not switch to "%s"', $field, $locale),
            self::TIMEOUT,
        );
    }

    private function openAddDialog(string $field, string $name): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . '-add'), $this->objectEditor->getField($field), self::TIMEOUT));

        $form = $this->waitForVisible('css', $this->testId(self::PREFIX . '-add-form'), null, self::TIMEOUT);
        $input = $this->waitForVisible('css', 'input', $form, self::TIMEOUT);

        $this->typeInto($input, $name);

        $this->waitUntil(
            static fn (): bool => $name === (string) $input->getValue(),
            'The name of the new rule has not been taken over',
            self::TIMEOUT,
        );
    }

    /**
     * The tab (the element with the tab role) of a rule.
     */
    private function getTab(string $field, string $name): NodeElement
    {
        $tab = $this->getTabLabel($field, $name)->find('xpath', 'ancestor::*[@role="tab"][1]');

        if (null === $tab) {
            throw new \RuntimeException(sprintf('The label of the rule "%s" is not inside a tab.', $name));
        }

        return $tab;
    }

    private function getTabLabel(string $field, string $name): NodeElement
    {
        $scope = $this->objectEditor->getField($field);
        $found = null;

        $this->waitUntil(
            function () use ($scope, $name, &$found): bool {
                foreach ($scope->findAll('css', $this->testId(self::PREFIX . '-tab')) as $label) {
                    if ($name === $label->getAttribute('data-coreshop-name')) {
                        $found = $label;

                        return true;
                    }
                }

                return false;
            },
            sprintf('The object field "%s" has no rule "%s"', $field, $name),
            self::TIMEOUT,
        );

        /** @var NodeElement $found */
        return $found;
    }
}
