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
use CoreShop\Bundle\TestBundle\Element\Studio\EntityManagerElementInterface;
use Webmozart\Assert\Assert;

/**
 * Steps for the list/detail UI of the CoreShop resource panels: creating, opening, saving,
 * reloading, closing and deleting entries.
 */
final class EntityManagerContext implements Context
{
    use PollingTrait;
    use StepArgumentTrait;

    private ?bool $saved = null;

    /**
     * Errors Studio showed for the last attempt to save. They are messages that disappear after
     * a few seconds, so they are collected when they show up, not when a step asks for them.
     *
     * @var list<string>
     */
    private array $saveErrors = [];

    public function __construct(
        private EntityManagerElementInterface $entityManager,
    ) {
    }

    #[When('/^I create ("[^"]+") in the (CoreShop [a-z ]+ panel)$/')]
    public function iCreateAnEntry(string $name, string $panel): void
    {
        $name = $this->unquote($name);

        $this->entityManager->createEntry($panel, $name);
    }

    #[When('/^I try to create ("[^"]+") in the (CoreShop [a-z ]+ panel)$/')]
    public function iTryToCreateAnEntry(string $name, string $panel): void
    {
        $name = $this->unquote($name);

        $this->entityManager->submitCreateDialog($panel, $name);
    }

    #[When('/^I try to create an entry without a name in the (CoreShop [a-z ]+ panel)$/')]
    public function iTryToCreateAnEntryWithoutName(string $panel): void
    {
        $this->entityManager->submitCreateDialog($panel, '');
    }

    #[Then('/^the dialog should tell me ("[^"]+")$/')]
    public function theDialogShouldTellMe(string $message): void
    {
        $message = $this->unquote($message);

        Assert::true($this->entityManager->isCreateDialogOpen(), 'The dialog is not open any more.');

        $errors = $this->waitFor(
            fn (): array => $this->entityManager->getCreateDialogErrors(),
            static fn (array $errors): bool => in_array($message, $errors, true),
        );

        Assert::inArray($message, $errors, sprintf('The dialog does not show "%s", it shows: "%s".', $message, implode('", "', $errors)));
    }

    #[When('I cancel the dialog')]
    public function iCancelTheDialog(): void
    {
        $this->entityManager->cancelCreateDialog();
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should have ("[^"]+") opened$/')]
    public function thePanelShouldHaveAnOpenTab(string $panel, string $name): void
    {
        $name = $this->unquote($name);

        Assert::true(
            $this->entityManager->hasOpenTab($panel, $name, true),
            sprintf('The %s has no open tab "%s".', $panel, $name),
        );
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should not have ("[^"]+") opened$/')]
    public function thePanelShouldNotHaveAnOpenTab(string $panel, string $name): void
    {
        $name = $this->unquote($name);

        Assert::false(
            $this->entityManager->hasOpenTab($panel, $name, false),
            sprintf('The %s still has the tab "%s" open.', $panel, $name),
        );
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should list ("[^"]+")$/')]
    public function thePanelShouldList(string $panel, string $name): void
    {
        $name = $this->unquote($name);

        Assert::true(
            $this->entityManager->hasEntry($panel, $name, true),
            sprintf('The %s does not list "%s".', $panel, $name),
        );
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should not list ("[^"]+")$/')]
    public function thePanelShouldNotList(string $panel, string $name): void
    {
        $name = $this->unquote($name);

        Assert::false(
            $this->entityManager->hasEntry($panel, $name, false),
            sprintf('The %s lists "%s".', $panel, $name),
        );
    }

    #[Then('/^the (CoreShop [a-z ]+ panel) should list ("[^"]+") in the group ("[^"]+")$/')]
    public function thePanelShouldListInGroup(string $panel, string $name, string $group): void
    {
        $name = $this->unquote($name);
        $group = $this->unquote($group);

        // The list is rendered anew while it reloads (after a drop, for instance): a node read in
        // the middle of that is gone, read again.
        $actual = $this->waitFor(
            function () use ($panel, $name): ?string {
                try {
                    return $this->entityManager->getGroupOfEntry($panel, $name);
                } catch (\Facebook\WebDriver\Exception\StaleElementReferenceException|\Behat\Mink\Exception\DriverException) {
                    return null;
                }
            },
            static fn (?string $actual): bool => $group === $actual,
        );

        Assert::same($actual, $group, sprintf('The %s lists "%s" in the group "%s", not in "%s".', $panel, $name, (string) $actual, $group));
    }

    #[When('/^I reload the list of the (CoreShop [a-z ]+ panel)$/')]
    public function iReloadTheList(string $panel): void
    {
        $this->entityManager->reloadList($panel);
    }

    #[When('/^I open ("[^"]+") in the (CoreShop [a-z ]+ panel)$/')]
    public function iOpenAnEntry(string $name, string $panel): void
    {
        $name = $this->unquote($name);

        $this->entityManager->openEntry($panel, $name);
    }

    #[When('/^I close ("[^"]+") in the (CoreShop [a-z ]+ panel)$/')]
    public function iCloseAnEntry(string $name, string $panel): void
    {
        $name = $this->unquote($name);

        $this->entityManager->closeTab($panel, $name);
    }

    /**
     * Clicks the close button of the tab; unlike "I close …" a question about unsaved changes stays
     * open.
     */
    #[When('/^I try to close ("[^"]+") in the (CoreShop [a-z ]+ panel)$/')]
    public function iTryToCloseInThePanel(string $name, string $panel): void
    {
        $this->entityManager->clickCloseOfTab($panel, $this->unquote($name));
    }

    #[When('/^I switch to ("[^"]+") in the (CoreShop [a-z ]+ panel)$/')]
    public function iSwitchToInThePanel(string $name, string $panel): void
    {
        $this->entityManager->activateTab($panel, $this->unquote($name));
    }

    #[When('I try to reload the opened entry')]
    public function iTryToReloadTheOpenedEntry(): void
    {
        $this->entityManager->clickReload();
    }

    #[Then('I should be asked whether to discard the changes')]
    public function iShouldBeAskedWhetherToDiscardTheChanges(): void
    {
        Assert::true(
            $this->waitFor(fn (): bool => $this->entityManager->isDiscardQuestionShown(), static fn (bool $shown): bool => $shown),
            'Studio does not ask whether to discard the changes.',
        );
    }

    #[When('I keep the changes')]
    public function iKeepTheChanges(): void
    {
        $this->entityManager->answerDiscardQuestion(false);
    }

    #[When('I discard the changes')]
    public function iDiscardTheChanges(): void
    {
        $this->entityManager->answerDiscardQuestion(true);
    }

    #[When('/^I drag ("[^"]+") onto the group ("[^"]+") in the (CoreShop [a-z ]+ panel)$/')]
    public function iDragOntoTheGroup(string $name, string $group, string $panel): void
    {
        $this->entityManager->dragEntryOntoGroup($panel, $this->unquote($name), $this->unquote($group));
    }

    #[When('/^I drag ("[^"]+") from the (CoreShop [a-z ]+ panel) onto the ("[^"]+") field of the (CoreShop [a-z ]+ panel)$/')]
    public function iDragOntoTheField(string $name, string $panel, string $field, string $targetPanel): void
    {
        $this->entityManager->dragEntryOntoField($panel, $this->unquote($name), $targetPanel, $this->unquote($field));
    }

    #[When('/^I save the opened entry of the (CoreShop [a-z ]+ panel)$/')]
    public function iSaveTheOpenedEntryOfThePanel(string $panel): void
    {
        Assert::true($this->entityManager->saveInPanel($panel), sprintf('The opened entry of the %s has not been saved.', $panel));
    }

    #[Then('/^the opened entry of the (CoreShop [a-z ]+ panel) should have unsaved changes$/')]
    public function theOpenedEntryOfThePanelShouldHaveUnsavedChanges(string $panel): void
    {
        Assert::true($this->entityManager->hasUnsavedChangesInPanel($panel), sprintf('The opened entry of the %s has no unsaved changes.', $panel));
    }

    #[When('/^I delete ("[^"]+") in the (CoreShop [a-z ]+ panel)$/')]
    public function iDeleteAnEntry(string $name, string $panel): void
    {
        $name = $this->unquote($name);

        $this->entityManager->deleteEntry($panel, $name);
    }

    #[When('I save the opened entry')]
    public function iSaveTheOpenedEntry(): void
    {
        $this->iTryToSaveTheOpenedEntry();

        if (!$this->saved) {
            throw new \RuntimeException(sprintf(
                'The opened entry has not been saved, Studio shows: "%s".',
                implode('", "', $this->saveErrors),
            ));
        }
    }

    #[When('I try to save the opened entry')]
    public function iTryToSaveTheOpenedEntry(): void
    {
        $this->saved = $this->entityManager->save();

        // The message that says why saving failed shows up a moment later.
        $this->saveErrors = $this->saved ? [] : $this->waitFor(
            fn (): array => $this->entityManager->getErrors(),
            static fn (array $errors): bool => [] !== $errors,
            5,
        );
    }

    #[Then('the opened entry should not have been saved')]
    public function theOpenedEntryShouldNotHaveBeenSaved(): void
    {
        Assert::false($this->saved, 'The opened entry has been saved.');
        Assert::true($this->entityManager->hasUnsavedChanges(), 'The opened entry has no unsaved changes any more.');
    }

    #[Then('the opened entry should have unsaved changes')]
    public function theOpenedEntryShouldHaveUnsavedChanges(): void
    {
        Assert::true($this->entityManager->hasUnsavedChanges(), 'The opened entry has no unsaved changes.');
    }

    #[Then('the opened entry should have no unsaved changes')]
    public function theOpenedEntryShouldHaveNoUnsavedChanges(): void
    {
        Assert::false($this->entityManager->hasUnsavedChanges(), 'The opened entry has unsaved changes.');
    }

    #[Then('/^I should see the error ("[^"]+")$/')]
    public function iShouldSeeTheError(string $message): void
    {
        $message = $this->unquote($message);
        $seen = $this->saveErrors;

        $contains = static fn (array $errors): bool => [] !== array_filter(
            $errors,
            static fn (string $error): bool => str_contains($error, $message),
        );

        $this->waitFor(
            function () use (&$seen): array {
                $seen = array_values(array_unique([...$seen, ...$this->entityManager->getErrors()]));

                return $seen;
            },
            $contains,
        );

        Assert::true($contains($seen), sprintf('Studio did not show the error "%s", it showed: "%s".', $message, implode('", "', $seen)));
    }

    #[When('I reload the opened entry')]
    public function iReloadTheOpenedEntry(): void
    {
        $this->entityManager->reload();
    }

    #[When('/^I switch the editing language to "([A-Za-z_]+)"$/')]
    public function iSwitchTheEditingLanguage(string $locale): void
    {
        $this->entityManager->switchLocale($locale);
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(EntityManagerContext::class, 'CoreShop\Behat\Context\Ui\Studio\EntityManagerContext');
