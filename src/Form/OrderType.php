<?php
// src/Form/OrderType.php

namespace App\Form;

use App\Entity\Order;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\NotBlank;

class OrderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('deliveryType', ChoiceType::class, [
                'label' => 'Delivery Type',
                'choices' => [
                    'Delivery' => 'delivery',
                    'Pickup' => 'pickup',
                    'Dine-in' => 'dine_in',
                ],
                'attr' => [
                    'class' => 'form-select'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please select a delivery type']),
                ],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Special Instructions',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Any special requests or instructions...',
                    'class' => 'form-control',
                    'rows' => 3
                ],
            ]);

        // Add user selection for admin/manager orders
        if ($options['show_user_field']) {
            $builder->add('user', EntityType::class, [
                'label' => 'Customer',
                'class' => User::class,
                'choice_label' => function (User $user) {
                    return sprintf('%s (%s)', $user->getFullName(), $user->getEmail());
                },
                'placeholder' => 'Select a customer',
                'attr' => [
                    'class' => 'form-select'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please select a customer']),
                ],
            ]);
        }

        // CORRECTION: Change 'products' to 'items' to match your Order entity
        if ($options['show_products_field']) {
            $builder->add('items', CollectionType::class, [  // Changed from 'products' to 'items'
                'label' => 'Products',
                'entry_type' => OrderItemType::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
                'attr' => [
                    'class' => 'order-items-collection',
                ],
                'constraints' => [
                    new Count([
                        'min' => 1,
                        'minMessage' => 'Please add at least one product to the order',
                    ]),
                ],
            ]);
        }

        // Add status field for admin/manager
        if ($options['show_status_field']) {
            $builder->add('status', ChoiceType::class, [
                'label' => 'Order Status',
                'choices' => [
                    'Pending' => 'pending',
                    'Processing' => 'processing',
                    'Completed' => 'completed',
                    'Cancelled' => 'cancelled',
                ],
                'attr' => [
                    'class' => 'form-select'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please select an order status']),
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Order::class,
            'show_user_field' => false,
            'show_products_field' => false,
            'show_status_field' => false,
        ]);
    }
}