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

namespace CoreShop\Behat\Service\Print;

use CoreShop\Component\Pimcore\Print\ProcessorInterface;

/**
 * The test environments have no wkhtmltopdf: when the real processor fails, the HTML that CoreShop rendered for the
 * document (invoice, shipment) becomes a minimal PDF with its text, so everything around the conversion (templates,
 * options, attachments of order mails) runs like in production.
 */
final class FallbackPdfProcessor implements ProcessorInterface
{
    public function __construct(
        private ProcessorInterface $inner,
    ) {
    }

    public function createPdfFromString(string $content, array $params): string
    {
        try {
            return $this->inner->createPdfFromString($content, $params);
        } catch (\Throwable) {
            return $this->minimalPdf(trim((string) preg_replace('/\s+/u', ' ', strip_tags($content))));
        }
    }

    private function minimalPdf(string $text): string
    {
        $text = substr(str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) iconv('UTF-8', 'ASCII//TRANSLIT', $text)), 0, 200);
        $stream = sprintf('BT /F1 10 Tf 40 800 Td (%s) Tj ET', $text);

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($stream), $stream),
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= sprintf("%d 0 obj\n%s\nendobj\n", $index + 1, $object);
        }

        $xref = strlen($pdf);
        $pdf .= sprintf("xref\n0 %d\n0000000000 65535 f \n", count($objects) + 1);

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf . sprintf("trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n", count($objects) + 1, $xref);
    }
}
