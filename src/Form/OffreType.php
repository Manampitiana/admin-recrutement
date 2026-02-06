<?php
namespace App\Form;

use App\Entity\Companies;
use App\Entity\Offre;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Validator\Constraints\Positive;

class OffreType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Stellentitel *',
                'attr' => [
                    'class' => 'input input-bordered w-full',
                    'placeholder' => 'z.B.: Full-Stack Entwickler React/Node'
                ]
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Detaillierte Beschreibung *',
                'attr' => [
                    'class' => 'textarea textarea-bordered w-full',
                    'rows' => 6,
                    'placeholder' => 'Beschreiben Sie die Position, Aufgaben und Arbeitsumfeld...'
                ]
            ])
            ->add('typeContrat', ChoiceType::class, [
                'label' => 'Vertragsart *',
                'choices' => [
                    'Unbefristet (CDI)' => 'CDI',
                    'Befristet (CDD)' => 'CDD',
                    'Freelance' => 'Freelance',
                    'Praktikum' => 'Stage',
                    'Duales Studium' => 'Alternance',
                    'Zeitarbeit' => 'Intérim',
                    'Andere' => 'Autre',
                ],
                'attr' => ['class' => 'select select-bordered w-full']
            ])
            ->add('lieu', TextType::class, [
                'label' => 'Arbeitsort *',
                'attr' => [
                    'class' => 'input input-bordered w-full',
                    'placeholder' => 'z.B.: Berlin (Hybrid), Remote, München...'
                ]
            ])
            // ❌ WIRD ENTFERNT – Status wird über die Submit-Buttons gesteuert
            // ->add('statut', ChoiceType::class, [...])
            
            ->add('expiresAt', DateType::class, [
                'widget' => 'single_text',
                'format' => 'dd/MM/yyyy',
                'html5' => false,
                'required' => false,
                'label' => 'Ablaufdatum',
                'attr' => [
                    'class' => 'form-input',
                    'placeholder' => 'tt/mm/jjjj'
                ]
            ])
            ->add('exigences', TextareaType::class, [
                'label' => 'Anforderungen der Position',
                'required' => false,
                'attr' => [
                    'class' => 'textarea textarea-bordered w-full',
                    'rows' => 4,
                    'placeholder' => 'Technische Fähigkeiten, Soft Skills...'
                ]
            ])
            ->add('avantages', TextareaType::class, [
                'label' => 'Vorteile',
                'required' => false,
                'attr' => [
                    'class' => 'textarea textarea-bordered w-full',
                    'rows' => 4,
                    'placeholder' => 'Unternehmensvorteile, Sozialleistungen...'
                ]
            ])
            ->add('salaireMin', MoneyType::class, [
                'label' => 'Mindestgehalt',
                'required' => false,
                'currency' => 'EUR',
                'attr' => ['class' => 'input input-bordered w-full']
            ])
            ->add('salaireMax', MoneyType::class, [
                'label' => 'Höchstgehalt',
                'required' => false,
                'currency' => 'EUR',
                'attr' => ['class' => 'input input-bordered w-full']
            ])
            ->add('experienceRequise', NumberType::class, [
                'label' => 'Erforderliche Erfahrung (Jahre)',
                'required' => false,
                'constraints' => [new Positive()],
                'attr' => ['class' => 'input input-bordered w-full']
            ])
            ->add('teletravailPossible', CheckboxType::class, [
                'label' => 'Homeoffice möglich',
                'required' => false,
                'row_attr' => [
                    'class' => 'flex items-center gap-2'  // ← Style appliqué au conteneur principal
                ],
                'label_attr' => [
                    'class' => 'cursor-pointer' // Optionnel : mba hiova cursor rehefa manindry ny label
                ],
                'attr' => [
                    'class' => 'checkbox'
                ],
            ]);

        // Unternehmensfeld – vereinfacht
        $builder->add('company', EntityType::class, [
            'label' => 'Unternehmen *',
            'class' => Companies::class,
            'choice_label' => 'companyName',
            'placeholder' => 'Wählen Sie ein Unternehmen',
            'attr' => ['class' => 'select select-bordered w-full']
        ]);

        // Felder für Sektoren und erforderliche Kompetenzen (optional)
        $builder
            ->add('secteurs', CollectionType::class, [
                'label' => 'Betroffene Sektoren',
                'entry_type' => TextType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'prototype' => true,
                'required' => false,
                'entry_options' => [
                    'attr' => ['class' => 'input input-bordered mb-2'],
                    'label' => false
                ],
                'attr' => ['class' => 'secteurs-collection']
            ])
            ->add('competencesRequises', CollectionType::class, [
                'label' => 'Erforderliche Kompetenzen',
                'entry_type' => TextType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'prototype' => true,
                'required' => false,
                'entry_options' => [
                    'attr' => ['class' => 'input input-bordered mb-2'],
                    'label' => false
                ],
                'attr' => ['class' => 'competences-collection']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Offre::class,
        ]);
    }
}
