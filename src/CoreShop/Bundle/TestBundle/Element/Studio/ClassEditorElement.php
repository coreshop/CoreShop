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
use Facebook\WebDriver\Interactions\WebDriverActions;
use Facebook\WebDriver\WebDriverKeys;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class ClassEditorElement extends Element implements ClassEditorElementInterface
{
    use StudioInteractionTrait;

    private const WIDGET = 'widget-content-class-definitions';

    private const NAVIGATION = ['Data Management', 'Data Model Definitions', 'Classes'];

    private const TIMEOUT = 30;

    /**
     * Shown by Studio instead of the settings form of a field type it has no
     * `DynamicTypeFieldDefinition` for (translation `field-definitions.type-not-supported`).
     */
    private const NOT_SUPPORTED = 'Type not supported';

    /**
     * @var list<string>
     */
    private array $saveErrors = [];

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private MainNavigationElementInterface $navigation,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function open(string $className): void
    {
        $this->navigation->openEntry(self::NAVIGATION);

        $widget = $this->waitForVisible('css', $this->testId(self::WIDGET), null, self::TIMEOUT);

        // The classes are grouped into folders; searching shows the class whatever its group.
        $this->typeInto($this->waitForVisible('css', 'input', $widget, self::TIMEOUT), $className);

        $this->clickWhenReady($this->waitForVisible('xpath', sprintf(
            './/span[%s][normalize-space(.)=%2$s or starts-with(normalize-space(.), concat(%2$s, " ("))]',
            $this->xpathClass('ant-tree-title'),
            $this->xpathLiteral($className),
        ), $widget, self::TIMEOUT));

        $this->waitUntil(
            fn (): bool => null !== $this->findVisible('xpath', sprintf(
                './/div[%s][starts-with(normalize-space(.), %s)]',
                $this->xpathClass('ant-tabs-tab-active'),
                $this->xpathLiteral($className),
            ), $widget),
            sprintf('The class "%s" did not open', $className),
            self::TIMEOUT,
        );

        $this->waitTillLoaded();
    }

    public function getOfferedCoreShopFieldTypes(string $parent): array
    {
        $menu = $this->openCoreShopMenu($parent);
        $types = [];

        foreach ($menu->findAll('css', 'li[data-menu-id]') as $item) {
            if (1 === preg_match('/-add-([A-Za-z0-9]+)$/', (string) $item->getAttribute('data-menu-id'), $matches)) {
                $types[] = $matches[1];
            }
        }

        $this->closeMenu();

        return $types;
    }

    public function addCoreShopField(string $parent, string $type): void
    {
        $menu = $this->openCoreShopMenu($parent);
        $item = $menu->find('css', sprintf('li[data-menu-id$="-add-%s"]', $type));

        if (null === $item) {
            $this->closeMenu();

            throw new \RuntimeException(sprintf('"%s" does not offer the field type "%s".', $parent, $type));
        }

        // Old submenus stay in the DOM, hidden, and new ones are added while the menu opens: an
        // element found before can point to a hidden copy by the time it is clicked. Look the
        // entry up anew (the visible one) for every attempt, and open the menu again if it closed.
        // Whether a click got through is told by the layout tree, which gets one node more.
        $selector = sprintf('li[data-menu-id$="-add-%s"]', $type);
        $countNodes = fn (): int => count($this->getEditor()->findAll('css', '.ant-tree-treenode'));
        $nodes = $countNodes();

        $this->interactUntil(
            function () use ($selector, $parent): void {
                ($this->findVisible('css', 'ul[id$="-add-group-coreshop-popup"] ' . $selector) ?? $this->openCoreShopMenu($parent)->find('css', $selector))?->click();
            },
            static fn (): bool => $countNodes() > $nodes,
            sprintf('Could not add a "%s" field to "%s"', $type, $parent),
            self::TIMEOUT,
        );
        $this->closeMenu();

        // A new field has no name yet, its settings show an empty name.
        $this->waitUntil(
            fn (): bool => null !== $this->findSettings() || [] !== $this->getSettingsProblems(),
            sprintf('The settings of the new "%s" field did not show up', $type),
            self::TIMEOUT,
        );
    }

    public function selectField(string $name): void
    {
        $this->clickWhenReady($this->findTreeTitle($name));

        $this->waitUntil(
            fn (): bool => null !== $this->findSettings() && $name === $this->getSetting('name'),
            sprintf('The settings of "%s" did not show up', $name),
            self::TIMEOUT,
        );
    }

    public function getSettingsType(): ?string
    {
        $settings = $this->findSettings();

        if (null === $settings) {
            return null;
        }

        foreach ($settings->findAll('css', '.ant-card-head-title') as $title) {
            if (1 === preg_match('/\(Type: (.+)\)\s*$/', trim($title->getText()), $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    public function getSettingsProblems(): array
    {
        $problems = [];
        $editor = $this->getEditor();

        if (null !== $this->findVisible('xpath', sprintf('.//*[normalize-space(text())=%s]', $this->xpathLiteral(self::NOT_SUPPORTED)), $editor)) {
            $problems[] = self::NOT_SUPPORTED;
        }

        foreach ($editor->findAll('css', '.ant-result-error, .ant-alert-error') as $error) {
            try {
                if ($error->isVisible()) {
                    $problems[] = trim((string) preg_replace('/\s+/', ' ', $error->getText()));
                }
            } catch (\Throwable) {
                // Gone again while React re-rendered.
            }
        }

        return $problems;
    }

    public function getSettingNames(): array
    {
        $settings = $this->findSettings();

        if (null === $settings) {
            return [];
        }

        $names = [];

        foreach ($settings->findAll('css', 'input[id], textarea[id], button[id][role="switch"]') as $control) {
            $id = (string) $control->getAttribute('id');

            if ('' !== $id && !str_starts_with($id, 'rc_') && $control->isVisible()) {
                $names[] = $id;
            }
        }

        return array_values(array_unique($names));
    }

    public function setSetting(string $setting, string $value): void
    {
        $control = $this->getSettingControl($setting);

        if ('switch' === $control->getAttribute('role')) {
            if ($this->isSwitchedOn($control) !== $this->toBool($value)) {
                $this->clickWhenReady($control);
            }

            $this->waitUntil(
                fn (): bool => $this->isSwitchedOn($control) === $this->toBool($value),
                sprintf('The setting "%s" did not get switched', $setting),
                self::TIMEOUT,
            );

            return;
        }

        if ('combobox' === $control->getAttribute('role')) {
            $this->chooseSelectOption($this->getSelectOf($control), $value);

            return;
        }

        $this->typeInto($control, $value);

        $this->waitUntil(
            static fn (): bool => $value === (string) $control->getValue(),
            sprintf('The setting "%s" did not take the value "%s"', $setting, $value),
            self::TIMEOUT,
        );

        if ('name' === $setting && '' !== $value) {
            // The editor takes changed settings over with a delay; the layout tree shows the new
            // name once it has, together with every setting changed before.
            $this->findTreeTitle($value);
        }
    }

    public function getSetting(string $setting): string
    {
        $control = $this->getSettingControl($setting);

        if ('switch' === $control->getAttribute('role')) {
            return $this->isSwitchedOn($control) ? 'true' : 'false';
        }

        if ('combobox' === $control->getAttribute('role')) {
            return implode(', ', $this->getSelectedOptions($this->getSelectOf($control)));
        }

        return (string) $control->getValue();
    }

    public function save(): bool
    {
        $this->saveErrors = [];

        $button = $this->waitForVisible('xpath', sprintf('.//button[%s]', $this->xpathClass('ant-btn-primary')), $this->getEditor(), self::TIMEOUT);

        $this->clickWhenReady($button);

        $this->waitUntil(
            fn (): bool => !$button->hasClass('ant-btn-loading') &&
                ($this->hasVisible('css', '.ant-message-success') || [] !== $this->visibleErrors()),
            'Studio did not save the class',
            self::TIMEOUT,
        );

        $this->saveErrors = $this->visibleErrors();

        // Studio marks the fields it refuses to save in the layout tree.
        foreach ($this->getEditor()->findAll('css', '.tree-element-item--danger .ant-tree-title') as $invalid) {
            $this->saveErrors[] = sprintf('invalid field "%s"', trim($invalid->getText()));
        }

        return [] === $this->saveErrors;
    }

    public function reload(): void
    {
        $this->clickWhenReady($this->waitForVisible(
            'xpath',
            sprintf('.//button[.//*[%s]]', $this->xpathClass('pimcore-icon-refresh')),
            $this->getEditor(),
            self::TIMEOUT,
        ));

        $this->waitTillLoaded();
    }

    public function getErrors(): array
    {
        return [] !== $this->saveErrors ? $this->saveErrors : $this->visibleErrors();
    }

    /**
     * The editor of the class that is open: its toolbar, layout tree and settings.
     */
    private function getEditor(): NodeElement
    {
        $widget = $this->waitForVisible('css', $this->testId(self::WIDGET), null, self::TIMEOUT);

        return $this->waitForVisible('css', '.ant-tabs-tabpane-active', $widget, self::TIMEOUT);
    }

    private function waitTillLoaded(): void
    {
        $this->waitUntil(
            function (): bool {
                $editor = $this->getEditor();

                return null !== $this->findVisible('css', '.ant-tree-treenode', $editor) &&
                    null === $this->findVisible('css', '.ant-spin-spinning, .ant-skeleton', $editor);
            },
            'The layout of the class did not show up',
            self::TIMEOUT,
        );
    }

    private function findTreeTitle(string $name): NodeElement
    {
        return $this->waitForVisible('xpath', sprintf(
            './/span[%s][normalize-space(.)=%s]',
            $this->xpathClass('ant-tree-title'),
            $this->xpathLiteral($name),
        ), $this->getEditor(), self::TIMEOUT);
    }

    /**
     * Opens the context menu of a layout element, then its "Add Data Component > CoreShop"
     * submenu, and returns the list of that submenu. Old submenus stay in the DOM, hidden.
     */
    private function openCoreShopMenu(string $parent): NodeElement
    {
        $data = '.ant-dropdown:not(.ant-dropdown-hidden) [data-menu-id$="-add-group-data"]';
        $coreShop = '[data-menu-id$="-add-group-coreshop"]';
        $popup = 'ul[id$="-add-group-coreshop-popup"]';

        // A context click or a hover while the tree or the menu is rendered anew gets lost: the
        // menu stays closed. Repeat each of them until the next level of the menu shows up.
        $this->interactUntil(
            function () use ($parent): void {
                // A menu that is still open from before swallows the context click.
                if ($this->hasVisible('css', '.ant-dropdown:not(.ant-dropdown-hidden)')) {
                    $this->pressEscape();
                }

                (new WebDriverActions($this->getWebDriver()))->contextClick($this->webElement($this->findTreeTitle($parent)))->perform();
            },
            fn (): bool => $this->hasVisible('css', $data),
            sprintf('The context menu of "%s" did not open', $parent),
            self::TIMEOUT,
        );

        $this->interactUntil(
            fn () => $this->hover($this->waitForVisible('css', $data, null, self::TIMEOUT)),
            fn (): bool => $this->hasVisible('css', $coreShop),
            'The "Add Data Component" submenu did not open',
            self::TIMEOUT,
        );

        $this->interactUntil(
            fn () => $this->hover($this->waitForVisible('css', $coreShop, null, self::TIMEOUT)),
            fn (): bool => $this->hasVisible('css', $popup),
            'The "CoreShop" submenu did not open',
            self::TIMEOUT,
        );

        return $this->waitForVisible('css', $popup, null, self::TIMEOUT);
    }

    /**
     * Presses Escape as a key of the keyboard, not into an element: sending keys "to the active
     * element" fails with "element not interactable" when the focus rests on a menu entry that
     * is fading out.
     */
    private function pressEscape(): void
    {
        $keyboard = $this->getWebDriver()->getKeyboard();
        $keyboard->pressKey(WebDriverKeys::ESCAPE);
        $keyboard->releaseKey(WebDriverKeys::ESCAPE);
    }

    private function hover(NodeElement $element): void
    {
        (new WebDriverActions($this->getWebDriver()))->moveToElement($this->webElement($element))->perform();
    }

    private function closeMenu(): void
    {
        $this->pressEscape();

        $this->waitUntilGone('css', '.ant-dropdown:not(.ant-dropdown-hidden)', null, self::TIMEOUT);
    }

    /**
     * The settings form of the selected field (the general settings of the class are a form
     * without a type in its title).
     */
    private function findSettings(): ?NodeElement
    {
        return $this->findVisible('xpath', sprintf(
            './/form[.//div[%s][contains(., "(Type:")]]',
            $this->xpathClass('ant-card-head-title'),
        ), $this->getEditor());
    }

    private function getSettingControl(string $setting): NodeElement
    {
        $control = null;

        $this->waitUntil(
            function () use ($setting, &$control): bool {
                $settings = $this->findSettings();
                $control = null !== $settings ? $this->findVisible('css', sprintf('[id="%s"]', $setting), $settings) : null;

                return null !== $control;
            },
            sprintf('The selected field has no setting "%s", it has: "%s"', $setting, implode('", "', $this->getSettingNames())),
            self::TIMEOUT,
        );

        /** @var NodeElement $control */
        return $control;
    }

    private function getSelectOf(NodeElement $input): NodeElement
    {
        $select = $input->find('xpath', sprintf('ancestor::div[%s][1]', $this->xpathClass('ant-select')));

        if (null === $select) {
            throw new \RuntimeException(sprintf('The setting "%s" is not a select.', (string) $input->getAttribute('id')));
        }

        return $select;
    }

    private function isSwitchedOn(NodeElement $switch): bool
    {
        return 'true' === $switch->getAttribute('aria-checked');
    }

    private function toBool(string $value): bool
    {
        return in_array(strtolower($value), ['true', 'on', 'yes', '1'], true);
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(ClassEditorElement::class, 'CoreShop\Behat\Element\Studio\ClassEditorElement');
