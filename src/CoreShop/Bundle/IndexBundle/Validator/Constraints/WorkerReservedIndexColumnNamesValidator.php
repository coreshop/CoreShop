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

namespace CoreShop\Bundle\IndexBundle\Validator\Constraints;

use CoreShop\Component\Index\Model\IndexColumnInterface;
use CoreShop\Component\Index\Model\IndexInterface;
use CoreShop\Component\Index\Worker\WorkerReservedColumnNamesInterface;
use CoreShop\Component\Registry\ServiceRegistryInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Validates the columns of an index (property "columns") against the names its worker reserves.
 */
final class WorkerReservedIndexColumnNamesValidator extends ConstraintValidator
{
    public function __construct(
        private ServiceRegistryInterface $workerRegistry,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof WorkerReservedIndexColumnNames) {
            throw new UnexpectedTypeException($constraint, WorkerReservedIndexColumnNames::class);
        }

        $index = $this->context->getObject();

        if (!$index instanceof IndexInterface || !is_iterable($value)) {
            return;
        }

        $workerName = $index->getWorker();

        // A new index has no worker yet, whatever the docblock says.
        /** @psalm-suppress DocblockTypeContradiction */
        if (!is_string($workerName) || !$this->workerRegistry->has($workerName)) {
            return;
        }

        $worker = $this->workerRegistry->get($workerName);

        if (!$worker instanceof WorkerReservedColumnNamesInterface) {
            return;
        }

        foreach ($value as $key => $column) {
            if (!$column instanceof IndexColumnInterface) {
                continue;
            }

            $name = $column->getName();

            // A column submitted without a name has none, whatever the docblock says.
            /** @psalm-suppress DocblockTypeContradiction */
            if (!is_string($name) || $name === '') {
                continue;
            }

            // MySQL column names are case-insensitive
            $reserved = array_map('mb_strtolower', $worker->getReservedColumnNames($index, $column));

            if (!in_array(mb_strtolower($name), $reserved, true)) {
                continue;
            }

            $this->context->buildViolation($constraint->message)
                ->atPath(sprintf('[%s].name', $key))
                ->setParameter('%name%', $name)
                ->addViolation()
            ;
        }
    }
}
