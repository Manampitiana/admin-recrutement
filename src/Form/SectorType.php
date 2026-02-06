<?php

namespace App\Form;

use App\Entity\Sector;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class SectorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nameEn', TextType::class, [
                'label' => 'Nom (Anglais)',
                'required' => true,
            ])
            ->add('nameDe', TextType::class, [
                'label' => 'Nom (Allemand)',
                'required' => false,
            ])
            ->add('nameVi', TextType::class, [
                'label' => 'Nom (Vietnamien)',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Sector::class,
        ]);
    }
}