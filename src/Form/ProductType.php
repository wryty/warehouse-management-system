<?php
namespace App\Form;

use App\Entity\Product;
use App\Form\DataTransformer\JsonToArrayTransformer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductType extends AbstractType
{
    private JsonToArrayTransformer $jsonTransformer;

    public function __construct(JsonToArrayTransformer $jsonTransformer)
    {
        $this->jsonTransformer = $jsonTransformer;
    }

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('sku', TextType::class)
            ->add('name', TextType::class)
            ->add('description', TextareaType::class, ['required' => false])
            ->add('attributes', TextareaType::class, [
                'required' => false,
                'help' => 'JSON, например: {"color":"red","weight":"2kg"}'
            ]);

        // применяем трансформер
        $builder->get('attributes')->addModelTransformer($this->jsonTransformer);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'data_class' => Product::class,
        ]);
    }
}
