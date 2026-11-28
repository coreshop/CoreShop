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

/**
 * The CoreShop reports (widget `coreshop-reports-widget`): one tab per report, each with the
 * filters (period, store, grouping), a table of the results (below the chart of the chart
 * reports) and the CSV export. Reports are addressed by their name in lower case ("sales",
 * "abandoned carts", "payment providers"), filters by their field name (`from`, `to`, `store`,
 * `groupBy`), columns of the table by the key of their column (`salesFormatted`).
 */
interface ReportElementInterface
{
    /**
     * Opens the widget the way the main navigation opens a CoreShop widget, through Studio's
     * widget manager: no navigation entry leads to it.
     */
    public function open(): void;

    public function isOpen(): bool;

    /**
     * @return list<string> the names of the reports, in the order of the tabs
     */
    public function getReports(): array;

    /**
     * Opens the tab of the report and waits until it has loaded its data.
     */
    public function openReport(string $report): void;

    /**
     * @return list<string> the filter fields the opened report offers
     */
    public function getFilters(): array;

    /**
     * Clicks one of the period buttons ("today", "this month", "this year", "yesterday",
     * "last month", "last year"), which set the dates without filtering.
     */
    public function choosePeriod(string $period): void;

    /**
     * Sets the given filters (field => value, see {@see FormElementInterface::fill()}), clicks
     * "Filter" and waits for the new data.
     *
     * @param array<string, string> $filters
     */
    public function filter(array $filters = []): void;

    /**
     * Sorts the table by a column (its key) with a click on the header of the column (two for
     * descending).
     */
    public function sortBy(string $column, bool $descending = false): void;

    /**
     * @return list<array<string, string>> the rows of the table, column key => text
     */
    public function getRows(): array;

    /**
     * Whether the report says that there is no data.
     */
    public function isEmpty(): bool;

    /**
     * Whether the report shows a chart above its table.
     */
    public function hasChart(): bool;

    /**
     * Clicks "CSV Export" and returns what it downloads.
     */
    public function export(): string;

    /**
     * @return list<string>
     */
    public function getErrors(): array;

    /**
     * The time zone the browser formats dates in (the UI formats some dates itself).
     */
    public function getBrowserTimeZone(): string;
}
