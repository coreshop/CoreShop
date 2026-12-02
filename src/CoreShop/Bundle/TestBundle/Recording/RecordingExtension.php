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

namespace CoreShop\Bundle\TestBundle\Recording;

use Behat\Testwork\EventDispatcher\ServiceContainer\EventDispatcherExtension;
use Behat\Testwork\ServiceContainer\Extension;
use Behat\Testwork\ServiceContainer\ExtensionManager;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Records every scenario of the browser profiles as a video when the environment variable
 * BEHAT_RECORD is set (opt-in; without it this extension registers nothing). See
 * docs/03_Development/14_Studio/09_Testing.md, "Recording the scenarios as videos".
 *
 * Environment:
 * - BEHAT_RECORD=1             turns recording on
 * - BEHAT_RECORD_DIR           directory of the run (default: var/behat-videos/<date-time>, plus a symlink
 *                              var/behat-videos/latest)
 * - BEHAT_RECORD_FINALIZE=0    do not encode the videos and write the index when the run ends (a driver that runs
 *                              several Behat processes into one directory does it once at the end:
 *                              `node src/CoreShop/Bundle/TestBundle/Resources/recording/render.mjs <dir>`)
 * - BEHAT_RECORD_NODE          Node.js (>= 22) binary, default `node`
 */
final class RecordingExtension implements Extension
{
    public function getConfigKey(): string
    {
        return 'coreshop_recording';
    }

    public function initialize(ExtensionManager $extensionManager): void
    {
    }

    public function configure(ArrayNodeDefinition $builder): void
    {
        $builder
            ->children()
                ->scalarNode('profile')->defaultValue('default')->end()
            ->end()
        ;
    }

    /**
     * @param array{profile: string} $config
     */
    public function load(ContainerBuilder $container, array $config): void
    {
        if (!filter_var(getenv('BEHAT_RECORD'), \FILTER_VALIDATE_BOOL)) {
            return;
        }

        $directory = (string) getenv('BEHAT_RECORD_DIR');
        $finalize = '0' !== getenv('BEHAT_RECORD_FINALIZE');

        $definition = new Definition(ScenarioRecordingListener::class, [
            new Reference('mink'),
            new Definition(RecorderProcess::class, [
                (string) (getenv('BEHAT_RECORD_NODE') ?: 'node'),
                \dirname(__DIR__) . '/Resources/recording',
            ]),
            $config['profile'],
            '%paths.base%',
            '' !== $directory ? $directory : null,
            $finalize,
        ]);
        $definition->addTag(EventDispatcherExtension::SUBSCRIBER_TAG, ['priority' => 0]);

        $container->setDefinition('coreshop.behat.recording.listener', $definition);
    }

    public function process(ContainerBuilder $container): void
    {
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(RecordingExtension::class, 'CoreShop\Behat\Recording\RecordingExtension');
