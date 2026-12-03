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
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\ObjectEditorElementInterface;
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class StoreValuesElement extends Element implements StoreValuesElementInterface
{
    use StudioInteractionTrait;

    private const PREFIX = 'coreshop-store-values';

    private const PRICE = 'price';

    private const TIMEOUT = 20;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private ObjectEditorElementInterface $objectEditor,
        private FormElementInterface $form,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function getStores(string $field): array
    {
        $stores = [];

        foreach ($this->getWidget($field)->findAll('css', $this->testId(self::PREFIX . '-tab')) as $tab) {
            $stores[] = (string) $tab->getAttribute('data-coreshop-name');
        }

        return $stores;
    }

    public function openStore(string $field, string $store): NodeElement
    {
        $tab = $this->getTab($field, $store);

        if ('true' !== $tab->getAttribute('aria-selected')) {
            $this->clickWhenReady($tab);

            $this->waitUntil(
                fn (): bool => 'true' === $this->getTab($field, $store)->getAttribute('aria-selected'),
                sprintf('The store "%s" of the object field "%s" did not open', $store, $field),
                self::TIMEOUT,
            );
        }

        return $this->waitForVisible(
            'xpath',
            sprintf('.//*[@data-testid="%s-store"][@data-coreshop-name=%s]', self::PREFIX, $this->xpathLiteral($store)),
            $this->getWidget($field),
            self::TIMEOUT,
        );
    }

    public function setPrice(string $field, string $store, string $price): void
    {
        $this->form->setValue(self::PRICE, $price, $this->openStore($field, $store));
    }

    public function getPrice(string $field, string $store): string
    {
        return $this->form->getValue(self::PRICE, $this->openStore($field, $store));
    }

    public function getCurrency(string $field, string $store): string
    {
        return trim($this->waitForVisible('css', $this->testId(self::PREFIX . '-currency'), $this->openStore($field, $store), self::TIMEOUT)->getText());
    }

    public function isInherited(string $field, string $store): bool
    {
        return 'true' === $this->openStore($field, $store)->getAttribute('data-coreshop-inherited');
    }

    public function getUnits(string $field, string $store): array
    {
        $units = [];

        foreach ($this->openStore($field, $store)->findAll('css', $this->testId(self::PREFIX . '-unit-price')) as $row) {
            $units[] = (string) $row->getAttribute('data-coreshop-name');
        }

        return $units;
    }

    public function setUnitPrice(string $field, string $store, string $unit, string $price): void
    {
        $this->form->setValue(self::PRICE, $price, $this->getUnitRow($field, $store, $unit));
    }

    public function getUnitPrice(string $field, string $store, string $unit): string
    {
        return $this->form->getValue(self::PRICE, $this->getUnitRow($field, $store, $unit));
    }

    public function getUnitConversionRate(string $field, string $store, string $unit): string
    {
        return $this->form->getValue('conversionRate', $this->getUnitRow($field, $store, $unit));
    }

    private function getWidget(string $field): NodeElement
    {
        return $this->waitForVisible('css', $this->testId(self::PREFIX), $this->objectEditor->getField($field), self::TIMEOUT);
    }

    /**
     * The tab (the element with the tab role) of a store.
     */
    private function getTab(string $field, string $store): NodeElement
    {
        return $this->waitForVisible(
            'xpath',
            sprintf('.//*[@data-testid="%s-tab"][@data-coreshop-name=%s]/ancestor::*[@role="tab"][1]', self::PREFIX, $this->xpathLiteral($store)),
            $this->getWidget($field),
            self::TIMEOUT,
        );
    }

    private function getUnitRow(string $field, string $store, string $unit): NodeElement
    {
        return $this->waitForVisible(
            'xpath',
            sprintf('.//*[@data-testid="%s-unit-price"][@data-coreshop-name=%s]', self::PREFIX, $this->xpathLiteral($unit)),
            $this->openStore($field, $store),
            self::TIMEOUT,
        );
    }
}
