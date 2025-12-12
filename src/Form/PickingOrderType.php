<?php

namespace App\Form;

use App\Entity\PickingOrder;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PickingOrderType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'NEW' => PickingOrder::STATUS_NEW,
                    'RESERVED' => PickingOrder::STATUS_RESERVED,
                    'COMPLETED' => PickingOrder::STATUS_COMPLETED,
                    'CANCELLED' => PickingOrder::STATUS_CANCELLED,
                ],
            ])
            ->add('items', CollectionType::class, [
                'entry_type' => PickingOrderItemType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PickingOrder::class,
        ]);
    }
}
