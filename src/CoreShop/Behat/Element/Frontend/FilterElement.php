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

namespace CoreShop\Behat\Element\Frontend;

use Behat\Mink\Element\NodeElement;
use CoreShop\Bundle\TestBundle\Page\Frontend\FrontendInteractionTrait;
use FriendsOfBehat\PageObjectExtension\Element\Element;

final class FilterElement extends Element implements FilterElementInterface
{
    use FrontendInteractionTrait;

    public function isShown(): bool
    {
        return null !== $this->getDocument()->find('css', $this->testAttribute('category-filter-submit'));
    }

    public function getConditions(): array
    {
        return array_values(array_map(
            static fn (NodeElement $condition): array => [
                'condition' => (string) $condition->getAttribute('data-test-filter-condition'),
                'type' => (string) $condition->getAttribute('data-test-filter-type'),
            ],
            $this->getDocument()->findAll('css', $this->testAttribute('filter-condition')),
        ));
    }

    public function getOffered(string $condition): array
    {
        $element = $this->condition($condition);

        if (null !== ($range = $this->rangeInputs($element))) {
            return [sprintf('%s - %s', $range[0]->getAttribute('min'), $range[0]->getAttribute('max'))];
        }

        return array_map(fn (NodeElement $option): string => $this->labelOf($option), $this->options($element));
    }

    public function getChosen(string $condition): array
    {
        $element = $this->condition($condition);

        if (null !== ($range = $this->rangeInputs($element))) {
            return [sprintf('%s - %s', $range[0]->getValue(), $range[1]->getValue())];
        }

        if (null !== ($text = $this->textInput($element))) {
            $value = (string) $text->getValue();

            return '' === $value ? [] : [$value];
        }

        $chosen = [];

        foreach ($this->options($element) as $option) {
            $input = $option->find('css', 'input');

            if (null !== $input && $input->isChecked()) {
                $chosen[] = $this->labelOf($option);
            }
        }

        return $chosen;
    }

    public function choose(string $condition, string $value): void
    {
        $element = $this->condition($condition);

        if (null !== ($range = $this->rangeInputs($element))) {
            $bounds = array_map('trim', explode(' - ', $value));

            if (2 !== count($bounds)) {
                throw new \InvalidArgumentException(sprintf('A range is chosen as "<from> - <to>", got "%s".', $value));
            }

            $this->typeInto($range[0], $bounds[0]);
            $this->typeInto($range[1], $bounds[1]);

            return;
        }

        if (null !== ($text = $this->textInput($element))) {
            $this->typeInto($text, $value);

            return;
        }

        foreach (array_map('trim', explode(',', $value)) as $label) {
            $this->setChecked($this->optionInput($element, $label), true);
        }
    }

    public function clear(string $condition, string $value): void
    {
        $element = $this->condition($condition);

        if (null !== ($text = $this->textInput($element))) {
            $this->typeInto($text, '');

            return;
        }

        foreach (array_map('trim', explode(',', $value)) as $label) {
            $this->setChecked($this->optionInput($element, $label), false);
        }
    }

    public function apply(): void
    {
        $this->clickAndNavigate($this->waitForVisible($this->testAttribute('category-filter-submit')));
    }

    private function condition(string $condition): NodeElement
    {
        $element = $this->getDocument()->find('css', $this->testAttribute('filter-condition', $condition));

        if (null === $element) {
            throw new \RuntimeException(sprintf(
                'The filter has no condition "%s", it shows %s.',
                $condition,
                json_encode($this->getConditions(), \JSON_UNESCAPED_UNICODE),
            ));
        }

        return $element;
    }

    /**
     * @return list<NodeElement> the option labels of the condition itself, not those of the inner
     *                           conditions of a nested condition
     */
    private function options(NodeElement $condition): array
    {
        $depth = count($condition->findAll('xpath', 'ancestor-or-self::*[@data-test-filter-condition]'));

        return array_values($condition->findAll('xpath', sprintf(
            './/*[@data-test-filter-option][count(ancestor::*[@data-test-filter-condition]) = %d]',
            $depth,
        )));
    }

    private function optionInput(NodeElement $condition, string $label): NodeElement
    {
        foreach ($this->options($condition) as $option) {
            $text = $this->labelOf($option);

            if ($text === $label || (string) $option->getAttribute('data-test-filter-option') === $label || (string) preg_replace('/\s*\(\d+\)$/', '', $text) === $label) {
                return $option->find('css', 'input') ?? throw new \RuntimeException(sprintf('The option "%s" has no input.', $label));
            }
        }

        throw new \RuntimeException(sprintf(
            'The filter condition offers no "%s", it offers %s.',
            $label,
            implode(', ', array_map(fn (NodeElement $option): string => $this->labelOf($option), $this->options($condition))),
        ));
    }

    /**
     * @return array{NodeElement, NodeElement}|null
     */
    private function rangeInputs(NodeElement $condition): ?array
    {
        $min = $condition->find('css', $this->testAttribute('filter-range-min'));
        $max = $condition->find('css', $this->testAttribute('filter-range-max'));

        return null !== $min && null !== $max ? [$min, $max] : null;
    }

    private function textInput(NodeElement $condition): ?NodeElement
    {
        return $condition->find('css', 'input[type="text"]');
    }

    private function labelOf(NodeElement $option): string
    {
        return $this->textOf($option);
    }
}
