<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Admin\AccessFilter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class AccessAdminFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('userCode', SearchType::class, [
                'label' => 'Utilisateur',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Code',
                    'class' => 'uppercase',
                    'data-controller' => 'uppercase-input',
                    'autocomplete' => 'off',
                ],
            ])
            ->add('agency', ChoiceType::class, [
                'label' => 'Agence',
                'required' => false,
                'placeholder' => 'Toutes',
                'choices' => array_combine($options['agency_choices'], $options['agency_choices']),
            ])
            ->add('service', ChoiceType::class, [
                'label' => 'Service',
                'required' => false,
                'placeholder' => 'Tous',
                'choices' => $options['service_choices'],
            ])
            ->add('active', ChoiceType::class, [
                'label' => 'Actif',
                'required' => false,
                'placeholder' => 'Tous',
                'choices' => [
                    'Oui' => true,
                    'Non' => false,
                ],
            ])
            ->add('admin', ChoiceType::class, [
                'label' => 'Admin',
                'required' => false,
                'placeholder' => 'Tous',
                'choices' => [
                    'Oui' => true,
                    'Non' => false,
                ],
            ]);

        AdminFormButtons::add($builder);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AccessFilter::class,
            'method' => 'GET',
            'csrf_protection' => false,
            'agency_choices' => [],
            'service_choices' => [],
        ]);

        $resolver->setAllowedTypes('agency_choices', 'array');
        $resolver->setAllowedTypes('service_choices', 'array');
    }
}
