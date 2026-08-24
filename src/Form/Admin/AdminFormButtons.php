<?php

declare(strict_types=1);

namespace App\Form\Admin;

use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;

final class AdminFormButtons
{
    public static function add(FormBuilderInterface $builder): void
    {
        $builder
            ->add('submit', SubmitType::class, [
                'label' => 'Filtrer',
                'attr' => ['class' => 'btn-primary w-full'],
            ])
            ->add('reset', SubmitType::class, [
                'label' => 'Reinitialiser',
                'attr' => [
                    'formnovalidate' => 'formnovalidate',
                    'class' => 'btn-secondary w-full',
                ],
            ]);
    }
}
