<?php
// src/Form/StockType.php

namespace App\Form;

use App\Entity\Stock;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\Constraints\Range;

class StockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantity', IntegerType::class, [
                'label' => 'Current Quantity',
                'attr' => [
                    'min' => 0,
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter the current quantity']),
                    new PositiveOrZero(['message' => 'Quantity must be zero or positive']),
                ],
            ])
            ->add('minimumStockLevel', IntegerType::class, [
                'label' => 'Minimum Stock Level',
                'help' => 'Alert when stock falls below this level',
                'attr' => [
                    'min' => 1,
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter the minimum stock level']),
                    new PositiveOrZero(['message' => 'Minimum stock level must be positive']),
                    new Range([
                        'min' => 1,
                        'max' => 1000,
                        'minMessage' => 'Minimum stock level must be at least {{ limit }}',
                        'maxMessage' => 'Minimum stock level cannot be more than {{ limit }}',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Stock::class,
        ]);
    }
}