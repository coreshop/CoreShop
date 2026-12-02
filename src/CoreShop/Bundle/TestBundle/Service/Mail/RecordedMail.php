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
 * A mail as the mailer got it: addresses as `email` (without names), the rendered bodies, the attachments.
 */
final class RecordedMail
{
    /**
     * @param list<string>                                     $from
     * @param list<string>                                     $to
     * @param list<string>                                     $cc
     * @param list<string>                                     $bcc
     * @param list<string>                                     $replyTo
     * @param list<array{filename: string, contentType: string}> $attachments
     */
    public function __construct(
        public readonly array $from,
        public readonly array $to,
        public readonly array $cc,
        public readonly array $bcc,
        public readonly array $replyTo,
        public readonly string $subject,
        public readonly string $html,
        public readonly string $text,
        public readonly array $attachments,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $list = static fn (string $key): array => array_values(array_map('strval', (array) ($data[$key] ?? [])));

        /** @var list<array{filename: string, contentType: string}> $attachments */
        $attachments = array_values((array) ($data['attachments'] ?? []));

        return new self(
            $list('from'),
            $list('to'),
            $list('cc'),
            $list('bcc'),
            $list('replyTo'),
            (string) ($data['subject'] ?? ''),
            (string) ($data['html'] ?? ''),
            (string) ($data['text'] ?? ''),
            $attachments,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from,
            'to' => $this->to,
            'cc' => $this->cc,
            'bcc' => $this->bcc,
            'replyTo' => $this->replyTo,
            'subject' => $this->subject,
            'html' => $this->html,
            'text' => $this->text,
            'attachments' => $this->attachments,
        ];
    }

    /**
     * Every recipient: to, cc and bcc.
     *
     * @return list<string>
     */
    public function getRecipients(): array
    {
        return array_values(array_unique([...$this->to, ...$this->cc, ...$this->bcc]));
    }

    /**
     * The text a reader sees: the HTML body without tags (or the text body), whitespace collapsed.
     */
    public function getReadableText(): string
    {
        $text = '' !== $this->html ? $this->html : $this->text;
        $text = (string) preg_replace('#<(script|style|head)\b.*?</\1>#is', ' ', $text);
        $text = (string) preg_replace('#<br\s*/?>|</p>|</div>|</tr>|</h\d>#i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * The links of the HTML body (`href` of `<a>`) and the URLs in its text, in the order they appear.
     *
     * @return list<array{href: string, text: string}>
     */
    public function getLinks(): array
    {
        $links = [];

        if (preg_match_all('#<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)</a>#is', $this->html, $matches, \PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $links[] = [
                    'href' => html_entity_decode($match[2], \ENT_QUOTES | \ENT_HTML5, 'UTF-8'),
                    'text' => trim(html_entity_decode(strip_tags($match[3]), \ENT_QUOTES | \ENT_HTML5, 'UTF-8')),
                ];
            }
        }

        if (preg_match_all('#https?://[^\s"\'<>]+#i', $this->getReadableText(), $matches)) {
            foreach ($matches[0] as $url) {
                if (!in_array($url, array_column($links, 'href'), true)) {
                    $links[] = ['href' => $url, 'text' => $url];
                }
            }
        }

        return $links;
    }

    public function describe(): string
    {
        return sprintf(
            '"%s" to %s%s%s',
            $this->subject,
            implode(', ', $this->to) ?: '(nobody)',
            [] !== $this->cc ? ' cc ' . implode(', ', $this->cc) : '',
            [] !== $this->bcc ? ' bcc ' . implode(', ', $this->bcc) : '',
        );
    }
}
