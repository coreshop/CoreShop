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

namespace CoreShop\Bundle\PimcoreBundle\Controller;

use Pimcore\Controller\UserAwareController;
use Pimcore\Model\DataObject;
use Pimcore\Model\Element\Service;
use Pimcore\Model\Factory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * @psalm-suppress InternalClass
 */
final class DynamicDropdownController extends UserAwareController
{
    private string $separator = ' - ';

    public function optionsAction(Request $request): JsonResponse
    {
        // Only the getters of the fields of the class (and of the key): the method is called on
        // every object of the folder
        $methodName = (string) $request->query->get('methodName');
        $className = preg_replace("@[^a-zA-Z0-9_\-]@", '', (string) $request->query->get('className'));
        $fqcn = '\\Pimcore\\Model\\DataObject\\' . ucfirst((string) $className);
        $invalid = $this->json(['success' => false, 'message' => 'Invalid class or method.', 'options' => []], 400);

        if ('' === $className || !class_exists($fqcn)) {
            return $invalid;
        }

        $classDefinition = DataObject\ClassDefinition::getByName((string) $className);

        if (!$classDefinition instanceof DataObject\ClassDefinition || !in_array($methodName, $this->getLabelMethods($classDefinition, $fqcn), true)) {
            return $invalid;
        }

        $folderName = $request->query->getString('folderName', '/');
        $parts = array_map(static function (string $part) {
            return Service::getValidKey($part, 'object');
        }, preg_split('/\//', $folderName, 0, \PREG_SPLIT_NO_EMPTY) ?: []);
        $parentFolderPath = sprintf('/%s', implode('/', $parts));
        $sort = (string) $request->query->get('sortBy', '');
        $options = [];

        if ($parentFolderPath) {
            // remove trailing slash
            if ($parentFolderPath !== '/') {
                $parentFolderPath = rtrim($parentFolderPath, '/ ');
            }

            // correct wrong path (root-node problem)
            $parentFolderPath = str_replace('//', '/', $parentFolderPath);

            $folder = DataObject\Folder::getByPath($parentFolderPath);

            // The options are the objects of the folder the user may list
            if ($folder instanceof DataObject\AbstractObject && !$folder->isAllowed('list', $this->getPimcoreUser())) {
                throw $this->createAccessDeniedHttpException();
            }
            $options = $folder instanceof DataObject\AbstractObject ? $this->walkPath($request, $folder) : [];
        } else {
            $message = sprintf('The folder submitted for parentId is not valid: "%s"', $folderName);

            return $this->json(
                [
                    'success' => false,
                    'message' => $message,
                    'options' => $options,
                ],
            );
        }

        usort(
            $options,
            static function (array $a, array $b) use ($sort) {
                $field = 'value';

                if (strtolower($sort) === 'byvalue') {
                    $field = 'key';
                }

                if ($a[$field] === $b[$field]) {
                    return 0;
                }

                return $a[$field] < $b[$field] ? 0 : 1;
            },
        );

        return $this->json(
            [
                'success' => true,
                'options' => $options,
            ],
        );
    }

    public function methodsAction(Request $request, Factory $modelFactory): JsonResponse
    {
        // Only the class editor asks for the methods of a class
        $this->checkPermission('classes');

        $availableMethods = [];

        $className = preg_replace("@[^a-zA-Z0-9_\-]@", '', (string) $request->query->get('className'));

        if (!empty($className)) {
            /**
             * @psalm-var class-string $fqcn
             */
            $fqcn = '\\Pimcore\\Model\\DataObject\\' . ucfirst($className);
            /**
             * @psalm-suppress InternalMethod
             */
            $instance = $modelFactory->build($fqcn);
            $classDefinition = DataObject\ClassDefinition::getByName($className);

            if ($classDefinition instanceof DataObject\ClassDefinition) {
                foreach ($this->getLabelMethods($classDefinition, $instance::class) as $methodName) {
                    $availableMethods[] = ['value' => $methodName, 'key' => $methodName];
                }
            }
        }

        return $this->json($availableMethods);
    }

    private function walkPath(Request $request, DataObject\AbstractObject $folder, array $options = [], string $path = ''): array
    {
        $currentLang = $request->query->get('current_language');
        $source = (string) $request->query->get('methodName');
        $className = preg_replace("@[^a-zA-Z0-9_\-]@", '', (string) $request->query->get('className'));

        if (empty($className)) {
            throw new \InvalidArgumentException();
        }

        /**
         * @psalm-var class-string $className
         */
        $fqcn = '\\Pimcore\\Model\\DataObject\\' . ucfirst($className);
        $children = $folder->getChildren();

        $classDefinition = DataObject\ClassDefinition::getByName($className);
        $usesI18n = $this->isUsingI18n($classDefinition, $source);

        $user = $this->getPimcoreUser();

        foreach ($children as $child) {
            if (!$child instanceof DataObject\AbstractObject || !$child->isAllowed('view', $user)) {
                continue;
            }

            if ($child instanceof DataObject\Folder) {
                /**
                 * @var DataObject\Folder $child
                 */
                $key = $child->getProperty('Taglabel') !== '' ? $child->getProperty('Taglabel') : $child->getKey();
                if ($request->query->get('recursive') === 'true') {
                    $options = $this->walkPath($request, $child, $options, $path . $this->separator . $key);
                }
            } elseif ($child instanceof $fqcn) {
                $key = $usesI18n ? $child->$source($currentLang) : $child->$source();
                /** @psalm-suppress PossiblyFalseReference */
                $options[] = [
                    'value' => $child->getId(),
                    'key' => ltrim($path . $this->separator . $key, $this->separator),
                    'published' => $child instanceof DataObject\Concrete && $child->getPublished(),
                ];

                if ($request->query->get('recursive') === 'true') {
                    $options = $this->walkPath($request, $child, $options, $path . $this->separator . $key);
                }
            }
        }

        return $options;
    }

    /**
     * The methods that may label an option: the getter of the key and the getters of the fields of
     * the class definition (localized fields included) — public, not static, callable without an
     * argument. Nothing else of the class is called on the objects of the folder.
     *
     * @param class-string $fqcn
     *
     * @return list<string>
     */
    private function getLabelMethods(DataObject\ClassDefinition $classDefinition, string $fqcn): array
    {
        $fieldDefinitions = $classDefinition->getFieldDefinitions();
        $localizedFields = $classDefinition->getFieldDefinition('localizedfields');

        if ($localizedFields instanceof DataObject\ClassDefinition\Data\Localizedfields) {
            $fieldDefinitions = [...$fieldDefinitions, ...$localizedFields->getFieldDefinitions()];
        }

        $methods = ['getKey'];

        foreach ($fieldDefinitions as $fieldDefinition) {
            $name = $fieldDefinition->getName();

            if (null !== $name && '' !== $name && !$fieldDefinition instanceof DataObject\ClassDefinition\Data\Localizedfields) {
                $methods[] = 'get' . ucfirst($name);
            }
        }

        return array_values(array_unique(array_filter($methods, static function (string $method) use ($fqcn): bool {
            if (!method_exists($fqcn, $method)) {
                return false;
            }

            $reflection = new \ReflectionMethod($fqcn, $method);

            return $reflection->isPublic() && !$reflection->isStatic() && 0 === $reflection->getNumberOfRequiredParameters();
        })));
    }

    private function isUsingI18n(DataObject\ClassDefinition $classDefinition, string $method): bool
    {
        $definition = $this->parseTree($classDefinition->getLayoutDefinitions(), []);

        return isset($definition[$method]);
    }

    /**
     * @return mixed
     */
    private function parseTree(mixed $tree, mixed $definition)
    {
        if ($tree instanceof DataObject\ClassDefinition\Layout || $tree instanceof DataObject\ClassDefinition\Data\Localizedfields) { // Did I forget something?
            $children = $tree->getChildren();
            foreach ($children as $child) {
                /**
                 * @psalm-suppress InternalProperty, UndefinedPropertyFetch
                 */
                $definition = $this->parseTree($child, $definition);
            }
        }

        return $definition;
    }
}
