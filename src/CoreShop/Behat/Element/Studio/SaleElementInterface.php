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

/**
 * The sales panels of Studio (orders, quotes, carts: object listings of the Generic Data Index)
 * and the detail view of one sale (`SaleDetail`: header, info, payments, shipments, invoices,
 * customer, comments, mail correspondence, products).
 *
 * Panels are passed the way the steps capture them ("CoreShop orders panel"). Documents of an
 * order are addressed by their kind (`payment`, `shipment`, `invoice`) and their row in the table
 * of their block, starting at 1.
 */
interface SaleElementInterface
{
    /**
     * Keys of the objects the listing of a sales panel shows (the last part of their full path,
     * for orders and quotes the number), in the order of the listing.
     *
     * @return list<string>
     */
    public function getListedKeys(string $panel): array;

    /**
     * Opens the sale with the given key from the listing (double click on its row).
     */
    public function openFromList(string $panel, string $key): void;

    /**
     * Opens the sale in the given row of the listing (starting at 1), for sales without a
     * predictable key (carts).
     */
    public function openFromListAt(string $panel, int $row): void;

    /**
     * Double clicks the given row of the listing (starting at 1) while the listing reloads, i.e.
     * while the grid shows placeholder rows instead of sales: clicks the sorter of the id column
     * once (unsorted -> ascending) and holds back the data until the double click is done.
     */
    public function openFromListAtWhileReloading(string $panel, int $row): void;

    /**
     * Titles of the open tabs of sale detail views ("Order #42").
     *
     * @return list<string>
     */
    public function getOpenSaleTabs(): array;

    /**
     * Picks a preset filter of the listing by its label ("Created Today", "No Filter").
     */
    public function filterList(string $panel, string $filter): void;

    /**
     * Sorts the listing by a column, given by the key of the column (`id`, `fullpath`).
     */
    public function sortList(string $panel, string $column, bool $descending): void;

    /**
     * Clicks the "Create Order"/"Create Cart" button of the listing.
     */
    public function startCreationFromList(string $panel): void;

    /**
     * Waits until the detail view of a sale is shown and returns it.
     */
    public function getOpenedSale(): NodeElement;

    public function getOpenedSaleId(): int;

    /**
     * `order`, `quote` or `cart`.
     */
    public function getOpenedSaleType(): string;

    /**
     * The number the detail view shows in the title of the info block.
     */
    public function getNumber(): string;

    /**
     * The states of the header: `order`, `payment`, `shipping`, `invoice` => state identifier.
     *
     * @return array<string, string>
     */
    public function getStates(): array;

    /**
     * The states of the header as shown: `order`, `payment`, `shipping`, `invoice` => label
     * ("Awaiting Payment").
     *
     * @return array<string, string>
     */
    public function getStateLabels(): array;

    /**
     * A value of the header: `date`, `total`, `products`, `store`.
     */
    public function getMetric(string $metric): string;

    /**
     * Rows of a table of the detail view, every row as column key => text. Kinds: `item`,
     * `price-rule`, `payment`, `shipment`, `invoice`, `correspondence`.
     *
     * @return list<array<string, string>>
     */
    public function getRows(string $kind): array;

    /**
     * The summary below the products: key (`total`, `total_tax`, `shipping`, ..., what a credit voucher paid as
     * `voucher_credit:<code>`, `amount_to_pay`) => amount.
     *
     * @return array<string, string>
     */
    public function getSummary(): array;

    /**
     * The labels of the summary rows: key (as in getSummary()) => label as shown.
     *
     * @return array<string, string>
     */
    public function getSummaryLabels(): array;

    /**
     * @return array{name: string, email: string}
     */
    public function getCustomer(): array;

    /**
     * The formatted address of the customer block, `shipping` or `invoice`, as one line.
     */
    public function getAddress(string $type): string;

    /**
     * Titles of the entries of the state history.
     *
     * @return list<string>
     */
    public function getHistory(): array;

    /**
     * Transitions of the order workflow the info block offers.
     *
     * @return list<string>
     */
    public function getOrderTransitions(): array;

    /**
     * Applies a transition of the order workflow and confirms it.
     */
    public function applyOrderTransition(string $transition): void;

    public function reload(): void;

    /**
     * Whether the toolbar offers to create a document: `payment`, `shipment`, `invoice`.
     */
    public function canCreate(string $kind): bool;

    /**
     * Opens the dialog that creates a document (through the toolbar) and returns its content.
     */
    public function openCreation(string $kind): NodeElement;

    /**
     * Confirms the dialog that creates a document and waits until it has closed.
     */
    public function confirmCreation(string $kind): void;

    /**
     * Confirms the dialog that creates a document and returns what Studio shows instead of
     * closing it.
     *
     * @return list<string>
     */
    public function tryToConfirmCreation(string $kind): array;

    /**
     * Opens the state change dialog of a document and returns the transitions it offers.
     *
     * @return list<string>
     */
    public function getDocumentTransitions(string $kind, int $row): array;

    /**
     * Whether the state of a document can be changed at all (its state is clickable).
     */
    public function canChangeDocumentState(string $kind, int $row): bool;

    public function applyDocumentTransition(string $kind, int $row, string $transition): void;

    /**
     * Opens the detail dialog of a document and returns its fields (key => text) and, as
     * `items`, its products as "name x quantity" separated by ", ".
     *
     * @return array<string, string>
     */
    public function getDocumentDetails(string $kind, int $row): array;

    /**
     * Closes the dialog that is open (detail, state change, creation).
     */
    public function closeDialog(): void;

    /**
     * Types a number into the "Order by Number" dialog (opened through the main navigation) and
     * confirms it. Returns the messages Studio shows when no order is opened.
     *
     * @return list<string>
     */
    public function lookUpOrderNumber(string $number): array;

    public function isOrderNumberLookupOpen(): bool;

    public function addComment(string $text, bool $notifyCustomer): void;

    /**
     * @return list<array{text: string, notified: bool}>
     */
    public function getComments(): array;

    public function deleteComment(string $text): void;
}
