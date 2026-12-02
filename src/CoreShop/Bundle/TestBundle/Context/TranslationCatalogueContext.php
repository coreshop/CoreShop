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
use Behat\Step\Then;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use Symfony\Component\Translation\TranslatorBagInterface;

/**
 * Completeness of the translation catalogues of the application: every message of a language (the source, usually
 * English) has a translation of its own in another language. Messages the other language only gets from the fallback
 * locale count as missing; a page in that language would show them in the fallback language.
 */
final class TranslationCatalogueContext implements Context
{
    use StepArgumentTrait;

    public function __construct(
        private TranslatorBagInterface $translator,
    ) {
    }

    #[Then('/^every ("[^"]+") message starting with ("[^"]*") in ("[^"]+") should be translated to ("[^"]+")$/')]
    public function everyMessageShouldBeTranslated(string $domain, string $prefix, string $source, string $target): void
    {
        $this->assertTranslated($domain, $prefix, $source, $target, []);
    }

    /**
     * Messages that need no translation of their own: column `key`.
     */
    #[Then('/^every ("[^"]+") message starting with ("[^"]*") in ("[^"]+") should be translated to ("[^"]+"), except:$/')]
    public function everyMessageShouldBeTranslatedExcept(string $domain, string $prefix, string $source, string $target, TableNode $table): void
    {
        $this->assertTranslated($domain, $prefix, $source, $target, array_column($table->getColumnsHash(), 'key'));
    }

    /**
     * @param list<string> $exceptions
     */
    private function assertTranslated(string $domain, string $prefix, string $source, string $target, array $exceptions): void
    {
        $domain = $this->unquote($domain);
        $prefix = $this->unquote($prefix);
        $sourceCatalogue = $this->translator->getCatalogue($this->unquote($source));
        $targetCatalogue = $this->translator->getCatalogue($this->unquote($target));

        $keys = array_filter(
            array_keys($sourceCatalogue->all($domain)),
            static fn (string $key): bool => '' === $prefix || str_starts_with($key, $prefix),
        );

        if ([] === $keys) {
            throw new \RuntimeException(sprintf('There are no "%s" messages starting with "%s" in %s.', $domain, $prefix, $source));
        }

        $missing = array_values(array_filter(
            $keys,
            static fn (string $key): bool => !$targetCatalogue->defines($key, $domain) && !in_array($key, $exceptions, true),
        ));
        sort($missing);

        if ([] !== $missing) {
            throw new \RuntimeException(sprintf(
                "%d %s message(s) have no translation in %s:\n%s",
                count($missing),
                $domain,
                $target,
                implode("\n", array_map(static fn (string $key): string => sprintf('%s: %s', $key, $sourceCatalogue->get($key, $domain)), $missing)),
            ));
        }

        $unused = array_values(array_diff($exceptions, $keys));

        if ([] !== $unused) {
            throw new \RuntimeException(sprintf('The exceptions %s are no %s messages of %s (remove them).', implode(', ', $unused), $domain, $source));
        }
    }
}
