<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Security\Access\UserAccessRecord;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class AccessEditType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('agency', ChoiceType::class, [
                'label' => 'Agence',
                'required' => false,
                'placeholder' => 'Aucune agence',
                'choices' => array_combine($options['agency_choices'], $options['agency_choices']),
            ])
            ->add('service', ChoiceType::class, [
                'label' => 'Service',
                'required' => false,
                'placeholder' => 'Aucun service',
                'choices' => $options['service_choices'],
            ])
            ->add('isAdmin', CheckboxType::class, [
                'label' => 'Administrateur Indicatis',
                'required' => false,
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Compte actif',
                'required' => false,
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Enregistrer',
                'attr' => ['class' => 'btn-primary'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UserAccessRecord::class,
            'agency_choices' => [],
            'service_choices' => [],
        ]);

        $resolver->setAllowedTypes('agency_choices', 'array');
        $resolver->setAllowedTypes('service_choices', 'array');
    }
}
