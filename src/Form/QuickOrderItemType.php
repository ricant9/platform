<?php
// src/Form/QuickOrderItemType.php

namespace App\Form;

use App\Entity\Product;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Range;

class QuickOrderItemType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('product', EntityType::class, [
                'label' => false,
                'class' => Product::class,
                'choice_label' => function (Product $product) {
                    $price = number_format((float) $product->getPrice(), 2);
                    $stock = $product->getCurrentStock();
                    $stockInfo = $stock > 0 ? "✅ In stock" : "❌ Out of stock";
                    return sprintf('%s - $%s | %s', $product->getName(), $price, $stockInfo);
                },
                'query_builder' => function ($repository) {
                    return $repository->createQueryBuilder('p')
                        ->where('p.isActive = :active')
                        ->setParameter('active', true)
                        ->orderBy('p.name', 'ASC');
                },
                'placeholder' => 'Choose your ice cream flavor...',
                'attr' => [
                    'class' => 'form-select product-select'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please select an ice cream flavor']),
                ],
            ])
            ->add('quantity', IntegerType::class, [
                'label' => false,
                'attr' => [
                    'min' => 1,
                    'max' => 10,
                    'value' => 1,
                    'class' => 'form-control quantity-input',
                    'placeholder' => 'Qty'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter quantity']),
                    new Positive(['message' => 'Quantity must be positive']),
                    new Range([
                        'min' => 1,
                        'max' => 10,
                        'minMessage' => 'You must order at least {{ limit }} scoop',
                        'maxMessage' => 'You cannot order more than {{ limit }} scoops of the same flavor',
                    ]),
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