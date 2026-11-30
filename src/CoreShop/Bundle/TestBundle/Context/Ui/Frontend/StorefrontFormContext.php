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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Frontend\FrontendFormElementInterface;
use Webmozart\Assert\Assert;

/**
 * Any Symfony form of the storefront, by the form's name and the paths of its fields, see
 * {@see FrontendFormElementInterface}.
 */
final class StorefrontFormContext implements Context
{
    use StepArgumentTrait;

    public function __construct(
        private FrontendFormElementInterface $form,
    ) {
    }

    /**
     * Two columns without a header: field path and value.
     *
     *   When I fill in the storefront form "coreshop" with:
     *     | customer.email   | john@example.com |
     *     | address.country  | Austria          |
     */
    #[When('/^I fill in the storefront form ("[^"]*") with:$/')]
    public function iFillInTheStorefrontFormWith(string $form, TableNode $table): void
    {
        $this->form->fillAll($this->unquote($form), $table->getRowsHash());
    }

    #[When('/^I fill in ("[^"]+") of the storefront form ("[^"]*") with ("[^"]*")$/')]
    public function iFillInTheFieldWith(string $field, string $form, string $value): void
    {
        $this->form->fill($this->unquote($form), $this->unquote($field), $this->unquote($value));
    }

    #[When('/^I submit the storefront form ("[^"]*")$/')]
    public function iSubmitTheStorefrontForm(string $form): void
    {
        $this->form->submit($this->unquote($form));
    }

    #[When('/^I submit the storefront form ("[^"]*") with the button ("[^"]+")$/')]
    public function iSubmitTheStorefrontFormWithTheButton(string $form, string $button): void
    {
        $this->form->submit($this->unquote($form), $this->unquote($button));
    }

    #[Then('/^the field ("[^"]+") of the storefront form ("[^"]*") should show the error ("[^"]+")$/')]
    public function theFieldShouldShowTheError(string $field, string $form, string $error): void
    {
        $errors = $this->form->getErrors($this->unquote($form), $this->unquote($field));

        Assert::true($this->containsError($errors, $this->unquote($error)), self::message('The field %s shows the errors: %s', $field, json_encode($errors, \JSON_UNESCAPED_UNICODE)));
    }

    #[Then('/^the field ("[^"]+") of the storefront form ("[^"]*") should show no error$/')]
    public function theFieldShouldShowNoError(string $field, string $form): void
    {
        $errors = $this->form->getErrors($this->unquote($form), $this->unquote($field));

        Assert::isEmpty($errors, self::message('The field %s shows the errors: %s', $field, json_encode($errors, \JSON_UNESCAPED_UNICODE)));
    }

    #[Then('/^the storefront form ("[^"]*") should show the error ("[^"]+")$/')]
    public function theFormShouldShowTheError(string $form, string $error): void
    {
        $errors = $this->form->getAllErrors($this->unquote($form));

        Assert::true($this->containsError($errors, $this->unquote($error)), self::message('The form %s shows the errors: %s', $form, json_encode($errors, \JSON_UNESCAPED_UNICODE)));
    }

    #[Then('/^the storefront form ("[^"]*") should show no errors$/')]
    public function theFormShouldShowNoErrors(string $form): void
    {
        $errors = $this->form->getAllErrors($this->unquote($form));

        Assert::isEmpty($errors, self::message('The form %s shows the errors: %s', $form, json_encode($errors, \JSON_UNESCAPED_UNICODE)));
    }

    #[Then('/^the field ("[^"]+") of the storefront form ("[^"]*") should have the value ("[^"]*")$/')]
    public function theFieldShouldHaveTheValue(string $field, string $form, string $value): void
    {
        Assert::same($this->form->getValue($this->unquote($form), $this->unquote($field)), $this->unquote($value));
    }

    #[Then('/^the field ("[^"]+") of the storefront form ("[^"]*") should offer ("[^"]*")$/')]
    public function theFieldShouldOffer(string $field, string $form, string $choices): void
    {
        Assert::same(implode(', ', $this->form->getChoices($this->unquote($form), $this->unquote($field))), $this->unquote($choices));
    }

    /**
     * The fields the browser asks for (`required`) before it submits the form; comma separated.
     */
    #[Then('/^the fields? ("[^"]+") of the storefront form ("[^"]*") should (not )?be required$/')]
    public function theFieldsOfTheStorefrontFormShouldBeRequired(string $fields, string $form, string $not = ''): void
    {
        foreach (array_map('trim', explode(',', $this->unquote($fields))) as $field) {
            Assert::same(
                $this->form->isRequired($this->unquote($form), $field),
                '' === $not,
                sprintf('The field "%s" of the form %s should %sbe required.', $field, $form, $not),
            );
        }
    }

    #[Then('/^the storefront form ("[^"]*") should (not )?have the field ("[^"]+")$/')]
    public function theFormShouldHaveTheField(string $form, ?string $not, string $field): void
    {
        Assert::same($this->form->hasField($this->unquote($form), $this->unquote($field)), '' === (string) $not);
    }

    /**
     * A failure message for Webmozart's assertions, which run the message through sprintf()
     * again: percent signs of the values (prices, "20% VAT") must not be read as placeholders.
     */
    private static function message(string $format, mixed ...$arguments): string
    {
        return str_replace('%', '%%', sprintf($format, ...$arguments));
    }

    /**
     * An error equal to the expected text, or matching it when it is written as `/regular expression/` (for
     * messages with quotes, which a step argument cannot hold).
     *
     * @param list<string> $errors
     */
    private function containsError(array $errors, string $expected): bool
    {
        $isPattern = strlen($expected) > 2 && str_starts_with($expected, '/') && str_ends_with($expected, '/');

        foreach ($errors as $error) {
            if ($isPattern ? 1 === preg_match($expected, $error) : $error === $expected) {
                return true;
            }
        }

        return false;
    }
}
