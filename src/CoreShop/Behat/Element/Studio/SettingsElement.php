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
use CoreShop\Bundle\TestBundle\Element\Studio\MainNavigationElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\PanelElementInterface;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class SettingsElement extends Element implements SettingsElementInterface
{
    use StudioInteractionTrait;

    private const PANEL = 'settings';

    private const SAVE_REQUEST = '/coreshop/configurations/save-all';

    private const TIMEOUT = 20;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private MainNavigationElementInterface $navigation,
        private PanelElementInterface $panel,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function waitTillLoaded(): void
    {
        $this->waitUntil(
            fn (): bool => 'false' === $this->getSettings()->getAttribute('data-coreshop-loading'),
            'The settings did not load',
            self::TIMEOUT,
        );
    }

    public function getStores(): array
    {
        $this->waitTillLoaded();

        $stores = [];

        foreach ($this->getSettings()->findAll('css', $this->testId('coreshop-settings-store')) as $label) {
            $stores[] = (string) $label->getAttribute('data-coreshop-name');
        }

        return $stores;
    }

    public function openStore(string $store): void
    {
        $this->waitTillLoaded();

        $this->interactUntil(
            fn () => $this->getStoreLabel($store)->click(),
            fn (): bool => $store === $this->getOpenStore(),
            sprintf('The settings of the store "%s" did not open', $store),
            self::TIMEOUT,
        );
    }

    public function getOpenStore(): string
    {
        $tab = $this->getSettings()->find('css', '.ant-tabs-tab-active [data-testid="coreshop-settings-store"]');

        return null === $tab ? '' : (string) $tab->getAttribute('data-coreshop-name');
    }

    public function getStoreForm(): NodeElement
    {
        $this->waitTillLoaded();

        return $this->waitForVisible('css', '.ant-tabs-tabpane-active', $this->getSettings(), self::TIMEOUT);
    }

    public function save(): bool
    {
        $this->watchRequests();

        $requests = $this->countRequests(self::SAVE_REQUEST);

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId('coreshop-settings-save'), $this->getSettings(), self::TIMEOUT)->click(),
            fn (): bool => $this->countRequests(self::SAVE_REQUEST) > $requests,
            'Saving the settings did not send them',
            self::TIMEOUT,
        );

        $confirmed = false;

        $this->waitUntil(
            function () use (&$confirmed, $requests): bool {
                if ($this->countRequests(self::SAVE_REQUEST, true) <= $requests ||
                    'false' !== $this->getSettings()->getAttribute('data-coreshop-saving')) {
                    return false;
                }

                $confirmed = $this->hasVisible('css', '.ant-message-success');

                return $confirmed || [] !== $this->getErrors();
            },
            'Studio did neither confirm nor refuse saving the settings',
            self::TIMEOUT,
        );

        return $confirmed;
    }

    public function reload(): void
    {
        $this->getSession()->reload();

        $this->waitForVisible('css', $this->testId('user-menu-avatar'));
        $this->navigation->openEntry($this->panel->getNavigationPath(self::PANEL));
        $this->panel->waitTillOpen(self::PANEL);
        $this->waitTillLoaded();
    }

    public function hasNoStoresHint(): bool
    {
        $this->waitTillLoaded();

        return $this->hasVisible('css', $this->testId('coreshop-settings-no-stores'), $this->getSettings());
    }

    public function getErrors(): array
    {
        return $this->visibleErrors();
    }

    private function getSettings(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId('coreshop-settings'), $this->panel->getWidget(self::PANEL), self::TIMEOUT);
    }

    private function getStoreLabel(string $store): NodeElement
    {
        return $this->waitForVisible(
            'css',
            sprintf('%s[data-coreshop-name=%s]', $this->testId('coreshop-settings-store'), json_encode($store)),
            $this->getSettings(),
            self::TIMEOUT,
        );
    }
}
