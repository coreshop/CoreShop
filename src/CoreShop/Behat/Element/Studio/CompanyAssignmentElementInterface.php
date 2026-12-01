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
 * The panels that assign a customer to a new or to an existing company ("Assign Customer to
 * new Company", "Assign Customer to existing Company" in the main navigation). Their form
 * (`newCompanyName`, `addressAssignmentType`, `addressAccessType`) is a schema form, set with
 * {@see FormElementInterface}.
 */
interface CompanyAssignmentElementInterface
{
    /**
     * Waits until the panel has loaded and returns it. Its step is `form`, `success` or `error`.
     */
    public function getPanel(): NodeElement;

    public function getStep(): string;

    /**
     * Submits the form and waits until the panel shows the outcome or a message.
     *
     * @return list<string> the messages Studio shows
     */
    public function submit(): array;

    /**
     * Names of the companies the "possible duplicates" warning lists.
     *
     * @return list<string>
     */
    public function getPossibleDuplicates(): array;
}
