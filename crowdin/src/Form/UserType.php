<?php

namespace App\Form;

use App\Entity\User;
use App\Form\UserLanguageType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormError;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email',null, [
                    'required' => true,
                ])
            ->add('username',null, [
                    'required' => true,
                ])
            ->add('password', PasswordType::class)
            ->add('roles', ChoiceType::class, [
                'choices' => [
                    'Utilisateur' => 'ROLE_USER',
                    'Traducteur' => 'ROLE_TRANSLATOR',
                ],
                'multiple' => true,
                'expanded' => true,
            ])
            ->add('description',null, [
                    'required' => true,
                ])
            ->add('languages', ChoiceType::class, [
                'label' => 'Langues maîtrisé',
                'choices' => [
                    'Français' => 'fr',
                    'Anglais' => 'en',
                    'Espagnol' => 'es',
                    'Allemand' => 'de',
                ],
                'multiple' => true,
                'expanded' => true,
                'required' => true,
            ]);

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) {
            $form = $event->getForm();
            $user = $event->getData();

            $roles = $user->getRoles();

            if (in_array('ROLE_TRANSLATOR', $roles)) {
                if (count($user->getLanguages()) < 2) {
                    $form->get('languages')->addError(new FormError('Un traducteur doit sélectionner au moins deux langue.'));
                }
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
