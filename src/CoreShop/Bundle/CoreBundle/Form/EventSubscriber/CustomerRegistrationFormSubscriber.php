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

namespace CoreShop\Bundle\CoreBundle\Form\EventSubscriber;

use CoreShop\Component\Core\Model\CustomerInterface;
use CoreShop\Component\Customer\Repository\CustomerRepositoryInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\Util\InheritDataAwareIterator;

/**
 * A guest (customer without user, e.g. from a guest checkout) who registers with the same email keeps the customer:
 * what the registration form submitted is mapped onto the guest, which becomes the data of the form.
 *
 * Before 2026.3.2 this replaced the form data in PRE_SUBMIT with setData() (preSubmit()), which the form ignores when
 * the controller created it with data (the data is locked): every registration created a new customer next to the
 * guest.
 */
final class CustomerRegistrationFormSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private CustomerRepositoryInterface $customerRepository,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            FormEvents::SUBMIT => 'submit',
        ];
    }

    public function submit(FormEvent $event): void
    {
        $data = $event->getData();

        if (!$data instanceof CustomerInterface || null !== $data->getId()) {
            return;
        }

        // if email is not filled in, go on
        $email = $data->getEmail();

        if (null === $email || '' === $email) {
            return;
        }

        $existingCustomer = $this->customerRepository->findGuestByEmail($email);

        if (!$existingCustomer instanceof CustomerInterface || null !== $existingCustomer->getUser()) {
            return;
        }

        $form = $event->getForm();
        $form->getConfig()->getDataMapper()?->mapFormsToData(
            new \RecursiveIteratorIterator(new InheritDataAwareIterator($form)),
            $existingCustomer,
        );

        $event->setData($existingCustomer);
    }

    /**
     * @deprecated since 2026.3.2, no longer subscribed: the guest is mapped in submit() (FormEvents::SUBMIT). The
     *             form ignored what this listener did (its data is locked); the method does nothing and is removed in
     *             2027.1.
     */
    public function preSubmit(FormEvent $event): void
    {
        trigger_deprecation('coreshop/core-bundle', '2026.3.2', 'CustomerRegistrationFormSubscriber::preSubmit() is deprecated and does nothing, the guest is mapped in submit().');
    }
}
