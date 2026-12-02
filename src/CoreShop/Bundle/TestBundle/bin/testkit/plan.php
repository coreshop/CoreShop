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

// CoreShop testing kit: plans a parallel Behat run per FEATURE FILE (helper of `behat.sh all`).
// Usage: php plan.php <project dir> <lanes> <durations file> [<profiles>]
//   <profiles>: comma separated Behat profiles, default TESTKIT_DEFAULT_PROFILE. Per profile the environment of
//   env.sh says where its features are (TESTKIT_PROFILE_<name>_FEATURES), which suites belong to it
//   (TESTKIT_PROFILE_<name>_SUITES, a regex) and the key prefix of its durations (TESTKIT_PROFILE_<name>_KEY_PREFIX).
//   The suites, their tag filters and paths and the profile's tag filter are read from the Behat configuration exactly
//   as Behat resolves it (behat-config.php). TESTKIT_PLAN_SKIP_MISSING=1 (groups, "everything"): a profile without
//   feature directory or Behat profile is skipped with a note instead of failing the plan.
// Output: one line per lane: "<lane> <estimated seconds> <profile>:<suite>:<feature>,<profile>:<suite>:<feature>,..."
// - Units are (profile, suite, feature file); a feature's suite is the suite whose tag filter (together with the
//   profile's filter) matches the feature tags.
// - Durations of units come from the durations file ("<key> <seconds>" lines, the key is the feature path with the
//   profile's key prefix, e.g. "ui_precision:<feature path>"); unknown units are estimated from their scenario count
//   (7 s per scenario).
// - Features that create Pimcore classes (shared var/classes) are EXCLUSIVE (TESTKIT_EXCLUSIVE_PATTERN): they never run at the same time.
//   They form one chain that is placed as a block on one lane (longest first), the other units fill the lanes
//   around it (longest processing time first onto the emptiest lane).
// - Features that create object bricks or field collections are ISOLATED (TESTKIT_ISOLATED_PATTERN): the purge hook of EVERY scenario
//   (PimcoreDaoContext::purgeBricks/purgeFieldCollections) deletes all Behat* bricks and field collections from the
//   shared var/classes, whatever lane it runs on. They run after all lanes have finished, alone; their line has
//   lane number 0.
[$_, $wt, $lanes, $durFile] = $_SERVER['argv'];
$profiles = array_filter(explode(',', $_SERVER['argv'][4] ?? (getenv('TESTKIT_DEFAULT_PROFILE') ?: 'ui_studio')));
// An unset setting gets its default; a setting set to "" stays empty (core's ui_studio has no key prefix).
$setting = static fn (string $profile, string $name, string $default = ''): string => false === getenv('TESTKIT_PROFILE_' . $profile . '_' . $name) ? $default : (string) getenv('TESTKIT_PROFILE_' . $profile . '_' . $name);
$exclusivePattern = getenv('TESTKIT_EXCLUSIVE_PATTERN') ?: 'there is a pimcore (?:class|brick|field-collection)|in the class editor|the definition has the CoreShop fields';
$isolatedPattern = getenv('TESTKIT_ISOLATED_PATTERN') ?: 'there is a pimcore (?:brick|field-collection)';
$behatConfig = getenv('TESTKIT_BEHAT_CONFIG_BASE') ?: 'behat.yml.dist';
$skipMissing = '1' === getenv('TESTKIT_PLAN_SKIP_MISSING');
require __DIR__ . '/behat-config.php';

$matches = static function (string $expression, array $tags): bool {
    foreach (explode('&&', $expression) as $conjunct) {
        $ok = false;
        foreach (explode(',', $conjunct) as $tag) {
            $tag = trim($tag);
            $neg = str_starts_with($tag, '~');
            if (isset($tags[ltrim($tag, '~@')]) !== $neg) {
                $ok = true;

                break;
            }
        }
        if (!$ok) {
            return false;
        }
    }

    return true;
};

// Scenario tags per feature file (same rules as .github/bin/behat-shard.php: outline examples count).
$scenarios = static function (string $file): array {
    $featureTags = [];
    $pending = [];
    $outline = null;
    $example = null;
    $block = [];
    $list = [];
    foreach (file($file) as $line) {
        $line = trim($line);
        if ('' === $line || str_starts_with($line, '#')) {
            continue;
        }
        if (str_starts_with($line, '@')) {
            foreach (preg_split('/\s+/', $line) as $t) {
                $pending[ltrim($t, '@')] = true;
            }

            continue;
        }
        if (str_starts_with($line, 'Feature:')) {
            $featureTags = $pending;
            $pending = [];

            continue;
        }
        if (str_starts_with($line, 'Background:') || str_starts_with($line, 'Rule:')) {
            $outline = null;
            $example = null;

            continue;
        }
        if (str_starts_with($line, 'Scenario:')) {
            $list[] = $featureTags + $pending;
            $pending = [];
            $outline = null;
            $example = null;

            continue;
        }
        if (str_starts_with($line, 'Scenario Outline:') || str_starts_with($line, 'Scenario Template:')) {
            $outline = $featureTags + $pending;
            $pending = [];
            $example = null;

            continue;
        }
        if (null !== $outline && (str_starts_with($line, 'Examples:') || str_starts_with($line, 'Scenarios:'))) {
            $example = false;
            $block = $outline + $pending;
            $pending = [];

            continue;
        }
        if (null !== $example && str_starts_with($line, '|')) {
            if (false === $example) {
                $example = $block;

                continue;
            } $list[] = $example;
        }
    }

    return [$featureTags, $list];
};

$dur = [];
foreach (is_file($durFile) ? file($durFile) : [] as $l) {
    $p = preg_split('/\s+/', trim($l));
    if (count($p) >= 2) {
        $dur[$p[0]] = (int) $p[1];
    }
}

$units = [];
foreach ($profiles as $profile) {
    $featureDir = $setting($profile, 'FEATURES');
    $missing = match (true) {
        '' === $featureDir => "no TESTKIT_PROFILE_{$profile}_FEATURES",
        !is_dir($wt . '/' . $featureDir) => "no feature directory $featureDir",
        default => null,
    };
    $resolved = null;
    if (null === $missing) {
        try {
            $resolved = testkit_behat_config($wt, $behatConfig, $profile)['config'];
        } catch (Behat\Testwork\ServiceContainer\Exception\ConfigurationLoadingException $e) {
            $missing = "no such Behat profile in $behatConfig";
        }
    }
    if (null !== $missing) {
        fwrite(\STDERR, "profile $profile: $missing" . ($skipMissing ? ", skipped\n" : "\n"));
        if ($skipMissing) {
            continue;
        }

        exit(1);
    }
    $suitePattern = '~' . str_replace('~', '\\~', $setting($profile, 'SUITES', '.*')) . '~';
    $profileFilter = $resolved['gherkin']['filters']['tags'] ?? '';
    $files = new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($wt . '/' . $featureDir)), '/\.feature$/');
    foreach ($files as $f) {
        $path = substr($f->getPathname(), strlen($wt) + 1);
        $key = $setting($profile, 'KEY_PREFIX', $profile . ':') . $path;
        [$featureTags, $list] = $scenarios($f->getPathname());
        foreach ($resolved['suites'] ?? [] as $suite => $def) {
            if (false === ($def['enabled'] ?? true) || 1 !== preg_match($suitePattern, $suite)) {
                continue;
            }
            // A suite with its own paths only sees the features below them.
            $paths = (array) ($def['settings']['paths'] ?? []);
            if ([] !== $paths && [] === array_filter($paths, static function (string $p) use ($wt, $f): bool {
                $p = str_replace('%paths.base%', $wt, $p);
                $p = realpath(str_starts_with($p, '/') ? $p : $wt . '/' . $p);

                return false !== $p && str_starts_with((string) realpath($f->getPathname()), rtrim($p, '/'));
            })) {
                continue;
            }
            $filter = implode('&&', array_filter([$profileFilter, $def['settings']['filters']['tags'] ?? null]));
            $n = count(array_filter($list, fn ($t) => $matches($filter, $t)));
            if (0 === $n) {
                continue;
            }
            $text = file_get_contents($f->getPathname());
            $exclusive = 1 === preg_match('~' . $exclusivePattern . '~', $text);
            $isolated = 1 === preg_match('~' . $isolatedPattern . '~', $text);
            $units[] = ['id' => $profile . ':' . $suite . ':' . $path, 'n' => $n, 'exclusive' => $exclusive, 'isolated' => $isolated, 'est' => $dur[$key] ?? 7 * $n];
        }
    }
}

$plan = array_fill(1, (int) $lanes, []);
$tot = array_fill(1, (int) $lanes, 0);
$isolated = array_values(array_filter($units, fn ($u) => $u['isolated']));
$exclusive = array_values(array_filter($units, fn ($u) => $u['exclusive'] && !$u['isolated']));
$free = array_values(array_filter($units, fn ($u) => !$u['exclusive'] && !$u['isolated']));
usort($exclusive, fn ($a, $b) => $b['est'] <=> $a['est']);
usort($free, fn ($a, $b) => $b['est'] <=> $a['est']);
// The exclusive chain is one block: it goes first onto lane 1.
foreach ($exclusive as $u) {
    $plan[1][] = $u;
    $tot[1] += $u['est'];
}
foreach ($free as $u) {
    $i = array_search(min($tot), $tot, true);
    $plan[$i][] = $u;
    $tot[$i] += $u['est'];
}
foreach ($plan as $i => $us) {
    echo $i, ' ', $tot[$i], ' ', implode(',', array_column($us, 'id')), "\n";
}
if ([] !== $isolated) {
    echo 0, ' ', array_sum(array_column($isolated, 'est')), ' ', implode(',', array_column($isolated, 'id')), "\n";
}
fwrite(\STDERR, sprintf("%d units (%d scenarios, %d exclusive units)\n", count($units), array_sum(array_column($units, 'n')), count($exclusive)));
