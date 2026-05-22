<?php

namespace App\Form;

use App\Entity\Source;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\OptionsResolver;


class SourceType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
$builder
    ->add('sourceKey', TextType::class, [
        'label' => false,
        'attr' => [
            'placeholder' => 'Clé (ex: welcome_message)',
            'class' => 'form-input-encadre'  // classe pour le style
        ],
    ])
    ->add('content', TextType::class, [
        'label' => false,
        'attr' => [
            'placeholder' => 'Valeur (ex: Bienvenue)',
            'class' => 'form-input-encadre'  // classe pour le style
        ],
    ]);

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Source::class,
        ]);
    }
}

