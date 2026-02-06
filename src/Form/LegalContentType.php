<?php

namespace App\Form;

use App\Entity\LegalContent;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LegalContentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
           ->add('type', ChoiceType::class, [
                'label' => 'Seitentyp',
                'choices' => [
                    'Impressum (DE)' => 'mentions_legales',
                    'Datenschutzerklärung (DE/VI/EN)' => 'privacy_policy',
                    'Allgemeine Geschäftsbedingungen (DE)' => 'terms_conditions',
                    'Cookie-Richtlinie (DE/VI/EN)' => 'cookies',
                ],
                'attr' => [
                    'class' => 'w-full bg-gray-800 border border-gray-700 text-white rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500'
                ],
                'placeholder' => 'Typ auswählen',
            ])
            ->add('language', ChoiceType::class, [
                'label' => 'Sprache',
                'choices' => [
                    'Deutsch' => 'de',
                    'Vietnamesisch' => 'vi',
                    'Englisch' => 'en',
                ],
                'attr' => ['class' => 'form-select'],
                'placeholder' => 'Sprache auswählen',
                'required' => true,
            ])
            ->add('title', TextType::class, [
                'label' => 'Titel',
                'attr' => [
                    'class' => 'form-control',
                    'placeholder' => 'z.B.: Impressum'
                ],
            ])
            // ->add('version', TextType::class, [
            //     'label' => 'Version',
            //     'attr' => [
            //         'class' => 'form-control',
            //         'placeholder' => 'z.B.: v2.1'
            //     ],
            //     'required' => false,
            // ])
            ->add('content', TextareaType::class, [
                'label' => 'Inhalt',
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 15,
                    'placeholder' => 'Geben Sie den Inhalt der rechtlichen Seite ein...'
                ],
                'help' => 'Sie können einfaches HTML verwenden (p, strong, ul, li, usw.)'
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Diese Seite aktivieren',
                'required' => false,
                'attr' => ['class' => 'form-check-input'],
            ]);

        // Ereignis zum Filtern der Sprachen je nach gewähltem Typ
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) {
            $data = $event->getData();
            $form = $event->getForm();

            if ($data && $data->getType()) {
                $this->updateLanguageChoices($form, $data->getType());
            }
        });

        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) {
            $data = $event->getData();
            $form = $event->getForm();

            if (isset($data['type'])) {
                $this->updateLanguageChoices($form, $data['type']);
            }
        });
    }

    /**
     * Aktualisiert die Sprachoptionen basierend auf dem ausgewählten Typ
     */
    private function updateLanguageChoices($form, string $type): void
    {
        // Typen, die nur Deutsch erlauben
        $deOnlyTypes = ['mentions_legales', 'terms_conditions'];
        
        if (in_array($type, $deOnlyTypes)) {
            $choices = ['Deutsch' => 'de'];
        } else {
            $choices = [
                'Deutsch' => 'de',
                'Vietnamesisch' => 'vi',
                'Englisch' => 'en',
            ];
        }

        $form->add('language', ChoiceType::class, [
            'label' => 'Sprache',
            'choices' => $choices,
            'attr' => ['class' => 'form-select'],
            'placeholder' => 'Sprache auswählen',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => LegalContent::class,
        ]);
    }
}
