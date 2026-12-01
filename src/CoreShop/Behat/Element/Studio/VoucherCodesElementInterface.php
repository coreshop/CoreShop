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
 * The "Voucher Codes" tab of an opened cart price rule.
 */
interface VoucherCodesElementInterface
{
    /**
     * Opens the tab and waits for the list of codes.
     */
    public function open(): void;

    /**
     * Fills in and confirms the "create voucher code" dialog. Returns whether the code has
     * been created (the dialog closed).
     */
    public function createCode(string $code): bool;

    /**
     * Fills in and confirms the "generate voucher codes" dialog.
     *
     * @param array<string, string> $options further fields of the dialog: format, prefix, suffix, hyphensOn
     */
    public function generateCodes(int $amount, int $length, array $options = []): void;

    /**
     * @return list<string>
     */
    public function getCodes(): array;

    public function hasCode(string $code, ?bool $expected = null): bool;

    public function deleteCode(string $code): void;

    public function canExport(): bool;

    /**
     * Clicks "export" and returns the CSV the export delivers.
     */
    public function export(): string;

    /**
     * @return list<string>
     */
    public function getErrors(): array;
}
