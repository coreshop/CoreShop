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

namespace CoreShop\Bundle\TestBundle\Context\Ui\Studio;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Element\Studio\ClassEditorElementInterface;
use Pimcore\Model\DataObject\ClassDefinition;
use Webmozart\Assert\Assert;

/**
 * Steps for the class definition editor of Pimcore Studio, see
 * {@see ClassEditorElementInterface}. Only use it on the throwaway classes of a scenario
 * (`there is a pimcore class "Definitions"`, removed after the scenario), never on the
 * installed CoreShop classes.
 */
final class ClassEditorContext implements Context
{
    use StepArgumentTrait;

    private bool $saved = false;

    /**
     * Field type => what was wrong when it was added.
     *
     * @var array<string, string>
     */
    private array $problems = [];

    public function __construct(
        private ClassEditorElementInterface $classEditor,
    ) {
    }

    #[When('/^I open the (behat-class "[^"]+") in the class editor$/')]
    public function iOpenTheClassInTheClassEditor(ClassDefinition $class): void
    {
        $this->classEditor->open((string) $class->getName());
    }

    /**
     * One column, the ids of the field types: the menu has to offer exactly these.
     */
    #[Then('/^adding a field to ("[^"]+") should offer the CoreShop field types:$/')]
    public function addingAFieldShouldOfferTheCoreShopFieldTypes(string $parent, TableNode $table): void
    {
        $expected = array_map(static fn (array $row): string => trim($row[0]), $table->getRows());
        $offered = $this->classEditor->getOfferedCoreShopFieldTypes($this->unquote($parent));

        Assert::isEmpty(array_diff($expected, $offered), sprintf('Not offered: "%s".', implode('", "', array_diff($expected, $offered))));
        Assert::isEmpty(array_diff($offered, $expected), sprintf('Offered, but not expected: "%s".', implode('", "', array_diff($offered, $expected))));
    }

    #[When('/^I add a ("[^"]+") field to ("[^"]+") in the class editor$/')]
    public function iAddAFieldInTheClassEditor(string $type, string $parent): void
    {
        $this->classEditor->addCoreShopField($this->unquote($parent), $this->unquote($type));
    }

    /**
     * Adds a field of every type in the table (`| type | name |`, optionally a column `settings`
     * with `stack = coreshop.product; returnConcrete = true`) and names it. What goes wrong
     * on the way (no settings form, "Type not supported", the name cannot be set) is collected
     * per type and checked by "every added field should have shown its settings".
     */
    #[When('/^I add these CoreShop fields to ("[^"]+") in the class editor:$/')]
    public function iAddTheseFieldsInTheClassEditor(string $parent, TableNode $table): void
    {
        $parent = $this->unquote($parent);
        $this->problems = [];

        foreach ($table->getColumnsHash() as $row) {
            try {
                $this->classEditor->addCoreShopField($parent, $row['type']);

                $problems = $this->classEditor->getSettingsProblems();

                if (null === $this->classEditor->getSettingsType()) {
                    $problems[] = 'no settings form';
                }

                if ([] !== $problems) {
                    $this->problems[$row['type']] = implode('; ', $problems);

                    continue;
                }

                foreach (array_filter(array_map('trim', explode(';', $row['settings'] ?? ''))) as $setting) {
                    [$key, $value] = array_map('trim', explode('=', $setting, 2)) + [1 => ''];

                    $this->classEditor->setSetting($key, $value);
                }

                $this->classEditor->setSetting('title', $row['name']);
                $this->classEditor->setSetting('name', $row['name']);
            } catch (\Throwable $exception) {
                $this->problems[$row['type']] = $exception->getMessage();
            }
        }
    }

    #[Then('every added field should have shown its settings')]
    public function everyAddedFieldShouldHaveShownItsSettings(): void
    {
        Assert::isEmpty($this->problems, sprintf(
            'Not every field type could be added: %s',
            implode(' | ', array_map(static fn (string $type, string $problem): string => sprintf('%s: %s', $type, $problem), array_keys($this->problems), $this->problems)),
        ));
    }

    #[Then('/^the class editor should show the settings of a ("[^"]+") field$/')]
    public function theClassEditorShouldShowTheSettingsOfAField(string $type): void
    {
        $type = $this->unquote($type);

        Assert::isEmpty($this->classEditor->getSettingsProblems(), sprintf('The class editor shows: "%s".', implode('", "', $this->classEditor->getSettingsProblems())));
        Assert::same($this->classEditor->getSettingsType(), $type, sprintf('The class editor should show the settings of a "%s" field, it shows the ones of "%%s".', $type));
    }

    #[Then('/^the field should have the settings ("[^"]+")$/')]
    public function theFieldShouldHaveTheSettings(string $settings): void
    {
        $expected = array_map('trim', explode(',', $this->unquote($settings)));
        $actual = $this->classEditor->getSettingNames();

        Assert::isEmpty(array_diff($expected, $actual), sprintf('The field has not got the settings "%s", it has: "%s".', implode('", "', array_diff($expected, $actual)), implode('", "', $actual)));
    }

    #[When('/^I set the field setting ("[^"]+") to ("[^"]*")$/')]
    public function iSetTheFieldSetting(string $setting, string $value): void
    {
        $this->classEditor->setSetting($this->unquote($setting), $this->unquote($value));
    }

    #[When('/^I select the field ("[^"]+") in the class editor$/')]
    public function iSelectTheFieldInTheClassEditor(string $name): void
    {
        $this->classEditor->selectField($this->unquote($name));
    }

    #[Then('/^the field setting ("[^"]+") should be ("[^"]*")$/')]
    public function theFieldSettingShouldBe(string $setting, string $value): void
    {
        $setting = $this->unquote($setting);
        $value = $this->unquote($value);

        Assert::same($this->classEditor->getSetting($setting), $value, sprintf('The field setting "%s" should be "%s", it is "%%s".', $setting, $value));
    }

    #[When('I save the class definition')]
    public function iSaveTheClassDefinition(): void
    {
        $this->saved = $this->classEditor->save();

        Assert::true($this->saved, sprintf('The class has not been saved. Studio shows: "%s".', implode('", "', $this->classEditor->getErrors())));
    }

    #[When('I try to save the class definition')]
    public function iTryToSaveTheClassDefinition(): void
    {
        $this->saved = $this->classEditor->save();
    }

    #[Then('the class definition should not have been saved')]
    public function theClassDefinitionShouldNotHaveBeenSaved(): void
    {
        Assert::false($this->saved, 'The class has been saved.');
    }

    #[Then('/^the class editor should show the error ("[^"]+")$/')]
    public function theClassEditorShouldShowTheError(string $message): void
    {
        $message = $this->unquote($message);
        $errors = $this->classEditor->getErrors();

        Assert::notEmpty(
            array_filter($errors, static fn (string $error): bool => str_contains($error, $message)),
            sprintf('The class editor does not show the error "%s", it shows: "%s".', $message, implode('", "', $errors)),
        );
    }

    #[When('I reload the class definition')]
    public function iReloadTheClassDefinition(): void
    {
        $this->classEditor->reload();
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(ClassEditorContext::class, 'CoreShop\Behat\Context\Ui\Studio\ClassEditorContext');
