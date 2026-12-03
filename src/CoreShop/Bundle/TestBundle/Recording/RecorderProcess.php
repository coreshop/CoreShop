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

/**
 * The Node.js sidecar that records the screen of the test browser (Resources/recording/recorder.mjs):
 * php-webdriver can send DevTools commands but does not receive DevTools events, the screencast
 * consists of events. Commands are JSON lines on its stdin; the ones that need an answer
 * (start/stop) wait for it, all others are fire and forget. Any failure disables the recorder for
 * the rest of the run instead of failing a scenario.
 */
final class RecorderProcess
{
    /**
     * @var resource|null
     */
    private $process;

    /**
     * @var array<int, resource>
     */
    private array $pipes = [];

    private int $nextId = 1;

    private bool $broken = false;

    public function __construct(
        private string $node,
        private string $scriptDirectory,
    ) {
    }

    public function isBroken(): bool
    {
        return $this->broken;
    }

    /**
     * @param array<string, mixed> $command
     *
     * @return array<string, mixed>|null the answer, null when the command was not answered
     */
    public function send(array $command, bool $wait = false, float $timeout = 15.0, ?string $logFile = null): ?array
    {
        if ($this->broken || !$this->ensureRunning($logFile)) {
            return null;
        }

        if ($wait) {
            $command['id'] = $this->nextId++;
        }

        $line = json_encode($command, \JSON_INVALID_UTF8_SUBSTITUTE | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) . "\n";

        if (false === @fwrite($this->pipes[0], $line)) {
            $this->fail('the recorder does not accept commands any more');

            return null;
        }

        if (!$wait) {
            return null;
        }

        $deadline = microtime(true) + $timeout;
        $buffer = '';

        while (microtime(true) < $deadline) {
            $read = [$this->pipes[1]];
            $write = $except = null;
            $remaining = max(0.0, $deadline - microtime(true));

            $ready = @stream_select($read, $write, $except, (int) $remaining, (int) (fmod($remaining, 1.0) * 1_000_000));

            if (false === $ready) {
                break;
            }

            if (0 === $ready) {
                continue;
            }

            $chunk = fgets($this->pipes[1]);

            if (false === $chunk) {
                $this->fail('the recorder exited');

                return null;
            }

            $buffer .= $chunk;

            if (!str_ends_with($buffer, "\n")) {
                continue;
            }

            /** @var array<string, mixed>|null $answer */
            $answer = json_decode($buffer, true);
            $buffer = '';

            if (\is_array($answer) && ($answer['id'] ?? null) === $command['id']) {
                return $answer;
            }
        }

        fwrite(\STDERR, sprintf("[behat-recorder] no answer to \"%s\" within %.0f s\n", (string) $command['cmd'], $timeout));

        return null;
    }

    public function quit(): void
    {
        if (null === $this->process) {
            return;
        }

        @fwrite($this->pipes[0], "{\"cmd\":\"quit\"}\n");
        @fclose($this->pipes[0]);

        $deadline = microtime(true) + 30;

        while (microtime(true) < $deadline && proc_get_status($this->process)['running']) {
            usleep(20_000);
        }

        @fclose($this->pipes[1]);
        proc_close($this->process);
        $this->process = null;
    }

    private function ensureRunning(?string $logFile): bool
    {
        if (null !== $this->process) {
            if (proc_get_status($this->process)['running']) {
                return true;
            }

            $this->fail('the recorder exited');

            return false;
        }

        $process = @proc_open(
            [$this->node, $this->scriptDirectory . '/recorder.mjs'],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => null !== $logFile ? ['file', $logFile, 'a'] : \STDERR,
            ],
            $this->pipes,
        );

        if (!\is_resource($process)) {
            $this->fail(sprintf('cannot start "%s" (Node.js >= 22 is needed, set BEHAT_RECORD_NODE)', $this->node));

            return false;
        }

        $this->process = $process;

        return true;
    }

    private function fail(string $reason): void
    {
        $this->broken = true;
        fwrite(\STDERR, sprintf("[behat-recorder] %s, recording is off for the rest of this run\n", $reason));
    }
}

// Deprecated name of this class, kept for existing suites and bundles (since CoreShop 2026.3.2).
class_alias(RecorderProcess::class, 'CoreShop\Behat\Recording\RecorderProcess');
