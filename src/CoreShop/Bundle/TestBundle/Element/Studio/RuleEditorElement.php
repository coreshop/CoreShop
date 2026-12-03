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
use Behat\Mink\Session;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class RuleEditorElement extends Element implements RuleEditorElementInterface
{
    use StudioInteractionTrait;

    private const PREFIX = 'coreshop-rule-';

    /**
     * How long a list may take to catch up with an interaction.
     */
    private const TIMEOUT = 20;

    /**
     * @var (\Closure(): NodeElement)|null
     */
    private ?\Closure $rootLocator = null;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private EntityManagerElementInterface $entityManager,
        private FormElementInterface $form,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function useRoot(?\Closure $locator): void
    {
        $this->rootLocator = $locator;
    }

    public function add(string $kind, string $type, ?string $parent = null, ?NodeElement $root = null): void
    {
        $types = $this->getTypes($kind, $parent, $root);
        $option = $this->findOption($this->openAddMenu($kind, $parent, $root), $kind, $type);

        if (null === $option) {
            $offered = $this->readOfferedTypes($kind);
            $this->closeAddMenu($kind, $parent, $root);

            throw new \RuntimeException(sprintf(
                'There is no %s "%s" to add, offered are: "%s".',
                $kind,
                $type,
                implode('", "', $offered),
            ));
        }

        $this->clickWhenReady($option);

        $types[] = $type;

        $this->waitUntil(
            fn (): bool => $types === $this->getTypes($kind, $parent, $root),
            sprintf('The %s "%s" did not show up in the list', $kind, $type),
            self::TIMEOUT,
        );

        // The pointer still rests where the option was. Once the new entry is rendered, the add
        // button of another list (that of a nested condition, for instance) may have moved below
        // it and open its menu on hover: move the pointer away.
        $this->closeAddMenu($kind, $parent, $root);

        // Renders the form of the new entry (and fails when it does not).
        $this->getEntry($this->locator($kind, count($types), $parent), $root);
    }

    public function getOfferedTypes(string $kind, ?string $parent = null, ?NodeElement $root = null): array
    {
        $this->openAddMenu($kind, $parent, $root);

        $types = $this->readOfferedTypes($kind);

        $this->closeAddMenu($kind, $parent, $root);

        return $types;
    }

    public function getTypes(string $kind, ?string $parent = null, ?NodeElement $root = null): array
    {
        $types = [];

        foreach ($this->findEntries($this->getPanel($kind, $parent, $root), $kind) as $entry) {
            $types[] = (string) $entry->getAttribute('data-coreshop-type');
        }

        return $types;
    }

    public function remove(string $entry, ?NodeElement $root = null): void
    {
        [$kind, $position, $parent] = $this->splitLocator($entry);

        $types = $this->getTypes($kind, $parent, $root);

        $this->clickButton($entry, 'remove', $root);

        array_splice($types, $position - 1, 1);

        $this->waitUntil(
            fn (): bool => $types === $this->getTypes($kind, $parent, $root),
            sprintf('The %s did not disappear from the list', $entry),
            self::TIMEOUT,
        );
    }

    public function moveUp(string $entry, ?NodeElement $root = null): void
    {
        $this->move($entry, -1, $root);
    }

    public function moveDown(string $entry, ?NodeElement $root = null): void
    {
        $this->move($entry, 1, $root);
    }

    public function getEntry(string $entry, ?NodeElement $root = null): NodeElement
    {
        $element = $this->findEntry($entry, $root);

        // Schema driven forms show a spinner until their schema is there.
        $this->waitUntilGone('css', '.ant-spin-spinning, .ant-skeleton', $element, self::TIMEOUT);

        return $element;
    }

    public function getType(string $entry, ?NodeElement $root = null): string
    {
        return (string) $this->findEntry($entry, $root)->getAttribute('data-coreshop-type');
    }

    public function getTitle(string $entry, ?NodeElement $root = null): string
    {
        [$kind] = $this->splitLocator($entry);
        // the title of the entry comes before the titles of the entries nested in it
        $title = $this->findEntry($entry, $root)->find('css', $this->testId(self::PREFIX . $kind . '-title'));

        return null === $title ? '' : trim($title->getText());
    }

    public function getProblems(string $kind, ?string $parent = null, ?NodeElement $root = null): array
    {
        $problems = [];
        $panel = $this->getPanel($kind, $parent, $root);

        $this->waitUntilGone('css', '.ant-spin-spinning, .ant-skeleton', $panel, self::TIMEOUT);

        foreach ($this->findEntries($panel, $kind) as $index => $entry) {
            $selector = sprintf('%s, .ant-alert-error, .ant-alert-warning', $this->testId(self::PREFIX . $kind . '-unknown'));

            foreach ($entry->findAll('css', $selector) as $problem) {
                if ($problem->isVisible()) {
                    $problems[] = sprintf(
                        '%s %d (%s): %s',
                        $kind,
                        $index + 1,
                        (string) $entry->getAttribute('data-coreshop-type'),
                        trim((string) preg_replace('/\s+/', ' ', $problem->getText())),
                    );
                }
            }
        }

        return $problems;
    }

    private function move(string $entry, int $offset, ?NodeElement $root): void
    {
        [$kind, $position, $parent] = $this->splitLocator($entry);

        $types = $this->getTypes($kind, $parent, $root);
        $target = $position + $offset;

        if (!isset($types[$position - 1], $types[$target - 1])) {
            throw new \RuntimeException(sprintf('The %s cannot be moved to position %d, the list has %d entries.', $entry, $target, count($types)));
        }

        $this->clickButton($entry, $offset < 0 ? 'move-up' : 'move-down', $root);

        [$types[$position - 1], $types[$target - 1]] = [$types[$target - 1], $types[$position - 1]];

        $this->waitUntil(
            fn (): bool => $types === $this->getTypes($kind, $parent, $root),
            sprintf('The %s did not move', $entry),
            self::TIMEOUT,
        );
    }

    /**
     * The buttons of an entry are in its header, before everything the entry contains: the
     * first one found is its own, not the one of an entry nested inside it.
     */
    private function clickButton(string $entry, string $button, ?NodeElement $root): void
    {
        [$kind] = $this->splitLocator($entry);

        $this->clickWhenReady($this->waitForVisible(
            'css',
            $this->testId(self::PREFIX . $kind . '-' . $button),
            $this->findEntry($entry, $root),
            self::TIMEOUT,
        ));
    }

    /**
     * Hovers the "add" button of a list, which opens its menu. The menu is rendered into a
     * portal at the end of the document, the one that is visible belongs to the hovered button.
     */
    private function openAddMenu(string $kind, ?string $parent, ?NodeElement $root): NodeElement
    {
        // The menu of another list may still be fading out.
        $this->waitUntilGone('css', $this->addOptionsSelector($kind), null, self::TIMEOUT);

        $button = $this->waitForVisible(
            'css',
            $this->testId(self::PREFIX . $kind . '-add'),
            $this->getPanel($kind, $parent, $root),
            self::TIMEOUT,
        );

        $this->executeOn($button, 'arguments[0].scrollIntoView({block: "center"});');
        $this->getWebDriver()->action()->moveToElement($this->webElement($button))->perform();

        $option = $this->waitForVisible('css', $this->addOptionsSelector($kind), null, self::TIMEOUT);
        $menu = $option->find('xpath', sprintf('ancestor::*[%s][1]', $this->xpathClass('ant-dropdown')));

        if (null === $menu) {
            throw new \RuntimeException(sprintf('The menu to add a %s did not open.', $kind));
        }

        // Clicks on an entry are lost while the menu still slides in.
        $this->waitUntil(
            static fn (): bool => !$menu->hasClass('ant-slide-up-enter') && !$menu->hasClass('ant-slide-up-appear'),
            sprintf('The menu to add a %s did not finish opening', $kind),
            self::TIMEOUT,
        );

        return $menu;
    }

    private function closeAddMenu(string $kind, ?string $parent, ?NodeElement $root): void
    {
        // The menu closes when the pointer leaves the button and the menu.
        $away = $this->waitForVisible('css', 'body');

        $this->getWebDriver()->action()->moveToElement($this->webElement($away), 2, 2)->perform();
        $this->waitUntilGone('css', $this->addOptionsSelector($kind), null, self::TIMEOUT);
    }

    private function findOption(NodeElement $menu, string $kind, string $type): ?NodeElement
    {
        foreach ($menu->findAll('css', $this->addOptionsSelector($kind)) as $option) {
            if ($type === $option->getAttribute('data-coreshop-type')) {
                return $option;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function readOfferedTypes(string $kind): array
    {
        $types = [];

        foreach ($this->getDocument()->findAll('css', $this->addOptionsSelector($kind)) as $option) {
            if ($option->isVisible()) {
                $types[] = (string) $option->getAttribute('data-coreshop-type');
            }
        }

        return $types;
    }

    private function addOptionsSelector(string $kind): string
    {
        return sprintf('[data-testid^="%s%s-add-"]', self::PREFIX, $kind);
    }

    /**
     * Resolves the locator of an entry, outermost entry first.
     */
    private function findEntry(string $entry, ?NodeElement $root): NodeElement
    {
        [$kind, $position, $parent] = $this->splitLocator($entry);

        $found = null;

        $this->waitUntil(
            function () use ($kind, $position, $parent, $root, &$found): bool {
                $found = $this->findEntries($this->getPanel($kind, $parent, $root), $kind)[$position - 1] ?? null;

                return null !== $found;
            },
            sprintf('There is no %s', $entry),
            self::TIMEOUT,
        );

        /** @var NodeElement $found */
        return $found;
    }

    /**
     * The panel (add button and list) of the conditions or actions of the rule or of an entry.
     *
     * Where the lists are on tabs (the rule form, a cart item action), the tab is opened first;
     * its content then holds the panel. Lists that are nested deeper come later in the
     * document, the first panel found is the one asked for.
     */
    private function getPanel(string $kind, ?string $parent, ?NodeElement $root): NodeElement
    {
        $scope = null === $parent ? ($root ?? $this->getDefaultRoot()) : $this->getEntry($parent, $root);
        $tab = $kind . 's';

        if ($this->form->hasTab($tab, $scope)) {
            $scope = $this->form->openTab($tab, $scope);
        }

        return $this->waitForVisible('css', $this->testId(self::PREFIX . $kind . 's'), $scope, self::TIMEOUT);
    }

    private function getDefaultRoot(): NodeElement
    {
        return null !== $this->rootLocator ? ($this->rootLocator)() : $this->entityManager->getDetail();
    }

    /**
     * The entries are the direct children of the list, which is missing while there are none.
     *
     * @return list<NodeElement>
     */
    private function findEntries(NodeElement $panel, string $kind): array
    {
        $list = $panel->find('css', $this->testId(self::PREFIX . $kind . '-list'));

        if (null === $list) {
            return [];
        }

        return array_values($list->findAll('xpath', sprintf('./*[@data-testid="%s%s"]', self::PREFIX, $kind)));
    }

    /**
     * @return array{0: string, 1: int, 2: ?string} kind, position and locator of the parent
     */
    private function splitLocator(string $entry): array
    {
        if (1 !== preg_match('/^(?<kind>pre-condition|condition|action) (?<position>[1-9]\d*)(?: of (?<parent>.+))?$/', trim($entry), $matches)) {
            throw new \InvalidArgumentException(sprintf(
                '"%s" does not address a condition or action, expected something like "condition 2" or "action 1 of action 2".',
                $entry,
            ));
        }

        return [$matches['kind'], (int) $matches['position'], '' !== ($matches['parent'] ?? '') ? $matches['parent'] : null];
    }

    private function locator(string $kind, int $position, ?string $parent): string
    {
        return sprintf('%s %d%s', $kind, $position, null === $parent ? '' : ' of ' . $parent);
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(RuleEditorElement::class, 'CoreShop\Behat\Element\Studio\RuleEditorElement');
