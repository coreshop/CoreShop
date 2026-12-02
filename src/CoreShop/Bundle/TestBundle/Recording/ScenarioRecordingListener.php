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

use Behat\Behat\EventDispatcher\Event\AfterStepTested;
use Behat\Behat\EventDispatcher\Event\BeforeStepTested;
use Behat\Behat\EventDispatcher\Event\ExampleTested;
use Behat\Behat\EventDispatcher\Event\ScenarioTested;
use Behat\Behat\EventDispatcher\Event\StepTested;
use Behat\Gherkin\Node\ExampleNode;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Gherkin\Node\TaggedNodeInterface;
use Behat\Mink\Driver\PantherDriver;
use Behat\Mink\Mink;
use Behat\Testwork\EventDispatcher\Event\BeforeTeardown;
use Behat\Testwork\EventDispatcher\Event\ExerciseCompleted;
use Behat\Testwork\Tester\Result\ExceptionResult;
use Behat\Testwork\Tester\Result\TestResult;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Starts and stops the screen recording of every scenario (and outline example) and tells the
 * recorder where each step starts and ends, with the result of the scenario. The recording runs
 * from the end of the BeforeScenario hooks to the end of the last step; it never changes the
 * outcome of a scenario.
 */
final class ScenarioRecordingListener implements EventSubscriberInterface
{
    private const MESSAGE_LENGTH = 2000;

    private ?string $runDirectory = null;

    private bool $recording = false;

    private int $stepIndex = 0;

    private ?string $failure = null;

    /**
     * @var list<string>
     */
    private array $scenarioDirectories = [];

    public function __construct(
        private Mink $mink,
        private RecorderProcess $recorder,
        private string $profile,
        private string $basePath,
        private ?string $directory,
        private bool $finalize,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ScenarioTested::AFTER_SETUP => 'startScenario',
            ExampleTested::AFTER_SETUP => 'startScenario',
            StepTested::BEFORE => 'startStep',
            StepTested::AFTER => ['endStep', 10],
            ScenarioTested::BEFORE_TEARDOWN => 'stopScenario',
            ExampleTested::BEFORE_TEARDOWN => 'stopScenario',
            ExerciseCompleted::AFTER => ['finish', 0],
        ];
    }

    public function startScenario(ScenarioTested $event): void
    {
        if ($this->recorder->isBroken()) {
            return;
        }

        $feature = $event->getFeature();
        $scenario = $event->getScenario();
        $file = $this->relativePath((string) $feature->getFile());
        $directory = sprintf(
            '%s/raw/%s/%s/%05d',
            $this->runDirectory(),
            $this->profile,
            preg_replace('/\.feature$/', '', $file),
            $scenario->getLine(),
        );

        // The browser starts with the first page a step opens; start it now so that the
        // recording covers the first step from its beginning.
        $browser = $this->browser(true);

        $this->stepIndex = 0;
        $this->failure = null;
        $this->recording = true;
        $this->scenarioDirectories[] = $directory;

        $answer = $this->recorder->send([
            'cmd' => 'start',
            't' => microtime(true),
            'dir' => $directory,
            'debugger' => $browser['debugger'] ?? null,
            'handle' => $browser['handle'] ?? null,
            'meta' => [
                'profile' => $this->profile,
                'suite' => $event->getSuite()->getName(),
                'lane' => getenv('STUDIO_LANE') ?: null,
                'feature' => [
                    'file' => $file,
                    'title' => $feature->getTitle(),
                ],
                'scenario' => [
                    'title' => $scenario instanceof ExampleNode ? $scenario->getOutlineTitle() : $scenario->getTitle(),
                    'example' => $scenario instanceof ExampleNode ? $scenario->getExampleText() : null,
                    'line' => $scenario->getLine(),
                    'tags' => array_values(array_unique([...$feature->getTags(), ...($scenario instanceof TaggedNodeInterface ? $scenario->getTags() : [])])),
                ],
            ],
        ], true, 15.0, $this->runDirectory() . '/recorder.log');

        if (null !== $answer && true !== ($answer['ok'] ?? false)) {
            fwrite(\STDERR, sprintf("[behat-recorder] %s:%d: %s\n", $file, $scenario->getLine(), (string) ($answer['error'] ?? 'not recorded')));
        }
    }

    public function startStep(BeforeStepTested $event): void
    {
        if (!$this->recording) {
            return;
        }

        $step = $event->getStep();
        $arguments = [];

        foreach ($step->getArguments() as $argument) {
            if ($argument instanceof TableNode) {
                $arguments[] = $argument->getTableAsString();
            } elseif ($argument instanceof PyStringNode) {
                $arguments[] = $argument->getRaw();
            }
        }

        $browser = $this->browser(false);

        $this->recorder->send([
            'cmd' => 'step',
            't' => microtime(true),
            'index' => $this->stepIndex,
            'keyword' => $step->getKeyword(),
            'text' => $step->getText(),
            'line' => $step->getLine(),
            'arguments' => mb_substr(implode("\n", $arguments), 0, self::MESSAGE_LENGTH),
            'debugger' => $browser['debugger'] ?? null,
            'handle' => $browser['handle'] ?? null,
        ]);
    }

    public function endStep(AfterStepTested $event): void
    {
        if (!$this->recording) {
            return;
        }

        $result = $event->getTestResult();
        $message = null;

        if ($result instanceof ExceptionResult && $result->hasException()) {
            $message = mb_substr((string) $result->getException()?->getMessage(), 0, self::MESSAGE_LENGTH);
            $this->failure ??= $message;
        }

        $this->recorder->send([
            'cmd' => 'stepEnd',
            't' => microtime(true),
            'index' => $this->stepIndex++,
            'status' => self::status($result->getResultCode()),
            'message' => $message,
        ]);
    }

    public function stopScenario(ScenarioTested $event): void
    {
        if (!$this->recording) {
            return;
        }

        $this->recording = false;
        $status = $event instanceof BeforeTeardown ? self::status($event->getTestResult()->getResultCode()) : 'unknown';

        $this->recorder->send([
            'cmd' => 'stop',
            't' => microtime(true),
            'result' => [
                'status' => $status,
                'message' => 'passed' === $status ? null : $this->failure,
            ],
        ], true, 30.0);
    }

    public function finish(): void
    {
        $this->recorder->quit();

        if (!$this->finalize || null === $this->runDirectory || [] === $this->scenarioDirectories) {
            return;
        }

        // Encodes the videos of this run and writes the index (Resources/recording/render.mjs).
        $command = [
            (string) (getenv('BEHAT_RECORD_NODE') ?: 'node'),
            \dirname(__DIR__) . '/Resources/recording/render.mjs',
            $this->runDirectory,
        ];
        $process = proc_open($command, [1 => \STDOUT, 2 => \STDERR], $pipes);

        if (\is_resource($process)) {
            proc_close($process);
        }
    }

    private function runDirectory(): string
    {
        if (null !== $this->runDirectory) {
            return $this->runDirectory;
        }

        $directory = $this->directory;

        if (null === $directory) {
            $parent = $this->basePath . '/var/behat-videos';
            $name = date('Ymd-His');
            $directory = $parent . '/' . $name;
            @mkdir($directory, 0777, true);
            @unlink($parent . '/latest');
            @symlink($name, $parent . '/latest');
        }

        @mkdir($directory, 0777, true);

        return $this->runDirectory = $directory;
    }

    /**
     * Debugger address and current window of the browser; the window handles of chromedriver
     * are the DevTools target ids.
     *
     * @return array{debugger: string|null, handle: string|null}|null
     */
    private function browser(bool $start): ?array
    {
        try {
            $name = $this->mink->getDefaultSessionName();

            $session = $this->mink->getSession($name);

            if (!$session->isStarted()) {
                if (!$start) {
                    return null;
                }

                // What the first Session::visit() of the scenario would do anyway.
                $session->start();
            }

            $driver = $session->getDriver();

            if (!$driver instanceof PantherDriver) {
                return null;
            }

            $webDriver = $driver->getClient()->getWebDriver();

            if (!$webDriver instanceof RemoteWebDriver) {
                return null;
            }

            /** @var array{debuggerAddress?: string}|null $options */
            $options = $webDriver->getCapabilities()?->getCapability('goog:chromeOptions');
        } catch (\Throwable) {
            return null;
        }

        try {
            $handle = $webDriver->getWindowHandle();
        } catch (\Throwable) {
            // The window of the test was closed.
            $handle = null;
        }

        return [
            'debugger' => $options['debuggerAddress'] ?? null,
            'handle' => $handle,
        ];
    }

    private static function status(int $code): string
    {
        return match ($code) {
            TestResult::PASSED => 'passed',
            TestResult::SKIPPED => 'skipped',
            TestResult::PENDING => 'pending',
            TestResult::UNDEFINED => 'undefined',
            TestResult::FAILED => 'failed',
            default => 'unknown',
        };
    }

    private function relativePath(string $file): string
    {
        $base = rtrim($this->basePath, '/') . '/';

        return str_starts_with($file, $base) ? substr($file, \strlen($base)) : ltrim($file, '/');
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(ScenarioRecordingListener::class, 'CoreShop\Behat\Recording\ScenarioRecordingListener');
