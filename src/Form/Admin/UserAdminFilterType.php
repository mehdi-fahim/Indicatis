<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Admin\AdminFilter;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\SearchType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class UserAdminFilterType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('userCode', SearchType::class, [
                'label' => 'Utilisateur',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Code MGUTI_COD',
                    'class' => 'uppercase',
                    'data-controller' => 'uppercase-input',
                    'autocomplete' => 'off',
                ],
            ])
            ->add('serviceCode', ChoiceType::class, [
                'label' => 'Service',
                'required' => false,
                'placeholder' => 'Tous les services',
                'choices' => $options['service_choices'],
            ]);

        AdminFormButtons::add($builder);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AdminFilter::class,
            'method' => 'GET',
            'csrf_protection' => false,
            'service_choices' => [],
        ]);

        $resolver->setAllowedTypes('service_choices', 'array');
    }
}
