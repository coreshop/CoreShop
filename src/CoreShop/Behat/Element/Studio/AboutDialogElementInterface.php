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
 * The "About CoreShop" dialog ("CoreShop > About CoreShop" in the main navigation).
 */
interface AboutDialogElementInterface
{
    public function isOpen(): bool;

    /**
     * The version the dialog shows, once it has loaded it.
     */
    public function getVersion(): string;

    public function close(): void;
}
