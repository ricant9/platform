<?php
// src/Form/QuickOrderType.php

namespace App\Form;

use App\Entity\Product;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Count;

class QuickOrderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('deliveryType', ChoiceType::class, [
                'label' => 'How would you like to receive your order?',
                'choices' => [
                    '🚚 Delivery' => 'delivery',
                    '🏪 Pickup' => 'pickup',
                    '🍽️ Dine-in' => 'dine_in',
                ],
                'expanded' => true,
                'multiple' => false,
                'attr' => [
                    'class' => 'delivery-options'
                ],
            ])
            ->add('orderItems', CollectionType::class, [
                'label' => 'Select Your Ice Cream',
                'entry_type' => QuickOrderItemType::class,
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
                        'minMessage' => 'Please add at least one ice cream to your order',
                    ]),
                ],
            ])
            ->add('notes', TextareaType::class, [
                'label' => 'Special Instructions (Optional)',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Any allergies, special requests, or delivery instructions...',
                    'class' => 'form-control',
                    'rows' => 3
                ],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Place Order',
                'attr' => [
                    'class' => 'btn btn-primary btn-lg w-100'
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            // Configure your form options here
        ]);
    }
}