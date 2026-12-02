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

namespace CoreShop\Bundle\TestBundle\Element\Frontend;

/**
 * Any Symfony form of the storefront, addressed by the form's name (the `name` attribute of
 * `<form>`, e.g. `coreshop_customer_registration`, `coreshop`) and its fields by their path in
 * the form (`customer.email`, `address.country`, `items.0.quantity`, `password.first`). The
 * path is translated into the HTML name the form renders (`coreshop_customer_registration[customer][email]`).
 * The empty name `""` addresses a form without a name whose fields have no prefix (the login
 * form: `_username`, `_password`).
 */
interface FrontendFormElementInterface
{
    /**
     * Fills a field, detecting its widget: text-like inputs and textareas take the value,
     * selects the label or value of an option (several comma separated for a multiple select),
     * a single checkbox `true`/`false` (also `yes`/`no`, `1`/`0`), expanded choices (radios,
     * checkboxes) the label or value of the option(s) to choose.
     */
    public function fill(string $form, string $field, string $value): void;

    /**
     * @param array<string, string> $values field path => value
     */
    public function fillAll(string $form, array $values): void;

    /**
     * The value as a user reads it: the text of an input, the label of the chosen option(s)
     * (comma separated), `true`/`false` for a single checkbox.
     */
    public function getValue(string $form, string $field): string;

    /**
     * Labels of the options a choice field offers (select options without the empty
     * placeholder, labels of radios and checkboxes).
     *
     * @return list<string>
     */
    public function getChoices(string $form, string $field): array;

    public function hasField(string $form, string $field): bool;

    /**
     * Whether the browser asks for the field before it submits the form (the `required` attribute).
     */
    public function isRequired(string $form, string $field): bool;

    /**
     * Validation errors shown at a field.
     *
     * @return list<string>
     */
    public function getErrors(string $form, string $field): array;

    /**
     * Every validation error shown inside the form, at fields and for the whole form.
     *
     * @return list<string>
     */
    public function getAllErrors(string $form): array;

    /**
     * Submits the form with a submit button and waits for the next page: the button of the
     * form named `$button` (a submit field like `submitOrder`, or the text of a button), the
     * first submit button of the form without one.
     */
    public function submit(string $form, ?string $button = null): void;
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FrontendFormElementInterface::class, 'CoreShop\Behat\Element\Frontend\FrontendFormElementInterface');
