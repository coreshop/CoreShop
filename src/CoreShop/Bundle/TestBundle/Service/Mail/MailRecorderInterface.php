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

namespace CoreShop\Bundle\TestBundle\Service\Mail;

/**
 * The mails the application handed to the Symfony mailer in the test environment, in the web server and in the
 * Behat process alike (files in the cache directory, which both share per lane).
 */
interface MailRecorderInterface
{
    /**
     * @return list<RecordedMail> oldest first
     */
    public function getMails(): array;

    public function clear(): void;
}
