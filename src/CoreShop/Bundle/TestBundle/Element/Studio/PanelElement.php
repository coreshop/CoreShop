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
use CoreShop\Bundle\TestBundle\Registry\PanelRegistryInterface;
use FriendsOfBehat\PageObjectExtension\Element\Element;

/**
 * The panels come from the {@see PanelRegistryInterface} (`core_shop_test.studio.panels`): every bundle
 * registers the panels of its navigation entries there.
 */
class PanelElement extends Element implements PanelElementInterface
{
    use StudioInteractionTrait;

    /**
     * How long a panel has to stay without loading indicators and open requests to count as loaded.
     */
    private const SETTLE_SECONDS = 0.5;

    private PanelRegistryInterface $panels;

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        PanelRegistryInterface $panels,
        array|\ArrayAccess $minkParameters = [],
    ) {
        parent::__construct($session, $minkParameters);

        $this->panels = $panels;
    }

    public function getNavigationPath(string $panel): array
    {
        return $this->panels->get($this->getPanelName($panel))['path'];
    }

    public function getWidgetId(string $panel): string
    {
        return $this->panels->get($this->getPanelName($panel))['widget'];
    }

    public function waitTillOpen(string $panel): void
    {
        $this->getWidget($panel);
    }

    public function isOpen(string $panel): bool
    {
        return $this->hasVisible('css', $this->getWidgetSelector($panel));
    }

    /**
     * Loaded: no skeleton or spinner in the panel and no request of the page without an answer,
     * for half a second in a row. A panel that has just been opened shows neither before its
     * effects send their requests, and the error of a failing request shows up only after its
     * answer: "no skeleton" alone passes before anything has been loaded.
     */
    public function waitTillLoaded(string $panel): void
    {
        $widget = $this->getWidget($panel);
        $this->watchRequests();
        $quietSince = null;

        $this->waitUntil(
            function () use ($widget, &$quietSince): bool {
                $busy = $this->hasVisible('css', '.ant-skeleton, .ant-spin-spinning', $widget) ||
                    $this->countRequests('') !== $this->countRequests('', true);

                if ($busy) {
                    $quietSince = null;

                    return false;
                }

                $quietSince ??= microtime(true);

                return microtime(true) - $quietSince >= self::SETTLE_SECONDS;
            },
            sprintf('The CoreShop %s panel did not finish loading', $panel),
        );
    }

    public function hasMissingFolderHint(string $panel): bool
    {
        $widget = $this->getWidget($panel);
        $hint = '[data-testid$="-listing-no-folder"]';

        $this->waitUntil(
            fn (): bool => $this->hasVisible('css', $hint, $widget) || $this->hasVisible('css', '[data-testid$="-listing"]', $widget),
            sprintf('The CoreShop %s panel shows neither an object listing nor a hint', $panel),
        );

        return $this->hasVisible('css', $hint, $widget);
    }

    public function hasListedObject(string $panel, string $key, ?bool $expected = null): bool
    {
        $listing = $this->waitForVisible('css', '[data-testid$="-listing"]', $this->getWidget($panel));

        // Studio's grid marks its rows with "row-{n}"; the full path column ends with the key.
        // Object keys are unique regardless of case, and fixtures tend to lowercase them.
        $isListed = function () use ($listing, $key): bool {
            if ($this->hasVisible('css', '.ant-skeleton, .ant-spin-spinning', $listing)) {
                return false;
            }

            foreach ($listing->findAll('css', 'tr[data-testid^="row-"]') as $row) {
                if (1 === preg_match(sprintf('~/%s(\s|$)~i', preg_quote($key, '~')), $row->getText())) {
                    return true;
                }
            }

            return false;
        };

        if (null === $expected) {
            return $isListed();
        }

        try {
            $this->waitUntil(static fn (): bool => $expected === $isListed(), 'The listing did not change', 20);
        } catch (\RuntimeException) {
            return !$expected;
        }

        return $expected;
    }

    public function getErrors(): array
    {
        return $this->visibleErrors();
    }

    public function getWidget(string $panel): NodeElement
    {
        return $this->waitForVisible('css', $this->getWidgetSelector($panel));
    }

    private function getWidgetSelector(string $panel): string
    {
        return $this->testId('widget-content-' . $this->getWidgetId($panel));
    }

    /**
     * Steps pass the panel as written in the feature: "CoreShop countries panel" is the panel "countries".
     */
    private function getPanelName(string $panel): string
    {
        return (string) preg_replace('/^coreshop | panel$/', '', strtolower(trim($panel)));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(PanelElement::class, 'CoreShop\Behat\Element\Studio\CoreShopPanelElement');
