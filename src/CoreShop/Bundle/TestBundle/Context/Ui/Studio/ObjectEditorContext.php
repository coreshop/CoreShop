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
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Element\Studio\FormElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\ObjectEditorElementInterface;
use Pimcore\Model\DataObject;
use Pimcore\Model\Element\ElementInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for the data object editor of Pimcore Studio. Fields are addressed by their name in the
 * class definition, see {@see ObjectEditorElementInterface}; the fields a CoreShop field type
 * renders inside an object field are addressed with the paths of {@see FormElementInterface}
 * (`"additionalUnits[1].conversionRate" of the object field "unitDefinitions"`).
 */
final class ObjectEditorContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    // Fixtures are captured the way the transform contexts expect them (`product "Shoe"`), which
    // turns them into the object. Everything else is captured with its quotes.
    private const FIXTURE = '((?:product|variant|category|customer|customer-group|manufacturer|attribute group|attribute color|attribute value|object-instance) "[^"]+"|object-instance)';

    private bool $saved = false;

    public function __construct(
        private ObjectEditorElementInterface $objectEditor,
        private FormElementInterface $form,
    ) {
    }

    #[When('/^I open the ' . self::FIXTURE . ' in the object editor$/')]
    public function iOpenTheFixtureInTheObjectEditor(ElementInterface $object): void
    {
        $this->objectEditor->open((int) $object->getId());
    }

    #[When('/^I open the object ("[^"]+") in the object editor$/')]
    public function iOpenTheObjectInTheObjectEditor(string $path): void
    {
        $this->objectEditor->open($this->getObjectByPath($this->unquote($path)));
    }

    #[When('/^I open the ' . self::FIXTURE . ' in the data object tree$/')]
    public function iOpenTheFixtureInTheTree(ElementInterface $object): void
    {
        $this->objectEditor->openThroughTree($object->getRealFullPath(), (int) $object->getId());
    }

    #[When('/^I open the object ("[^"]+") in the data object tree$/')]
    public function iOpenTheObjectInTheTree(string $path): void
    {
        $path = $this->unquote($path);

        $this->objectEditor->openThroughTree($path, $this->getObjectByPath($path));
    }

    #[Then('the object editor should be open')]
    public function theObjectEditorShouldBeOpen(): void
    {
        $this->objectEditor->waitTillLoaded();

        Assert::true($this->objectEditor->isOpen(), 'The object editor is not open.');
    }

    #[Then('the object editor should show no errors')]
    public function theObjectEditorShouldShowNoErrors(): void
    {
        $this->objectEditor->waitTillLoaded();

        $errors = [...$this->objectEditor->getErrors(), ...$this->objectEditor->getRenderingProblems()];

        Assert::isEmpty($errors, sprintf('The object editor shows errors: "%s".', implode('", "', $errors)));
    }

    #[When('/^I open the ("[^"]+") tab of the object editor$/')]
    public function iOpenTheTabOfTheObjectEditor(string $key): void
    {
        $this->objectEditor->openTab($this->unquote($key));
    }

    #[Then('/^the object editor should have the tab ("[^"]+")$/')]
    public function theObjectEditorShouldHaveTheTab(string $key): void
    {
        $key = $this->unquote($key);
        $tabs = $this->objectEditor->getTabs();

        Assert::inArray($key, $tabs, sprintf('The object editor has no tab "%s", it has: "%s".', $key, implode('", "', $tabs)));
    }

    #[Then('/^the ("[^"]+") tab of the object editor should list (\d+) objects?$/')]
    public function theTabOfTheObjectEditorShouldListObjects(string $tab, string $count): void
    {
        $tab = $this->unquote($tab);
        $actual = $this->waitFor(
            fn (): int => $this->objectEditor->countListedObjects($tab),
            static fn (int $actual): bool => (int) $count === $actual,
        );

        Assert::same($actual, (int) $count, sprintf('The "%s" tab of the object editor should list %d objects, it lists %d.', $tab, (int) $count, $actual));
    }

    #[When('/^I open the ("[^"]+") layout tab of the object editor$/')]
    public function iOpenTheLayoutTab(string $title): void
    {
        $this->objectEditor->openLayoutTab($this->unquote($title));
    }

    #[Then('/^the object editor should have the layout tabs ("[^"]+")$/')]
    public function theObjectEditorShouldHaveTheLayoutTabs(string $titles): void
    {
        $expected = array_map('trim', explode(',', $this->unquote($titles)));
        $actual = $this->objectEditor->getLayoutTabs();

        Assert::isEmpty(
            array_diff($expected, $actual),
            sprintf('The object editor should have the layout tabs "%s", it has "%s".', implode(', ', $expected), implode(', ', $actual)),
        );
    }

    #[When('/^I set the object field ("[^"]+") to ("[^"]*")$/')]
    public function iSetTheObjectField(string $field, string $value): void
    {
        $this->objectEditor->fill($this->unquote($field), $this->unquote($value));
    }

    #[When('/^I select ("[^"]+") in the object field ("[^"]+")$/')]
    public function iSelectInTheObjectField(string $option, string $field): void
    {
        $this->form->select(FormElementInterface::SELF, $this->unquote($option), $this->objectEditor->getField($this->unquote($field)));
    }

    #[When('/^I clear the object field ("[^"]+")$/')]
    public function iClearTheObjectField(string $field): void
    {
        $field = $this->unquote($field);
        $item = $this->objectEditor->getField($field);

        if (null !== $item->find('css', '.ant-select-single')) {
            $this->objectEditor->clearSelection($field);

            return;
        }

        $this->objectEditor->fill($field, '');
    }

    #[When('/^I deselect ("[^"]+") in the object field ("[^"]+")$/')]
    public function iDeselectInTheObjectField(string $option, string $field): void
    {
        $this->form->deselect(FormElementInterface::SELF, $this->unquote($option), $this->objectEditor->getField($this->unquote($field)));
    }

    #[When('/^I switch (on|off) the object field ("[^"]+")$/')]
    public function iSwitchTheObjectField(string $state, string $field): void
    {
        $this->form->switchTo(FormElementInterface::SELF, 'on' === $state, $this->objectEditor->getField($this->unquote($field)));
    }

    #[When('/^I set ("[^"]+") of the object field ("[^"]+") to ("[^"]*")$/')]
    public function iSetPartOfTheObjectField(string $path, string $field, string $value): void
    {
        $this->form->fill($this->unquote($path), $this->unquote($value), $this->objectEditor->getField($this->unquote($field)));
    }

    #[When('/^I add a row to ("[^"]+") of the object field ("[^"]+")$/')]
    public function iAddARowToPartOfTheObjectField(string $path, string $field): void
    {
        $this->form->addRow($this->unquote($path), $this->objectEditor->getField($this->unquote($field)));
    }

    #[When('/^I remove row (\d+) from ("[^"]+") of the object field ("[^"]+")$/')]
    public function iRemoveARowFromPartOfTheObjectField(string $row, string $path, string $field): void
    {
        $this->form->removeRow($this->unquote($path), (int) $row, $this->objectEditor->getField($this->unquote($field)));
    }

    #[Then('/^there should be an object field ("[^"]+")$/')]
    public function thereShouldBeAnObjectField(string $field): void
    {
        $this->objectEditor->getField($this->unquote($field));
    }

    #[Then('/^there should be no object field ("[^"]+")$/')]
    public function thereShouldBeNoObjectField(string $field): void
    {
        $field = $this->unquote($field);

        $this->objectEditor->waitTillLoaded();

        Assert::false($this->objectEditor->hasField($field), sprintf('There is an object field "%s".', $field));
    }

    #[Then('/^the object field ("[^"]+") should be ("[^"]*")$/')]
    public function theObjectFieldShouldBe(string $field, string $value): void
    {
        $this->assertValue($this->unquote($field), FormElementInterface::SELF, $this->unquote($value));
    }

    #[Then('/^the object field ("[^"]+") should be empty$/')]
    public function theObjectFieldShouldBeEmpty(string $field): void
    {
        $this->assertValue($this->unquote($field), FormElementInterface::SELF, '');
    }

    #[Then('/^the object field ("[^"]+") should be switched (on|off)$/')]
    public function theObjectFieldShouldBeSwitched(string $field, string $state): void
    {
        $this->assertValue($this->unquote($field), FormElementInterface::SELF, $state);
    }

    #[Then('/^the object field ("[^"]+") should be labelled ("[^"]+")$/')]
    public function theObjectFieldShouldBeLabelled(string $field, string $label): void
    {
        $field = $this->unquote($field);
        $label = $this->unquote($label);

        Assert::same($this->objectEditor->getFieldLabel($field), $label, sprintf('The object field "%s" should be labelled "%s", it is labelled "%%s".', $field, $label));
    }

    #[Then('/^the object field ("[^"]+") should be read-only$/')]
    public function theObjectFieldShouldBeReadOnly(string $field): void
    {
        $field = $this->unquote($field);

        Assert::true($this->objectEditor->isReadOnly($field), sprintf('The object field "%s" can be edited.', $field));
    }

    #[Then('/^the object field ("[^"]+") should be editable$/')]
    public function theObjectFieldShouldBeEditable(string $field): void
    {
        $field = $this->unquote($field);

        Assert::false($this->objectEditor->isReadOnly($field), sprintf('The object field "%s" cannot be edited.', $field));
    }

    #[Then('/^the object field ("[^"]+") should offer ("[^"]+")$/')]
    public function theObjectFieldShouldOffer(string $field, string $option): void
    {
        $field = $this->unquote($field);
        $option = $this->unquote($option);
        $options = $this->form->getOptions(FormElementInterface::SELF, $this->objectEditor->getField($field));

        Assert::inArray($option, $options, sprintf('The object field "%s" does not offer "%s", it offers: "%s".', $field, $option, implode('", "', $options)));
    }

    #[Then('/^the object field ("[^"]+") should not offer ("[^"]+")$/')]
    public function theObjectFieldShouldNotOffer(string $field, string $option): void
    {
        $field = $this->unquote($field);
        $option = $this->unquote($option);

        Assert::false(
            in_array($option, $this->form->getOptions(FormElementInterface::SELF, $this->objectEditor->getField($field)), true),
            sprintf('The object field "%s" offers "%s".', $field, $option),
        );
    }

    #[Then('/^("[^"]+") of the object field ("[^"]+") should be ("[^"]*")$/')]
    public function partOfTheObjectFieldShouldBe(string $path, string $field, string $value): void
    {
        $this->assertValue($this->unquote($field), $this->unquote($path), $this->unquote($value));
    }

    #[Then('/^("[^"]+") of the object field ("[^"]+") should be read-only$/')]
    public function partOfTheObjectFieldShouldBeReadOnly(string $path, string $field): void
    {
        $path = $this->unquote($path);
        $field = $this->unquote($field);

        Assert::true(
            $this->form->isDisabled($path, $this->objectEditor->getField($field)),
            sprintf('"%s" of the object field "%s" can be edited.', $path, $field),
        );
    }

    #[Then('/^("[^"]+") of the object field ("[^"]+") should have (\d+) rows?$/')]
    public function partOfTheObjectFieldShouldHaveRows(string $path, string $field, string $rows): void
    {
        $path = $this->unquote($path);
        $field = $this->unquote($field);

        $actual = $this->waitFor(
            fn (): int => $this->form->countRows($path, $this->objectEditor->getField($field)),
            static fn (int $actual): bool => (int) $rows === $actual,
        );

        Assert::same($actual, (int) $rows, sprintf('"%s" of the object field "%s" should have %d rows, it has %d.', $path, $field, (int) $rows, $actual));
    }

    #[Then('/^("[^"]+") of the object field ("[^"]+") should offer ("[^"]+")$/')]
    public function partOfTheObjectFieldShouldOffer(string $path, string $field, string $option): void
    {
        $path = $this->unquote($path);
        $field = $this->unquote($field);
        $option = $this->unquote($option);
        $options = $this->form->getOptions($path, $this->objectEditor->getField($field));

        Assert::inArray($option, $options, sprintf('"%s" of the object field "%s" does not offer "%s", it offers: "%s".', $path, $field, $option, implode('", "', $options)));
    }

    #[Then('/^("[^"]+") of the object field ("[^"]+") should not offer ("[^"]+")$/')]
    public function partOfTheObjectFieldShouldNotOffer(string $path, string $field, string $option): void
    {
        $path = $this->unquote($path);
        $field = $this->unquote($field);
        $option = $this->unquote($option);

        Assert::false(
            in_array($option, $this->form->getOptions($path, $this->objectEditor->getField($field)), true),
            sprintf('"%s" of the object field "%s" offers "%s".', $path, $field, $option),
        );
    }

    #[When('I save and publish the object')]
    public function iSaveAndPublishTheObject(): void
    {
        $this->saved = $this->objectEditor->saveAndPublish();

        Assert::true($this->saved, sprintf('The object has not been saved. Studio shows: "%s".', implode('", "', $this->objectEditor->getErrors())));
    }

    #[When('I try to save and publish the object')]
    public function iTryToSaveAndPublishTheObject(): void
    {
        $this->saved = $this->objectEditor->saveAndPublish();
    }

    #[Then('the object should not have been saved')]
    public function theObjectShouldNotHaveBeenSaved(): void
    {
        Assert::false($this->saved, 'The object has been saved.');
    }

    #[Then('/^the object editor should show the error ("[^"]+")$/')]
    public function theObjectEditorShouldShowTheError(string $message): void
    {
        $message = $this->unquote($message);
        $errors = $this->objectEditor->getErrors();

        Assert::notEmpty(
            array_filter($errors, static fn (string $error): bool => str_contains($error, $message)),
            sprintf('The object editor does not show the error "%s", it shows: "%s".', $message, implode('", "', $errors)),
        );
    }

    #[When('I reload the object')]
    public function iReloadTheObject(): void
    {
        $this->objectEditor->reload();
    }

    #[Then('the object should have been saved automatically')]
    public function theObjectShouldHaveBeenSavedAutomatically(): void
    {
        Assert::true(
            $this->objectEditor->waitForAutoSave(),
            sprintf('The automatic save of the object failed. Studio shows: "%s".', implode('", "', $this->objectEditor->getErrors())),
        );
    }

    private function assertValue(string $field, string $path, string $expected): void
    {
        $item = $this->objectEditor->getField($field);

        Assert::true(
            $this->form->waitForValue($path, $expected, $item),
            sprintf(
                '%s should be "%s", but it is "%s".',
                FormElementInterface::SELF === $path ? sprintf('The object field "%s"', $field) : sprintf('"%s" of the object field "%s"', $path, $field),
                $expected,
                $this->form->getValue($path, $item),
            ),
        );
    }

    private function getObjectByPath(string $path): int
    {
        $object = DataObject::getByPath($path);

        Assert::notNull($object, sprintf('There is no data object "%s".', $path));

        return (int) $object->getId();
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(ObjectEditorContext::class, 'CoreShop\Behat\Context\Ui\Studio\ObjectEditorContext');
