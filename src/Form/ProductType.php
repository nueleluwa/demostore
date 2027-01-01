<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Product;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class)
            ->add('description', TextareaType::class)
            ->add('features', TextareaType::class, [
                'required' => false,
                'help' => 'Write one feature on each line.',
                'attr' => ['rows' => 4],
            ])
            ->add('price', MoneyType::class, [
                'currency' => 'NGN',
                'divisor' => 100,
                'input' => 'integer',
            ])
            ->add('stock', IntegerType::class)
            ->add('imageUrl', TextType::class, [
                'label' => 'Image address',
                'help' => 'A full web address, or a path such as /images/products/ceramic-mug.webp',
            ])
            ->add('photographer', TextType::class, ['required' => false])
            ->add('photoUrl', UrlType::class, [
                'label' => 'Photo source',
                'required' => false,
                'default_protocol' => null,
                'help' => 'The page where the photo was published.',
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Choose a category',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Product::class]);
    }
}
