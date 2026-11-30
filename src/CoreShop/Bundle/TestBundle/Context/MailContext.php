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

namespace CoreShop\Bundle\TestBundle\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Mink\Session;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Service\DriverHelper;
use CoreShop\Bundle\TestBundle\Service\Mail\MailRecorderInterface;
use CoreShop\Bundle\TestBundle\Service\Mail\RecordedMail;
use CoreShop\Bundle\TestBundle\Service\Messenger\TransportConsumerInterface;
use Webmozart\Assert\Assert;

/**
 * The mails the application sent during the scenario ({@see MailRecorderInterface}: web server and Behat process).
 * Before every check the messages queued on the transports of `core_shop_test.mails.transports` are handled like a
 * worker would ({@see TransportConsumerInterface}), so mails sent by asynchronous handlers (CoreShop's notification
 * rules) are there; before every scenario the recorded mails and the queued messages of earlier scenarios are dropped.
 *
 * Mails are addressed by a recipient (to, cc or bcc) and, where a recipient gets several, by their subject.
 */
final class MailContext implements Context
{
    use StepArgumentTrait;

    /**
     * @param list<string> $transports
     */
    public function __construct(
        private MailRecorderInterface $recorder,
        private TransportConsumerInterface $consumer,
        private Session $session,
        private array $transports,
    ) {
    }

    #[BeforeScenario]
    public function forgetMails(): void
    {
        $this->consumer->discard($this->transports);
        $this->recorder->clear();
    }

    #[When('/^the queued messages are handled$/')]
    public function theQueuedMessagesAreHandled(): void
    {
        $this->consumer->consume($this->transports);
    }

    #[Then('/^no mail should have been sent$/')]
    public function noMailShouldHaveBeenSent(): void
    {
        $this->theNumberOfMailsShouldBe(0);
    }

    #[Then('/^(\d+) mails? should have been sent$/')]
    public function theNumberOfMailsShouldBe(int $count): void
    {
        $mails = $this->mails();

        Assert::count($mails, $count, sprintf('Expected %d mail(s), got %d: %s', $count, count($mails), $this->describe($mails)));
    }

    #[Then('/^(\d+) mails? should have been sent to ("[^"]+")$/')]
    public function theNumberOfMailsToShouldBe(int $count, string $recipient): void
    {
        $mails = $this->mailsTo($this->unquote($recipient), null);

        Assert::count($mails, $count, sprintf('Expected %d mail(s) to %s, got %d: %s', $count, $recipient, count($mails), $this->describe($this->recorder->getMails())));
    }

    #[Then('/^(?:a|the) mail (?:("[^"]+") )?should have been sent to ("[^"]+")$/')]
    public function aMailShouldHaveBeenSentTo(string $subject, string $recipient): void
    {
        $this->findMail($recipient, $subject);
    }

    #[Then('/^no mail (?:("[^"]+") )?should have been sent to ("[^"]+")$/')]
    public function noMailShouldHaveBeenSentTo(string $subject, string $recipient): void
    {
        $mails = $this->mailsTo($this->unquote($recipient), '' === $subject ? null : $this->unquote($subject));

        Assert::isEmpty($mails, sprintf('Expected no mail%s to %s, got: %s', '' === $subject ? '' : ' ' . $subject, $recipient, $this->describe($mails)));
    }

    /**
     * Every mail of the scenario, in any order. Columns (any subset): to, cc, bcc, from (comma separated, "" for
     * none), subject, attachments (file names, comma separated).
     */
    #[Then('/^the mails should be:$/')]
    public function theMailsShouldBe(TableNode $table): void
    {
        $mails = $this->mails();
        $expected = $table->getColumnsHash();
        $columns = [] === $expected ? [] : array_keys($expected[0]);

        $actual = array_map(fn (RecordedMail $mail): array => $this->row($mail, $columns), $mails);
        $expected = array_map(function (array $row): array {
            foreach ($row as $column => $value) {
                $row[$column] = 'subject' === $column ? $value : $this->normalizeList($value, true);
            }

            return $row;
        }, $expected);

        $sort = static function (array $rows): array {
            $rows = array_map(static fn (array $row): string => json_encode($row, \JSON_THROW_ON_ERROR), $rows);
            sort($rows);

            return $rows;
        };

        Assert::same($sort($actual), $sort($expected), sprintf("The mails differ.\nExpected: %s\nActual:   %s", json_encode($expected), json_encode($actual)));
    }

    #[Then('/^the mail (?:("[^"]+") )?to ("[^"]+") should have the subject ("[^"]*")$/')]
    public function theMailShouldHaveTheSubject(string $subject, string $recipient, string $expected): void
    {
        Assert::same($this->findMail($recipient, $subject)->subject, $this->unquote($expected));
    }

    /**
     * The text the reader sees (tags removed, whitespace collapsed); `/regex/` is matched as a regular expression.
     */
    #[Then('/^the mail (?:("[^"]+") )?to ("[^"]+") should (not )?contain ("[^"]*")$/')]
    public function theMailShouldContain(string $subject, string $recipient, string $not, string $text): void
    {
        $mail = $this->findMail($recipient, $subject);
        $readable = $mail->getReadableText();
        $text = $this->unquote($text);
        $contains = '' !== $text && $this->isRegex($text) ? 1 === preg_match($text, $readable) : str_contains($readable, $text);

        Assert::same($contains, '' === $not, sprintf('The mail %s %s "%s". Its text: %s', $mail->describe(), '' === $not ? 'does not contain' : 'contains', $text, $readable));
    }

    #[Then('/^the mail (?:("[^"]+") )?to ("[^"]+") should be sent from ("[^"]+")$/')]
    public function theMailShouldBeSentFrom(string $subject, string $recipient, string $sender): void
    {
        Assert::same($this->findMail($recipient, $subject)->from, [$this->unquote($sender)]);
    }

    #[Then('/^the mail (?:("[^"]+") )?to ("[^"]+") should have (?:the attachments ("[^"]*")|(no) attachments)$/')]
    public function theMailShouldHaveTheAttachments(string $subject, string $recipient, string $attachments, string $none = ''): void
    {
        $mail = $this->findMail($recipient, $subject);
        $actual = array_column($mail->attachments, 'filename');
        sort($actual);

        $expected = '' !== $none ? [] : $this->list($this->unquote($attachments));
        sort($expected);

        Assert::same($actual, $expected, sprintf('The mail %s has the attachments "%s".', $mail->describe(), implode(', ', $actual)));
    }

    /**
     * Opens a link of the mail in the browser: the first link whose text or address contains the given text.
     */
    #[When('/^I follow the link ("[^"]+") (?:of|in) the mail (?:("[^"]+") )?to ("[^"]+")$/')]
    public function iFollowTheLinkOfTheMail(string $link, string $subject, string $recipient): void
    {
        $mail = $this->findMail($recipient, $subject);
        $link = $this->unquote($link);

        foreach ($mail->getLinks() as $candidate) {
            if (str_contains($candidate['text'], $link) || str_contains($candidate['href'], $link)) {
                DriverHelper::waitForNavigation($this->session, fn () => $this->session->visit($candidate['href']));

                return;
            }
        }

        throw new \RuntimeException(sprintf('The mail %s has no link "%s", it has: %s', $mail->describe(), $link, json_encode($mail->getLinks())));
    }

    /**
     * @return list<RecordedMail>
     */
    private function mails(): array
    {
        $this->consumer->consume($this->transports);

        return $this->recorder->getMails();
    }

    /**
     * @return list<RecordedMail>
     */
    private function mailsTo(string $recipient, ?string $subject): array
    {
        return array_values(array_filter(
            $this->mails(),
            static fn (RecordedMail $mail): bool => in_array($recipient, $mail->getRecipients(), true) && (null === $subject || $mail->subject === $subject),
        ));
    }

    private function findMail(string $recipient, string $subject = ''): RecordedMail
    {
        $mails = $this->mailsTo($this->unquote($recipient), '' === $subject ? null : $this->unquote($subject));

        if (1 !== count($mails)) {
            throw new \RuntimeException(sprintf(
                'Expected one mail%s to %s, got %d. All mails: %s',
                '' === $subject ? '' : ' ' . $subject,
                $recipient,
                count($mails),
                $this->describe($this->recorder->getMails()),
            ));
        }

        return $mails[0];
    }

    /**
     * @param list<string> $columns
     *
     * @return array<string, string>
     */
    private function row(RecordedMail $mail, array $columns): array
    {
        $row = [];

        foreach ($columns as $column) {
            $row[$column] = match ($column) {
                'to', 'cc', 'bcc', 'from' => $this->normalizeList(implode(',', $mail->{$column}), true),
                'replyTo', 'reply-to' => $this->normalizeList(implode(',', $mail->replyTo), true),
                'subject' => $mail->subject,
                'attachments' => $this->normalizeList(implode(',', array_column($mail->attachments, 'filename')), true),
                default => throw new \InvalidArgumentException(sprintf('Unknown mail column "%s" (to, cc, bcc, from, replyTo, subject, attachments).', $column)),
            };
        }

        return $row;
    }

    private function normalizeList(string $value, bool $sorted): string
    {
        $list = $this->list($value);

        if ($sorted) {
            sort($list);
        }

        return implode(', ', $list);
    }

    /**
     * @return list<string>
     */
    private function list(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), static fn (string $entry): bool => '' !== $entry));
    }

    private function isRegex(string $text): bool
    {
        return strlen($text) > 2 && str_starts_with($text, '/') && str_ends_with($text, '/');
    }

    /**
     * @param list<RecordedMail> $mails
     */
    private function describe(array $mails): string
    {
        return [] === $mails ? '(none)' : implode('; ', array_map(static fn (RecordedMail $mail): string => $mail->describe(), $mails));
    }
}
