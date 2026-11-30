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

class VariantGeneratorElement extends Element implements VariantGeneratorElementInterface
{
    use StudioInteractionTrait;

    private const PREFIX = 'coreshop-variant-generator';

    private const TIMEOUT = 30;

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

    public function isOffered(): bool
    {
        $this->objectEditor->waitTillLoaded();

        return $this->objectEditor->hasToolbarButton(self::PREFIX . '-open');
    }

    public function open(): void
    {
        $this->objectEditor->clickToolbarButton(self::PREFIX . '-open');

        $this->waitUntil(
            fn (): bool => 'false' === $this->findVisible('css', $this->testId(self::PREFIX))?->getAttribute('data-coreshop-loading'),
            'The variant generator did not open',
            self::TIMEOUT,
        );
    }

    public function isOpen(): bool
    {
        return $this->hasVisible('css', $this->testId(self::PREFIX));
    }

    public function getGroups(): array
    {
        return $this->getNames('-group');
    }

    public function getAttributes(): array
    {
        return $this->getNames('-attribute');
    }

    public function choose(string $attribute): void
    {
        $label = $this->getLabel('-attribute', $attribute);
        $checkbox = $label->find('xpath', sprintf('ancestor::div[%s][1]//span[%s]', $this->xpathClass('ant-tree-treenode'), $this->xpathClass('ant-tree-checkbox')));

        if (null === $checkbox) {
            throw new \RuntimeException(sprintf('The attribute "%s" cannot be chosen.', $attribute));
        }

        // A click while the tree is rendered anew can get lost: click again while the attribute
        // is still not chosen (never once it is, that would deselect it again).
        $this->interactUntil(
            static fn () => $checkbox->click(),
            static fn (): bool => $checkbox->hasClass('ant-tree-checkbox-checked'),
            sprintf('The attribute "%s" did not get chosen', $attribute),
            self::TIMEOUT,
        );
    }

    public function asksForEveryGroup(): bool
    {
        return $this->hasVisible('css', '.ant-alert-warning', $this->getDialog());
    }

    public function saysThereAreNoAttributes(): bool
    {
        return $this->hasVisible('css', '.ant-alert-info', $this->getDialog());
    }

    public function canGenerate(): bool
    {
        return !$this->waitForVisible('css', $this->testId(self::PREFIX . '-apply'), null, self::TIMEOUT)->hasAttribute('disabled');
    }

    public function generate(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . '-apply'), null, self::TIMEOUT));
        $this->waitUntilGone('css', $this->testId(self::PREFIX), null, self::TIMEOUT);
    }

    public function close(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', $this->testId(self::PREFIX . '-cancel'), null, self::TIMEOUT));
        $this->waitUntilGone('css', $this->testId(self::PREFIX), null, self::TIMEOUT);
    }

    private function getDialog(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::PREFIX), null, self::TIMEOUT);
    }

    /**
     * The dialog shows "key (ID: 12)", the name is the part in front of the id.
     *
     * @return list<string>
     */
    private function getNames(string $suffix): array
    {
        $names = [];

        foreach ($this->getDialog()->findAll('css', $this->testId(self::PREFIX . $suffix)) as $label) {
            $names[] = $this->nameOf($label);
        }

        return $names;
    }

    private function getLabel(string $suffix, string $name): NodeElement
    {
        $found = null;

        $this->waitUntil(
            function () use ($suffix, $name, &$found): bool {
                foreach ($this->getDialog()->findAll('css', $this->testId(self::PREFIX . $suffix)) as $label) {
                    if ($name === $this->nameOf($label)) {
                        $found = $label;

                        return true;
                    }
                }

                return false;
            },
            sprintf('The variant generator does not list "%s"', $name),
            self::TIMEOUT,
        );

        /** @var NodeElement $found */
        return $found;
    }

    private function nameOf(NodeElement $label): string
    {
        return trim((string) preg_replace('/\s*\(ID: \d+\)$/', '', (string) $label->getAttribute('data-coreshop-name')));
    }
}
