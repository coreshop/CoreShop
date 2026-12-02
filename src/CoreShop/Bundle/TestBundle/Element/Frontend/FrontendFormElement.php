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

use Behat\Mink\Element\NodeElement;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class FrontendFormElement extends Element implements FrontendFormElementInterface
{
    use FrontendInteractionTrait;

    /**
     * Error texts of the storefront form themes: `.form-error-message` (`Common/theme`),
     * `.invalid-feedback` (bootstrap 5), `.alert-danger` (`Form/theme` renders errors as flash
     * messages). Only the innermost match counts.
     */
    private const ERRORS_JS = <<<'JS'
var selector = '.form-error-message, .invalid-feedback, .alert-danger';
var texts = [];
Array.prototype.forEach.call(scope.querySelectorAll(selector), function (node) {
    if (node.querySelector(selector)) {
        return;
    }
    var text = node.textContent.replace(/\s+/g, ' ').trim();
    if (text !== '' && texts.indexOf(text) === -1) {
        texts.push(text);
    }
});
return texts;
JS;

    public function fill(string $form, string $field, string $value): void
    {
        $inputs = $this->findInputs($form, $field);
        $first = $inputs[0];
        $tag = strtolower($first->getTagName());
        $type = strtolower((string) $first->getAttribute('type'));

        if ('select' === $tag) {
            $this->fillSelect($first, $value);

            return;
        }

        if ('checkbox' === $type && 1 === count($inputs) && !str_ends_with((string) $first->getAttribute('name'), '[]')) {
            $this->setChecked($first, $this->toBoolean($value));

            return;
        }

        if ('checkbox' === $type || 'radio' === $type) {
            $wanted = 'radio' === $type ? [trim($value)] : $this->split($value);

            foreach ($inputs as $input) {
                $chosen = $this->matchesAny($input, $wanted);

                if ('radio' === $type && !$chosen) {
                    continue;
                }

                $this->setChecked($input, $chosen);
            }

            $this->waitUntil(
                fn (): bool => $this->getValue($form, $field) === implode(', ', array_map(fn (NodeElement $input): string => $this->labelOf($input), array_values(array_filter($inputs, fn (NodeElement $input): bool => $this->matchesAny($input, $wanted))))),
                sprintf('The field "%s" of the form "%s" did not take "%s"', $field, $form, $value),
            );

            return;
        }

        if ('hidden' === $type) {
            $this->getSession()->executeScript(sprintf(
                'document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue.value = %s;',
                json_encode($first->getXpath()),
                json_encode($value),
            ));

            return;
        }

        $this->typeInto($first, $value);
    }

    public function fillAll(string $form, array $values): void
    {
        foreach ($values as $field => $value) {
            $this->fill($form, (string) $field, (string) $value);
        }
    }

    public function getValue(string $form, string $field): string
    {
        $inputs = $this->findInputs($form, $field);
        $first = $inputs[0];
        $tag = strtolower($first->getTagName());
        $type = strtolower((string) $first->getAttribute('type'));

        if ('select' === $tag) {
            $labels = [];

            foreach ($first->findAll('css', 'option') as $option) {
                if ($option->isSelected() && '' !== (string) $option->getAttribute('value')) {
                    $labels[] = $this->textOf($option);
                }
            }

            return implode(', ', $labels);
        }

        if ('checkbox' === $type && 1 === count($inputs) && !str_ends_with((string) $first->getAttribute('name'), '[]')) {
            return $first->isChecked() ? 'true' : 'false';
        }

        if ('checkbox' === $type || 'radio' === $type) {
            return implode(', ', array_map(
                fn (NodeElement $input): string => $this->labelOf($input),
                array_values(array_filter($inputs, static fn (NodeElement $input): bool => $input->isChecked())),
            ));
        }

        return (string) $first->getValue();
    }

    public function getChoices(string $form, string $field): array
    {
        $inputs = $this->findInputs($form, $field);
        $first = $inputs[0];

        if ('select' === strtolower($first->getTagName())) {
            $choices = [];

            foreach ($first->findAll('css', 'option') as $option) {
                if ('' !== (string) $option->getAttribute('value')) {
                    $choices[] = $this->textOf($option);
                }
            }

            return $choices;
        }

        return array_map(fn (NodeElement $input): string => $this->labelOf($input), $inputs);
    }

    public function hasField(string $form, string $field): bool
    {
        return [] !== $this->lookUpInputs($form, $field);
    }

    public function isRequired(string $form, string $field): bool
    {
        return $this->findInputs($form, $field)[0]->hasAttribute('required');
    }

    public function getErrors(string $form, string $field): array
    {
        $input = $this->findInputs($form, $field)[0];
        $names = array_values(array_unique(array_map(static fn (NodeElement $input): string => (string) $input->getAttribute('name'), $this->findInputs($form, $field))));

        // The errors of a field are rendered next to it (form_row): the largest ancestor that
        // contains no other field holds them.
        $script = <<<JS
var input = document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue;
var names = %s;
var scope = input;
var node = input.parentElement;
while (node && node.tagName !== 'FORM') {
    var other = Array.prototype.some.call(node.querySelectorAll('input[name], select[name], textarea[name]'), function (field) {
        return field.type !== 'hidden' && names.indexOf(field.name) === -1;
    });
    if (other) {
        break;
    }
    scope = node;
    node = node.parentElement;
}
%s
JS;

        return array_values((array) $this->getSession()->evaluateScript(sprintf(
            'return (function () { %s })();',
            sprintf($script, json_encode($input->getXpath()), json_encode($names), self::ERRORS_JS),
        )));
    }

    public function getAllErrors(string $form): array
    {
        $element = $this->findForm($form);

        return array_values((array) $this->getSession()->evaluateScript(sprintf(
            'return (function () { var scope = document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue; %s })();',
            json_encode($element->getXpath()),
            self::ERRORS_JS,
        )));
    }

    public function submit(string $form, ?string $button = null): void
    {
        $element = $this->findForm($form);
        $submit = null;

        if (null === $button) {
            $submit = $element->find('css', 'button[type="submit"], input[type="submit"], button:not([type])');
        } else {
            $submit = $element->find('css', sprintf('[name="%s"]', $this->htmlName($form, $button)));

            if (null === $submit) {
                foreach ($element->findAll('css', 'button, input[type="submit"]') as $candidate) {
                    if (trim((string) $candidate->getText()) === $button || $candidate->getValue() === $button) {
                        $submit = $candidate;

                        break;
                    }
                }
            }
        }

        if (null === $submit) {
            throw new \RuntimeException(sprintf('The form "%s" has no submit button%s.', $form, null === $button ? '' : sprintf(' "%s"', $button)));
        }

        $this->clickAndNavigate($submit);
    }

    /**
     * The form element. Page content forms are preferred over forms of the header with the same
     * name (the search widget of the header is a form named `coreshop` as well).
     */
    private function findForm(string $form): NodeElement
    {
        // An unnamed form (fields without a prefix, e.g. `_username` of the login form).
        $selector = '' === $form ? 'form:not([name]), form[name=""]' : sprintf('form[name="%s"]', $form);
        $found = null;

        $this->waitUntil(
            function () use ($selector, $form, &$found): bool {
                $found = $this->getDocument()->find('css', $this->testAttribute('page') . ' ' . str_replace(', ', ', ' . $this->testAttribute('page') . ' ', $selector))
                    ?? $this->getDocument()->find('css', $selector);

                if (null === $found && '' !== $form) {
                    // Forms rendered without a name attribute: the form holding its fields.
                    $field = $this->getDocument()->find('css', sprintf('[name^="%s["]', $form));
                    while (null !== $field && 'form' !== strtolower($field->getTagName())) {
                        $field = $field->getParent();
                    }
                    $found = $field;
                }

                return null !== $found;
            },
            sprintf('There is no form "%s"', $form),
        );

        /** @var NodeElement $found */
        return $found;
    }

    /**
     * @return non-empty-list<NodeElement>
     */
    private function findInputs(string $form, string $field): array
    {
        $inputs = [];

        $this->waitUntil(
            function () use ($form, $field, &$inputs): bool {
                $inputs = $this->lookUpInputs($form, $field);

                return [] !== $inputs;
            },
            sprintf('The form "%s" has no field "%s" (HTML name "%s")', $form, $field, $this->htmlName($form, $field)),
        );

        return $inputs;
    }

    /**
     * @return list<NodeElement>
     */
    private function lookUpInputs(string $form, string $field): array
    {
        $name = $this->htmlName($form, $field);
        $selector = sprintf('[name="%1$s"]:not([type="hidden"]), [name="%1$s[]"], select[name="%1$s"], textarea[name="%1$s"]', $name);

        $inputs = $this->getDocument()->findAll('css', $this->testAttribute('page') . ' ' . str_replace(', ', ', ' . $this->testAttribute('page') . ' ', $selector));

        if ([] === $inputs) {
            $inputs = $this->getDocument()->findAll('css', $selector);
        }

        if ([] === $inputs) {
            $inputs = $this->getDocument()->findAll('css', sprintf('[name="%s"]', $name));
        }

        return array_values($inputs);
    }

    /**
     * `customer.email` of the form `registration` is `registration[customer][email]`.
     */
    private function htmlName(string $form, string $field): string
    {
        $parts = preg_split('/[.\[\]]+/', $field, -1, \PREG_SPLIT_NO_EMPTY) ?: [$field];

        if ('' === $form) {
            $form = (string) array_shift($parts);
        }

        return $form . implode('', array_map(static fn (string $part): string => '[' . $part . ']', $parts));
    }

    private function fillSelect(NodeElement $select, string $value): void
    {
        $multiple = $select->hasAttribute('multiple');
        $wanted = $multiple ? $this->split($value) : [trim($value)];

        if ($multiple) {
            $this->getSession()->executeScript(sprintf(
                'Array.prototype.forEach.call(document.evaluate(%s, document, null, XPathResult.FIRST_ORDERED_NODE_TYPE, null).singleNodeValue.options, function (o) { o.selected = false; });',
                json_encode($select->getXpath()),
            ));
        }

        foreach ($wanted as $label) {
            $option = null;

            foreach ($select->findAll('css', 'option') as $candidate) {
                if ($this->textOf($candidate) === $label || (string) $candidate->getAttribute('value') === $label) {
                    $option = $candidate;

                    break;
                }
            }

            if (null === $option) {
                $offered = array_map(fn (NodeElement $option): string => $this->textOf($option), $select->findAll('css', 'option'));

                throw new \RuntimeException(sprintf('The select "%s" has no option "%s", it offers: %s', (string) $select->getAttribute('name'), $label, implode(', ', $offered)));
            }

            $select->selectOption((string) $option->getAttribute('value'), $multiple);
        }
    }

    /**
     * The label of a radio or checkbox: its `<label for>` or the label around it, else its value.
     */
    private function labelOf(NodeElement $input): string
    {
        $id = (string) $input->getAttribute('id');

        if ('' !== $id) {
            $label = $this->getDocument()->find('css', sprintf('label[for="%s"]', $id));

            if (null !== $label) {
                return $this->textOf($label);
            }
        }

        $parent = $input->getParent();

        if ('label' === strtolower($parent->getTagName())) {
            return $this->textOf($parent);
        }

        return (string) $input->getAttribute('value');
    }

    /**
     * @param list<string> $wanted
     */
    private function matchesAny(NodeElement $input, array $wanted): bool
    {
        return in_array($this->labelOf($input), $wanted, true) || in_array((string) $input->getAttribute('value'), $wanted, true);
    }

    /**
     * @return list<string>
     */
    private function split(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $part): bool => '' !== $part));
    }

    private function toBoolean(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['true', 'yes', '1', 'on', 'checked'], true);
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(FrontendFormElement::class, 'CoreShop\Behat\Element\Frontend\FrontendFormElement');
