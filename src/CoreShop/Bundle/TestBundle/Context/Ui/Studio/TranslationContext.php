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
use CoreShop\Bundle\TestBundle\Element\Studio\MainNavigationElementInterface;
use CoreShop\Bundle\TestBundle\Element\Studio\StudioLayoutElementInterface;
use Symfony\Component\Translation\TranslatorBagInterface;

/**
 * Checks that the UI speaks the language of the user: every visible text is compared with the
 * `studio` translations (the domain Studio loads), and two kinds of texts fail:
 *
 * - raw translation keys: `coreshop_…`, dotted lowercase keys (`entity.tab.close`), snake_case
 *   words (`order_state`), names of form fields (`baseCountry`), identifiers after a prefix
 *   (`Condition: customerGroups`) and placeholders left over from interpolation (`{{count}}`);
 * - English leftovers: the English translation of a key that has a different translation in the
 *   language of the user, or none at all (a text that is also the translation of a key in the
 *   language of the user, "Name", "Filter", never counts).
 *
 * Texts that come from data (names of fixtures) are no translation keys and pass.
 */
final class TranslationContext implements Context
{
    use StepArgumentTrait;

    private const DOMAIN = 'studio';

    private const SOURCE_LOCALE = 'en';

    private const RAW_KEY_PATTERNS = [
        '/^coreshop[._-][\w.-]*$/i',
        '/^[a-z][a-z0-9-]*(\.[a-z0-9_-]+)+$/',
        '/^[a-z]+(_[a-z0-9]+)+$/',
        '/\{\{\s*[\w.]+\s*\}\}/',
        // the name of a form field instead of its label ("baseCountry")
        '/^[a-z]+(?:[A-Z][a-z0-9]*)+$/',
        // an identifier after a translated prefix ("Condition: customerGroups")
        '/^[^:]+:\s+[a-z]+(?:[A-Z_][a-z0-9]+)+$/',
    ];

    /**
     * @var array<string, array<string, string>> locale => English text => key
     */
    private array $englishLeftovers = [];

    public function __construct(
        private StudioLayoutElementInterface $layout,
        private MainNavigationElementInterface $mainNavigation,
        private TranslatorBagInterface $translator,
    ) {
    }

    #[Then('/^the active tab should be translated to ("[a-z]{2}")$/')]
    public function theActiveTabShouldBeTranslatedTo(string $locale): void
    {
        $this->assertTranslated($this->layout->getVisibleTexts(), $this->unquote($locale), 'The active tab');
    }

    /**
     * The table lists texts that are allowed although they look like a key or like English, one per
     * row (an identifier the UI shows on purpose).
     */
    #[Then('/^the active tab should be translated to ("[a-z]{2}"), except for:$/')]
    public function theActiveTabShouldBeTranslatedToExceptFor(string $locale, TableNode $table): void
    {
        $texts = array_values(array_diff($this->layout->getVisibleTexts(), $table->getColumn(0)));

        $this->assertTranslated($texts, $this->unquote($locale), 'The active tab');
    }

    #[Then('/^the ("[^"]+") navigation entry should be translated to ("[a-z]{2}")$/')]
    public function theNavigationEntryShouldBeTranslatedTo(string $path, string $locale): void
    {
        $path = $this->unquote($path);
        $labels = [];

        foreach ($this->mainNavigation->getLeafPaths(array_map('trim', explode('>', $path))) as $leaf) {
            foreach (explode(' > ', $leaf) as $label) {
                $labels[$label] = $label;
            }
        }

        $this->assertTranslated(array_values($labels), $this->unquote($locale), sprintf('The navigation entry "%s"', $path));
    }

    /**
     * @param list<string> $texts
     */
    private function assertTranslated(array $texts, string $locale, string $what): void
    {
        if ([] === $texts) {
            throw new \RuntimeException(sprintf('%s shows no text at all.', $what));
        }

        $leftovers = $this->getEnglishLeftovers($locale);
        $problems = [];

        foreach ($texts as $text) {
            foreach (self::RAW_KEY_PATTERNS as $pattern) {
                if (1 === preg_match($pattern, $text)) {
                    $problems[] = sprintf('"%s" looks like a translation key', $text);

                    continue 2;
                }
            }

            if (isset($leftovers[$text])) {
                $problems[] = sprintf('"%s" is the English text of "%s"', $text, $leftovers[$text]);
            }
        }

        if ([] !== $problems) {
            throw new \RuntimeException(sprintf(
                "%s is not translated to \"%s\":\n  %s\nAll texts: %s",
                $what,
                $locale,
                implode("\n  ", $problems),
                implode(' | ', $texts),
            ));
        }
    }

    /**
     * @return array<string, string> English text => key
     */
    private function getEnglishLeftovers(string $locale): array
    {
        if (isset($this->englishLeftovers[$locale])) {
            return $this->englishLeftovers[$locale];
        }

        $english = $this->translator->getCatalogue(self::SOURCE_LOCALE)->all(self::DOMAIN);
        $translated = $this->translator->getCatalogue($locale)->all(self::DOMAIN);
        $translatedTexts = array_flip(array_map('strval', $translated));
        $leftovers = [];

        foreach ($english as $key => $text) {
            $text = trim((string) $text);

            if ('' === $text || (isset($translated[$key]) && trim((string) $translated[$key]) === $text)) {
                continue;
            }

            // The same text is a correct translation of another key ("Filter", "Name").
            if (isset($translatedTexts[$text])) {
                continue;
            }

            $leftovers[$text] = isset($translated[$key]) ? (string) $key : sprintf('%s, which has no "%s" translation', $key, $locale);
        }

        return $this->englishLeftovers[$locale] = $leftovers;
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(TranslationContext::class, 'CoreShop\Behat\Context\Ui\Studio\TranslationContext');
