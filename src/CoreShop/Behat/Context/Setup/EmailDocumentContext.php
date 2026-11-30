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

namespace CoreShop\Behat\Context\Setup;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use CoreShop\Bundle\FrontendBundle\Controller\MailController;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use Pimcore\Model\Document;
use Pimcore\Model\Document\Email;
use Pimcore\Tool;
use Webmozart\Assert\Assert;

final class EmailDocumentContext implements Context
{
    public function __construct(
        private SharedStorageInterface $sharedStorage,
    ) {
    }

    #[Given('/^the site has an email document "([^"]+)"$/')]
    public function theSiteHasAnEmailDocument(string $key): void
    {
        $emailDocument = new Email();
        $emailDocument->setKey($key);
        $emailDocument->setParentId(1);
        $emailDocument->setPublished(true);
        $emailDocument->save();

        $this->sharedStorage->set('email_document', $emailDocument);
    }

    /**
     * An email document like those of the installation (FrontendBundle's `MailController::mailAction`, the text in the
     * wysiwyg editable `text`), sent from shop@example.com. Subject and text are Twig templates of the mail parameters
     * (`{{ firstname }}`, `{{ orderNumber }}`, `{{ resetLink }}`, ...). Missing folders are created; a first path
     * segment that is a language of the site is the document's language (property `language`).
     */
    #[Given('/^the site has the mail document "([^"]+)" with the subject "([^"]*)" and the text "(.*)"$/')]
    public function theSiteHasTheMailDocument(string $path, string $subject, string $text): void
    {
        $parentPath = dirname($path);
        $parent = '/' === $parentPath ? Document::getById(1) : Document::getByPath($parentPath);

        if (!$parent instanceof Document) {
            $parent = Document\Service::createFolderByPath($parentPath);
        }

        $language = explode('/', trim($path, '/'))[0];

        $emailDocument = new Email();
        $emailDocument->setKey(basename($path));
        $emailDocument->setParent($parent);
        $emailDocument->setController(MailController::class . '::mailAction');
        $emailDocument->setSubject($subject);
        $emailDocument->setFrom('shop@example.com');
        $emailDocument->setRawEditable('text', 'wysiwyg', $text);
        $emailDocument->setMissingRequiredEditable(false);
        $emailDocument->setPublished(true);

        if (in_array($language, Tool::getValidLanguages(), true)) {
            $emailDocument->setProperty('language', 'text', $language, false, true);
        }

        $emailDocument->save();

        $this->sharedStorage->set('email_document', $emailDocument);
    }

    /**
     * Fields of an email document: to, cc, bcc, from, replyTo, subject (addresses comma separated).
     */
    #[Given('/^the mail document "([^"]+)" has these values:$/')]
    public function theMailDocumentHasTheseValues(string $path, TableNode $table): void
    {
        $emailDocument = Document::getByPath($path);
        Assert::isInstanceOf($emailDocument, Email::class, sprintf('There is no email document "%s".', $path));

        foreach ($table->getRowsHash() as $field => $value) {
            match ((string) $field) {
                'to' => $emailDocument->setTo($value),
                'cc' => $emailDocument->setCc($value),
                'bcc' => $emailDocument->setBcc($value),
                'from' => $emailDocument->setFrom($value),
                'replyTo' => $emailDocument->setReplyTo($value),
                'subject' => $emailDocument->setSubject($value),
                default => throw new \InvalidArgumentException(sprintf('Unknown field "%s" of an email document (to, cc, bcc, from, replyTo, subject).', $field)),
            };
        }

        $emailDocument->save();
    }
}
