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

// CoreShop testing kit: isolation of the parallel Behat lanes (bin/testkit/lanes.sh). Import it into the test
// environment of the application (config/packages/test/config.yaml):
//
//     imports:
//         - { resource: '../../../vendor/coreshop/test-bundle/Resources/config/app/lanes.php' }
//
// A lane > 1 gets its own Generic Data Index prefix, its own directories for what Pimcore writes per element id
// (versions, recycle bin, email logs, temporary and admin files: the lane databases are copies of each other, so
// their ids overlap) and its own public storages (asset files, thumbnails, static pages) below the lane's document
// root. Every lane also has its own cache directory (APP_CACHE_DIR), so the values read here at compile time belong
// to that lane's container only. Without the variables (lane 1, CI) nothing changes. The variables are set by
// bin/testkit/env.sh: TESTKIT_LANE_VAR_DIR, TESTKIT_LANE_PUBLIC_DIR, TESTKIT_LANE_INDEX_PREFIX (the older names
// STUDIO_LANE_* work as well).

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $env = static function (string $name): ?string {
        foreach (['TESTKIT_LANE_' . $name, 'STUDIO_LANE_' . $name] as $variable) {
            $value = $_SERVER[$variable] ?? getenv($variable);

            if (is_string($value) && '' !== $value) {
                return $value;
            }
        }

        return null;
    };

    $varDir = $env('VAR_DIR');

    if (null !== $varDir) {
        $storages = [];

        foreach (['version' => 'versions', 'recycle_bin' => 'recyclebin', 'email_log' => 'email', 'temp' => 'tmp', 'admin' => 'admin'] as $storage => $directory) {
            $storages['pimcore.' . $storage . '.storage'] = [
                'adapter' => 'local',
                'visibility' => 'private',
                'options' => ['directory' => $varDir . '/' . $directory],
            ];
        }

        $container->extension('flysystem', ['storages' => $storages]);
    }

    // The public storages (asset files, their thumbnails and caches, static pages) live below the lane's own
    // document root (bin/testkit/server.sh serves lane N from var/studio-lanes/lN/public, whose entries are symlinks to
    // public/ except var/). Shared, the lanes would write and purge each other's asset files: the copied databases
    // hand out the same asset ids and paths, and the purge hook deletes every asset before each scenario.
    $publicDir = $env('PUBLIC_DIR');

    if (null !== $publicDir) {
        $storages = [];

        foreach (['asset' => 'assets', 'asset_cache' => 'tmp/asset-cache', 'thumbnail' => 'tmp/thumbnails', 'document_static' => 'tmp/pages'] as $storage => $directory) {
            $storages['pimcore.' . $storage . '.storage'] = [
                'adapter' => 'local',
                'visibility' => 'public',
                'directory_visibility' => 'public',
                'options' => ['directory' => $publicDir . '/var/' . $directory],
            ];
        }

        $container->extension('flysystem', ['storages' => $storages]);
    }

    $prefix = $env('INDEX_PREFIX');

    if (null === $prefix) {
        return;
    }

    $container->extension('pimcore_generic_data_index', [
        'index_service' => [
            'client_params' => [
                'index_prefix' => $prefix,
            ],
        ],
    ]);
};
