<?php

namespace App\Form;

use App\Entity\Translation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TranslationType extends AbstractType
{
    private array $availableLanguages;

    public function __construct(array $availableLanguages = [])
    {
        $this->availableLanguages = $availableLanguages;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('targetLanguage', ChoiceType::class, [
                'choices' => array_combine($options['languages'], $options['languages']),
                'label' => 'Langue de traduction',
            ])
            ->add('translatedContent', TextareaType::class, [
                'label' => 'Contenu traduit',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Translation::class,
            'languages' => [], // <- paramètre custom qu'on va injecter depuis le controller
        ]);
    }
}
