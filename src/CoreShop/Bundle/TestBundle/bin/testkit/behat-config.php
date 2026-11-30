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

// CoreShop testing kit: the configuration of a Behat profile exactly as Behat resolves it (imports, the `default`
// profile under every other profile, BEHAT_PARAMS, every extension's configuration tree with its defaults), without
// booting the app. Used by plan.php (suites and tag filters of a profile) and by `coreshop-testkit behat-config`.
//
// Usage: php behat-config.php <project dir> <behat config file> <profile> [json|suites]
//   json    (default) {"extensions": [activated extension classes in load order], "config": {processed configuration}}
//   suites  one line per suite: "<suite> <tag filter of the suite>"
//
// As a library (require it): testkit_behat_config($projectDir, $configFile, $profile) returns the same array.

use Behat\Behat\ApplicationFactory;
use Behat\Testwork\ServiceContainer\Configuration\ConfigurationLoader;
use Behat\Testwork\ServiceContainer\ContainerLoader;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @return array{extensions: list<string>, config: array<string, mixed>}
 */
function testkit_behat_config(string $projectDir, string $configFile, string $profile): array
{
    require_once $projectDir . '/vendor/autoload.php';

    $cwd = getcwd();
    chdir($projectDir);

    try {
        // Behat's own default extensions, as `vendor/bin/behat` activates them.
        $factory = new ApplicationFactory();
        $extensionManager = new ExtensionManager((new ReflectionMethod($factory, 'getDefaultExtensions'))->invoke($factory));
        $configs = (new ConfigurationLoader('BEHAT_PARAMS', $configFile))->loadConfiguration($profile);

        $container = new ContainerBuilder();
        $container->setParameter('paths.base', $projectDir);
        $loader = new ContainerLoader($extensionManager);
        $configs = (new ReflectionMethod($loader, 'initializeExtensions'))->invoke($loader, $container, $configs);
        /** @var array<string, mixed> $config */
        $config = (new ReflectionMethod($loader, 'processConfig'))->invoke($loader, $configs);

        return ['extensions' => $extensionManager->getExtensionClasses(), 'config' => $config];
    } finally {
        if (false !== $cwd) {
            chdir($cwd);
        }
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    [$_, $projectDir, $configFile, $profile] = $_SERVER['argv'] + [null, null, null, 'default'];
    if (null === $projectDir || null === $configFile) {
        fwrite(\STDERR, "usage: php behat-config.php <project dir> <behat config file> <profile> [json|suites]\n");
        exit(1);
    }
    $resolved = testkit_behat_config((string) realpath($projectDir), $configFile, $profile);
    if ('suites' === ($_SERVER['argv'][4] ?? 'json')) {
        foreach ($resolved['config']['suites'] ?? [] as $name => $suite) {
            echo $name, ' ', $suite['settings']['filters']['tags'] ?? '', "\n";
        }

        exit(0);
    }
    echo json_encode($resolved, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE), "\n";
}
