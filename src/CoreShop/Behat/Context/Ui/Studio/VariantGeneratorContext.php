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

namespace CoreShop\Behat\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Behat\Element\Studio\VariantGeneratorElementInterface;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\PollingTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Webmozart\Assert\Assert;

/**
 * Steps for the variant generator of the product that is open in the data object editor.
 */
final class VariantGeneratorContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    public function __construct(
        private VariantGeneratorElementInterface $variantGenerator,
    ) {
    }

    #[When('I open the variant generator')]
    public function iOpenTheVariantGenerator(): void
    {
        $this->variantGenerator->open();
    }

    #[When('/^I choose the attributes ("[^"]+") in the variant generator$/')]
    public function iChooseTheAttributes(string $attributes): void
    {
        foreach (array_map('trim', explode(',', $this->unquote($attributes))) as $attribute) {
            $this->variantGenerator->choose($attribute);
        }
    }

    #[When('I generate the variants')]
    public function iGenerateTheVariants(): void
    {
        $this->variantGenerator->generate();
    }

    #[When('I close the variant generator')]
    public function iCloseTheVariantGenerator(): void
    {
        $this->variantGenerator->close();
    }

    #[Then('the object editor should offer the variant generator')]
    public function theObjectEditorShouldOfferTheVariantGenerator(): void
    {
        Assert::true(
            $this->waitFor(fn (): bool => $this->variantGenerator->isOffered(), static fn (bool $offered): bool => $offered),
            'The object editor does not offer the variant generator.',
        );
    }

    #[Then('the object editor should not offer the variant generator')]
    public function theObjectEditorShouldNotOfferTheVariantGenerator(): void
    {
        // The button shows up a moment after the editor, once the classes with variants are known.
        Assert::false(
            $this->waitFor(fn (): bool => $this->variantGenerator->isOffered(), static fn (bool $offered): bool => $offered, 5),
            'The object editor offers the variant generator.',
        );
    }

    #[Then('/^the variant generator should list the attribute groups ("[^"]+")$/')]
    public function theVariantGeneratorShouldListTheAttributeGroups(string $groups): void
    {
        $expected = array_map('trim', explode(',', $this->unquote($groups)));
        $actual = $this->variantGenerator->getGroups();

        Assert::same($actual, $expected, sprintf('The variant generator should list the attribute groups "%s", it lists "%s".', implode(', ', $expected), implode(', ', $actual)));
    }

    #[Then('/^the variant generator should list the attributes ("[^"]+")$/')]
    public function theVariantGeneratorShouldListTheAttributes(string $attributes): void
    {
        $expected = array_map('trim', explode(',', $this->unquote($attributes)));
        $actual = $this->variantGenerator->getAttributes();

        Assert::same($actual, $expected, sprintf('The variant generator should list the attributes "%s", it lists "%s".', implode(', ', $expected), implode(', ', $actual)));
    }

    #[Then('the variant generator should say that the product has no attributes')]
    public function theVariantGeneratorShouldSayThatTheProductHasNoAttributes(): void
    {
        Assert::true($this->variantGenerator->saysThereAreNoAttributes(), 'The variant generator does not say that there are no attributes.');
    }

    #[Then('the variant generator should ask for an attribute of every group')]
    public function theVariantGeneratorShouldAskForAnAttributeOfEveryGroup(): void
    {
        Assert::true($this->variantGenerator->asksForEveryGroup(), 'The variant generator does not ask for an attribute of every group.');
    }

    #[Then('it should be possible to generate the variants')]
    public function itShouldBePossibleToGenerateTheVariants(): void
    {
        Assert::true($this->variantGenerator->canGenerate(), 'The variants cannot be generated.');
    }

    #[Then('it should not be possible to generate the variants')]
    public function itShouldNotBePossibleToGenerateTheVariants(): void
    {
        Assert::false($this->variantGenerator->canGenerate(), 'The variants can be generated.');
    }
}
