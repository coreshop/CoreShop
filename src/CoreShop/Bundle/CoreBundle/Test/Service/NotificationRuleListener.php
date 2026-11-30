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

namespace CoreShop\Bundle\CoreBundle\Test\Service;

use Symfony\Component\EventDispatcher\GenericEvent;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

final class NotificationRuleListener implements NotificationRuleListenerInterface
{
    public function __construct(
        private string $cacheDir,
    ) {
    }

    public function hasBeenFired(string $type): bool
    {
        $this->checkDirExists();

        $finder = new Finder();
        $finder->files()->name(sprintf('*.%s.notification', $type))->in($this->cacheDir);

        return $finder->count() > 0;
    }

    /**
     * The parameters of every notification of a type the rules processor received (what a mail
     * would be rendered with: `recipient`, `type`, `resetLink`, `confirmLink`, ...), oldest first.
     * Objects in the parameters are not restored.
     *
     * @return list<array<string, mixed>>
     */
    public function getFiredParameters(string $type): array
    {
        $this->checkDirExists();

        $finder = new Finder();
        $finder->files()->name(sprintf('*.%s.notification', $type))->in($this->cacheDir)->sortByName();

        $parameters = [];

        foreach ($finder as $file) {
            $data = unserialize((string) file_get_contents($file->getPathname()), ['allowed_classes' => false]);
            $params = is_array($data) ? ($data['arguments']['params'] ?? null) : null;

            if (is_array($params)) {
                $parameters[] = $params;
            }
        }

        return $parameters;
    }

    public function clear(): void
    {
        if (!is_dir($this->cacheDir)) {
            return;
        }

        $fs = new Filesystem();

        $finder = new Finder();
        $finder->files()->name('*.notification')->in($this->cacheDir);

        foreach ($finder as $file) {
            $fs->remove($file->getPath());
        }
    }

    public function applyNewFired(GenericEvent $type): void
    {
        $data = [
            'subject' => $type->getSubject(),
            'arguments' => $type->getArguments(),
        ];

        $this->checkDirExists();

        file_put_contents(sprintf('%s/%s.%s.notification', $this->cacheDir, uniqid(), $type->getSubject()), serialize($data));
    }

    private function checkDirExists()
    {
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0777, true);
        }
    }
}
