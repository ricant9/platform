<?php
// src/Form/OrderItemType.php

namespace App\Form;

use App\Entity\OrderItem;
use App\Entity\Product;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Range;

class OrderItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('product', EntityType::class, [
                'label' => 'Product',
                'class' => Product::class,
                'choice_label' => function (Product $product) {
                    $price = number_format((float) $product->getPrice(), 2);
                    $stock = $product->getCurrentStock();
                    return sprintf('%s - $%s (Stock: %s)', $product->getName(), $price, $stock);
                },
                'placeholder' => 'Select a product',
                'attr' => [
                    'class' => 'form-select product-select'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please select a product']),
                ],
            ])
            ->add('quantity', IntegerType::class, [
                'label' => 'Quantity',
                'attr' => [
                    'min' => 1,
                    'max' => 100,
                    'class' => 'form-control quantity-input'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter a quantity']),
                    new Positive(['message' => 'Quantity must be positive']),
                    new Range([
                        'min' => 1,
                        'max' => 100,
                        'notInRangeMessage' => 'Quantity must be between {{ min }} and {{ max }}',
                    ]),
                ],
            ]);

        // Add an event listener to set unitPrice when product is selected
        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) {
            $orderItem = $event->getData();
            $form = $event->getForm();

            if ($orderItem instanceof OrderItem && $orderItem->getProduct()) {
                $orderItem->setUnitPrice($orderItem->getProduct()->getPrice());
            }
        });

        $builder->addEventListener(FormEvents::POST_SET_DATA, function (FormEvent $event) {
            $orderItem = $event->getData();
            $form = $event->getForm();

            if ($orderItem instanceof OrderItem && $orderItem->getProduct()) {
                // Set unit price if it's not already set
                if (!$orderItem->getUnitPrice()) {
                    $orderItem->setUnitPrice($orderItem->getProduct()->getPrice());
                }
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OrderItem::class,
        ]);
    }
}