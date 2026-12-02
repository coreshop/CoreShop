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
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

/**
 * Studio renders its layout with flexlayout-react: the tab buttons of the main area are
 * `.flexlayout__tab_button` (the side bars use `.flexlayout__border_button`), the title inside is
 * Studio's `TabTitleView` (`.widget-manager-tab-title`, close button
 * `.widget-manager__tab-title-close-button`). The layout is stored in the local storage under
 * `widget_manager_inner_model_{user id}` (written 200 ms after a change).
 */
class StudioLayoutElement extends Element implements StudioLayoutElementInterface
{
    use StudioInteractionTrait;

    private const TAB_BUTTON = '.flexlayout__tab_button';

    private const TAB_TITLE = '.widget-manager-tab-title';

    private const CLOSE_BUTTON = '.widget-manager__tab-title-close-button';

    /**
     * Studio's question before closing a modified widget is a plain antd Popconfirm.
     */
    private const CONFIRMATION = '.ant-popover.ant-popconfirm:not(.ant-popover-hidden)';

    /**
     * Visible texts of the active tab of the main area (`.widget-manager-inner-container` holds
     * the main tab set, its tabs are `.flexlayout__tab`) and of the overlays antd renders into
     * portals. Text inside SVG, style and script elements does not count.
     */
    private const VISIBLE_TEXTS_SCRIPT = <<<'JS'
        const roots = [];
        document.querySelectorAll('.widget-manager-inner-container .flexlayout__tab').forEach((tab) => {
            if ('hidden' !== getComputedStyle(tab).visibility && 'none' !== getComputedStyle(tab).display && tab.offsetWidth > 0) {
                roots.push(tab);
            }
        });
        document.querySelectorAll('.ant-modal-wrap, .ant-popover, .ant-dropdown, .ant-select-dropdown, .ant-message, .ant-notification, .ant-tooltip').forEach((overlay) => roots.push(overlay));

        const isVisible = (element) => {
            for (let current = element; current && current !== document.body; current = current.parentElement) {
                const style = getComputedStyle(current);
                if ('none' === style.display || 'hidden' === style.visibility || '0' === style.opacity) {
                    return false;
                }
            }
            return element.getClientRects().length > 0;
        };

        const texts = new Set();
        roots.forEach((root) => {
            const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
            for (let node = walker.nextNode(); node; node = walker.nextNode()) {
                const text = node.textContent.replace(/\s+/g, ' ').trim();
                const parent = node.parentElement;
                if ('' === text || !parent || parent.closest('svg, style, script, noscript, textarea') || !isVisible(parent)) {
                    continue;
                }
                texts.add(text);
            }
            root.querySelectorAll('[placeholder], [title]').forEach((element) => {
                if (!isVisible(element)) {
                    return;
                }
                ['placeholder', 'title'].forEach((attribute) => {
                    const value = (element.getAttribute(attribute) || '').trim();
                    if ('' !== value) {
                        texts.add(value);
                    }
                });
            });
        });

        return Array.from(texts);
        JS;

    public function openWidget(string $component, string $name, array $config = []): void
    {
        $this->waitUntil(
            fn (): bool => (bool) $this->getWebDriver()->executeScript('return !!(window.Pimcore && window.Pimcore.container);'),
            'Studio does not expose its service container',
        );

        $this->getWebDriver()->executeScript(
            'window.Pimcore.container.get("WidgetManagerActionService").openMainWidget(arguments[0]);',
            [[
                'name' => $name,
                'id' => $component . ([] === $config ? '' : '-' . md5((string) json_encode($config))),
                'component' => $component,
                'config' => $config + ['icon' => ['type' => 'name', 'value' => 'coreshop_nav_icon_default']],
            ]],
        );

        $this->waitUntil(
            fn (): bool => \in_array($name, $this->getTabs(), true),
            sprintf('Studio did not open the widget "%s"', $name),
        );
    }

    public function reload(): void
    {
        // A reload keeps the address, and the address of an opened data object is its deep link,
        // which Studio opens again on load. Load the app itself, the layout is what is restored.
        $this->reloadAt('/pimcore-studio/');
    }

    public function reloadAt(string $path): void
    {
        // The layout is stored 200 ms after the last change (and only the tabs a restorer supports):
        // reload once what is stored has not changed for a while.
        $this->waitForStoredLayout();

        $this->getSession()->visit(rtrim((string) $this->getParameter('base_url'), '/') . $path);

        $this->waitForVisible('css', $this->testId('main-nav-trigger'));
        $this->waitForVisible('css', $this->testId('user-menu-avatar'));
    }

    public function getTabs(): array
    {
        // Read in one go: the tabs are rendered anew while Studio restores the layout, an element
        // found a moment before can be gone when its text is read.
        $texts = $this->getWebDriver()->executeScript(
            'return Array.from(document.querySelectorAll(arguments[0])).map((title) => title.innerText);',
            [self::TAB_BUTTON . ' ' . self::TAB_TITLE],
        );

        return array_map(fn (mixed $text): string => $this->normalizeTitle((string) $text), is_array($texts) ? $texts : []);
    }

    public function getStoredComponents(): array
    {
        return $this->getStoredLayoutComponents();
    }

    public function activateTab(string $title): void
    {
        $button = $this->getTabButton($title);

        $this->interactUntil(
            fn () => $button->find('css', self::TAB_TITLE)?->click(),
            fn (): bool => str_contains((string) $this->getTabButton($title)->getAttribute('class'), 'flexlayout__tab_button--selected'),
            sprintf('The tab "%s" did not become active', $title),
        );
    }

    public function isTabModified(string $title): bool
    {
        $text = trim($this->getTabButton($title)->find('css', self::TAB_TITLE)?->getText() ?? '');

        return str_ends_with($text, '*');
    }

    public function clickCloseOfTab(string $title): void
    {
        $this->clickWhenReady($this->waitForVisible('css', self::CLOSE_BUTTON, $this->getTabButton($title)));
    }

    public function isCloseConfirmationShown(): bool
    {
        return $this->hasVisible('css', self::CONFIRMATION);
    }

    public function confirmClose(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', self::CONFIRMATION . ' .ant-popconfirm-buttons .ant-btn-primary'));
        $this->waitUntilGone('css', self::CONFIRMATION);
    }

    public function cancelClose(): void
    {
        $this->clickWhenReady($this->waitForVisible('css', self::CONFIRMATION . ' .ant-popconfirm-buttons .ant-btn:not(.ant-btn-primary)'));
        $this->waitUntilGone('css', self::CONFIRMATION);
    }

    public function moveTabToTheRight(string $title): void
    {
        $tabsets = fn (): int => \count($this->getDocument()->findAll('css', '.widget-manager-inner-container .flexlayout__tabset'));
        $before = $tabsets();

        /** @var array{0: float, 1: float} $from */
        $from = $this->executeOn($this->getTabButton($title), 'const r = arguments[0].getBoundingClientRect(); return [r.left + r.width / 2, r.top + r.height / 2];');

        /** @var array{0: float, 1: float} $to */
        $to = $this->executeOn(
            $this->waitForVisible('css', '.widget-manager-inner-container'),
            'const r = arguments[0].getBoundingClientRect(); return [r.right - 15, r.top + r.height / 2];',
        );

        // flexlayout drags tabs with mouse events of its own (no HTML5 drag and drop): press, move
        // in steps to the right edge of the area (its dock zone), release.
        $this->mouseDrag([(float) $from[0], (float) $from[1]], [(float) $to[0], (float) $to[1]]);

        $this->waitUntil(
            fn (): bool => $tabsets() > $before,
            sprintf('The tab "%s" did not move to a tab set of its own', $title),
        );
    }

    public function getVisibleTexts(): array
    {
        /** @var list<string> $texts */
        $texts = $this->getWebDriver()->executeScript(self::VISIBLE_TEXTS_SCRIPT);

        return $texts;
    }

    public function getErrors(): array
    {
        return $this->visibleErrors();
    }

    public function showsTestId(string $testId): bool
    {
        return $this->hasVisible('css', $this->testId($testId));
    }

    private function getTabButton(string $title): NodeElement
    {
        $found = null;

        $this->waitUntil(
            function () use ($title, &$found): bool {
                foreach ($this->getDocument()->findAll('css', self::TAB_BUTTON) as $button) {
                    $label = $button->find('css', self::TAB_TITLE);

                    if (null !== $label && $title === $this->normalizeTitle($label->getText())) {
                        $found = $button;

                        return true;
                    }
                }

                return false;
            },
            sprintf('Studio shows no tab "%s", it shows: %s', $title, implode(', ', $this->getTabs())),
        );

        /** @var NodeElement $found */
        return $found;
    }

    private function normalizeTitle(string $title): string
    {
        return rtrim(trim($title), '*');
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(StudioLayoutElement::class, 'CoreShop\Behat\Element\Studio\StudioLayoutElement');
