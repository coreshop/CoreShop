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
use CoreShop\Bundle\TestBundle\Page\Studio\StudioInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

class ReportElement extends Element implements ReportElementInterface
{
    use StudioInteractionTrait;

    public const WIDGET = 'coreshop-reports-widget';

    /**
     * Report name => key of the report (its tab, its type in the API).
     */
    private const REPORTS = [
        'sales' => 'sales',
        'products' => 'products',
        'categories' => 'categories',
        'customers' => 'customers',
        'carriers' => 'carriers',
        'payment providers' => 'payment_providers',
        'carts' => 'carts',
        'abandoned carts' => 'carts_abandoned',
        'vouchers' => 'vouchers',
        'manufacturers' => 'manufacturer',
    ];

    /**
     * Period => key of its button.
     */
    private const PERIODS = [
        'today' => 'day',
        'this month' => 'month',
        'this year' => 'year',
        'yesterday' => 'day_minus',
        'last month' => 'month_minus',
        'last year' => 'year_minus',
    ];

    private const FILTERS = ['from', 'to', 'store', 'groupBy'];

    private const TIMEOUT = 20;

    private const REQUESTS = '/coreshop/report/get-data';

    /**
     * @param array<string, mixed>|\ArrayAccess<string, mixed> $minkParameters
     */
    public function __construct(
        Session $session,
        array|\ArrayAccess $minkParameters,
        private FormElementInterface $form,
    ) {
        parent::__construct($session, $minkParameters);
    }

    public function open(): void
    {
        $this->waitUntil(
            fn (): bool => (bool) $this->getWebDriver()->executeScript('return !!(window.Pimcore && window.Pimcore.container);'),
            'Studio does not expose its service container',
        );

        $this->watchRequests();
        $this->getWebDriver()->executeScript(
            'window.Pimcore.container.get("WidgetManagerActionService").openMainWidget(arguments[0]);',
            [[
                'name' => 'Reports',
                'id' => self::WIDGET,
                'component' => self::WIDGET,
                'config' => ['icon' => ['type' => 'name', 'value' => 'coreshop_nav_icon_default']],
            ]],
        );

        $this->waitForVisible('css', $this->testId('coreshop-reports'), $this->getWidget(), self::TIMEOUT);
        $this->waitTillLoaded();
    }

    public function isOpen(): bool
    {
        return $this->hasVisible('css', $this->testId('widget-content-' . self::WIDGET));
    }

    public function getReports(): array
    {
        $keys = [];

        foreach ($this->getWidget()->findAll('css', '[data-testid^="coreshop-form-tab-"]') as $tab) {
            $keys[] = substr((string) $tab->getAttribute('data-testid'), strlen('coreshop-form-tab-'));
        }

        return array_values(array_map(
            static fn (string $key): string => (string) (array_search($key, self::REPORTS, true) ?: $key),
            $keys,
        ));
    }

    public function openReport(string $report): void
    {
        $key = $this->getReportKey($report);

        $this->form->openTab($key, $this->getWidget());

        $this->waitUntil(
            fn (): bool => $key === $this->getReport()->getAttribute('data-coreshop-report'),
            sprintf('The report "%s" did not open', $report),
            self::TIMEOUT,
        );

        $this->waitTillLoaded();
    }

    public function getFilters(): array
    {
        $report = $this->getReport();

        return array_values(array_filter(
            self::FILTERS,
            fn (string $filter): bool => $this->form->hasField($filter, $report),
        ));
    }

    public function choosePeriod(string $period): void
    {
        if (!isset(self::PERIODS[$period])) {
            throw new \InvalidArgumentException(sprintf('Unknown period "%s", known are "%s".', $period, implode('", "', array_keys(self::PERIODS))));
        }

        $this->clickWhenReady($this->waitForVisible('css', $this->testId('coreshop-report-period-' . self::PERIODS[$period]), $this->getReport(), self::TIMEOUT));
    }

    public function filter(array $filters = []): void
    {
        $report = $this->getReport();

        foreach ($filters as $field => $value) {
            $this->form->fill($field, $value, $report);
        }

        $requests = $this->getStartedRequests();

        $this->interactUntil(
            fn () => $this->waitForVisible('css', $this->testId('coreshop-report-filter'), $this->getReport(), self::TIMEOUT)->click(),
            fn (): bool => $this->getStartedRequests() > $requests,
            'Filtering the report did not ask for new data',
            self::TIMEOUT,
        );

        $this->waitTillLoaded();
    }

    public function sortBy(string $column, bool $descending = false): void
    {
        $wanted = $descending ? 'descending' : 'ascending';
        $header = fn (): NodeElement => $this->waitForVisible(
            'css',
            sprintf('th[data-coreshop-column=%s]', json_encode($column)),
            $this->getReport(),
            self::TIMEOUT,
        );

        // Every click moves on: ascending, descending, not sorted.
        $this->interactUntil(
            fn () => $header()->click(),
            fn (): bool => $wanted === $header()->getAttribute('aria-sort'),
            sprintf('The report did not get sorted by "%s" %s', $column, $wanted),
            self::TIMEOUT,
            0.5,
        );
    }

    public function getRows(): array
    {
        $this->waitTillLoaded();

        /** @var list<array<string, string>> $rows */
        $rows = $this->executeOn(
            $this->getReport(),
            <<<'JS'
                return Array.from(arguments[0].querySelectorAll('[data-testid="coreshop-report-row"]')).map(
                    (row) => Object.fromEntries(Array.from(row.querySelectorAll('td[data-coreshop-column]')).map(
                        (cell) => [cell.getAttribute('data-coreshop-column'), cell.innerText.replace(/\s+/g, ' ').trim()],
                    )),
                );
                JS,
        );

        return $rows;
    }

    public function isEmpty(): bool
    {
        $this->waitTillLoaded();

        return $this->hasVisible('css', $this->testId('coreshop-report-empty'), $this->getReport());
    }

    public function hasChart(): bool
    {
        $this->waitTillLoaded();

        return null !== $this->getReport()->find('css', 'canvas');
    }

    /**
     * The button opens the export in a new window, which a headless browser turns into a
     * download nobody can look at. The window is kept from opening and the address it would
     * have loaded is fetched instead, with the session of the user.
     */
    public function export(): string
    {
        $button = $this->waitForVisible('css', $this->testId('coreshop-report-export'), $this->getReport(), self::TIMEOUT);

        $this->getWebDriver()->executeScript(
            'window.__coreshopOpened = []; window.__coreshopOpen = window.open; window.open = function (url) { window.__coreshopOpened.push(String(url)); return null; };',
        );

        try {
            $url = null;

            $this->interactUntil(
                fn () => $button->click(),
                function () use (&$url): bool {
                    $url = $this->getWebDriver()->executeScript('return window.__coreshopOpened[0] ?? null;');

                    return is_string($url);
                },
                'The export did not open anything',
                self::TIMEOUT,
            );
        } finally {
            $this->getWebDriver()->executeScript('window.open = window.__coreshopOpen;');
        }

        $response = $this->getWebDriver()->executeAsyncScript(
            'const done = arguments[arguments.length - 1]; fetch(arguments[0], {credentials: "same-origin"}).then(async (r) => done({status: r.status, body: await r.text()})).catch((e) => done({status: 0, body: String(e)}));',
            [$url],
        );

        if (200 !== (int) $response['status']) {
            throw new \RuntimeException(sprintf('The export "%s" answered with status %d: %s', $url, (int) $response['status'], substr((string) $response['body'], 0, 300)));
        }

        return (string) $response['body'];
    }

    public function getErrors(): array
    {
        return $this->visibleErrors();
    }

    public function getBrowserTimeZone(): string
    {
        return (string) $this->getWebDriver()->executeScript('return Intl.DateTimeFormat().resolvedOptions().timeZone;');
    }

    private function getReportKey(string $report): string
    {
        if (!isset(self::REPORTS[$report])) {
            throw new \InvalidArgumentException(sprintf('Unknown report "%s", known are "%s".', $report, implode('", "', array_keys(self::REPORTS))));
        }

        return self::REPORTS[$report];
    }

    private function getWidget(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId('widget-content-' . self::WIDGET), null, self::TIMEOUT);
    }

    /**
     * The report of the active tab, the others are hidden.
     */
    private function getReport(): NodeElement
    {
        return $this->waitForVisible('css', $this->testId('coreshop-report'), $this->getWidget(), self::TIMEOUT);
    }

    /**
     * Waits until the report of the active tab has its data: no request is running, the store is
     * chosen and nothing spins.
     */
    private function waitTillLoaded(): void
    {
        $this->waitUntil(
            function (): bool {
                $report = $this->getReport();

                return 'false' === $report->getAttribute('data-coreshop-loading') &&
                    $this->getStartedRequests() === $this->getFinishedRequests() &&
                    !$this->hasVisible('css', '.ant-spin-spinning', $report);
            },
            'The report did not finish loading',
            self::TIMEOUT,
        );
    }

    private function getStartedRequests(): int
    {
        return $this->countRequests(self::REQUESTS);
    }

    private function getFinishedRequests(): int
    {
        return $this->countRequests(self::REQUESTS, true);
    }
}
