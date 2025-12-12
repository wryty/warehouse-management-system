<?php

namespace App\Form;

use App\Entity\Location;
use App\Entity\Product;
use App\Entity\ReceiptLine;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReceiptLineType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('product', EntityType::class, [
                'class' => Product::class,
                'choice_label' => fn(Product $p) => $p->getSku().' — '.$p->getName(),
                'label' => 'Товар',
            ])
            ->add('location', EntityType::class, [
                'class' => Location::class,
                'choice_label' => fn(Location $l) => $l->getFullCode(),
                'label' => 'Локация',
            ])
            ->add('qty', IntegerType::class, [
                'label' => 'Количество',
                'attr' => ['min' => 1],
            ])
            ->add('lotNumber', TextType::class, [
                'label' => 'Партия (lot)',
                'required' => false,
            ])
            ->add('expirationDate', DateType::class, [
                'label' => 'Срок годности',
                'required' => false,
                'widget' => 'single_text',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ReceiptLine::class,
        ]);
    }
}
