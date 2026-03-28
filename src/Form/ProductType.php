<?php
// src/Form/ProductType.php

namespace App\Form;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Product Name',
                'attr' => [
                    'placeholder' => 'Chocolate Brownie Ice Cream',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter a product name']),
                    new Length([
                        'min' => 2,
                        'max' => 255,
                        'minMessage' => 'Product name should be at least {{ limit }} characters',
                        'maxMessage' => 'Product name cannot be longer than {{ limit }} characters',
                    ]),
                ],
            ])
            ->add('category', ChoiceType::class, [
                'label' => 'Category',
                'required' => true,
                'choices' => [
                    'Classic Flavors' => 'classic',
                    'Special Flavors' => 'special',
                    'Limited Edition' => 'limited',
                    'Seasonal' => 'seasonal',
                    'Sugar Free' => 'sugar_free',
                    'Vegan' => 'vegan',
                ],
                'attr' => [
                    'class' => 'form-select'
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Delicious chocolate ice cream with brownie chunks...',
                    'class' => 'form-control',
                    'rows' => 4
                ],
                'constraints' => [
                    new Length([
                        'max' => 500,
                        'maxMessage' => 'Description cannot be longer than {{ limit }} characters',
                    ]),
                ],
            ])
            ->add('price', MoneyType::class, [
                'label' => 'Price',
                'currency' => 'USD',
                'scale' => 2,
                'attr' => [
                    'placeholder' => '4.99',
                    'class' => 'form-control'
                ],
                'constraints' => [
                    new NotBlank(['message' => 'Please enter a price']),
                    new PositiveOrZero(['message' => 'Price must be zero or positive']),
                ],
            ])
            ->add('isLimited', CheckboxType::class, [
                'label' => 'Limited Edition',
                'required' => false,
                'help' => 'Check if this is a limited edition flavor',
                'attr' => [
                    'class' => 'form-check-input'
                ],
                'label_attr' => [
                    'class' => 'form-check-label'
                ],
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Active Product',
                'required' => false,
                'help' => 'Uncheck to hide this product from customers',
                'attr' => [
                    'class' => 'form-check-input'
                ],
                'label_attr' => [
                    'class' => 'form-check-label'
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}