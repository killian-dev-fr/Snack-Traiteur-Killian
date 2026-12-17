<?php

namespace App\Form;

use App\Entity\Plat;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotBlank;

class PlatType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom *',
                'attr' => [
                    'placeholder' => 'Ex: Cari Poulet, ...',
                    'maxlength' => 100,
                ],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description *',
                'required' => true,
                'constraints' => [
                    new NotBlank(message: 'La description du plat est obligatoire.'),
                ],
                'attr' => [
                    'placeholder' => 'Contenu du plat',
                    'rows' => 5,
                ],
            ])
            ->add('prix', NumberType::class, [
                'label' => 'Prix *',
                'scale' => 2,
                'html5' => false,
                'attr' => [
                    'placeholder' => 'Ex: 9,50',
                    'inputmode' => 'decimal',
                ],
            ])
            ->add('allergenes', TextType::class, [
                'label' => 'Allergènes',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: Oeufs, Gluten, Lait',
                    'maxlength' => 255,
                ],
            ])
            ->add('stockRestant', IntegerType::class, [
                'label' => 'Quantité',
                'required' => false,
                'attr' => [
                    'placeholder' => 'Ex: 5 (laisser vide si illimité)',
                    'min' => 0,
                    'inputmode' => 'numeric',
                ],
            ])
            ->add('photoFile', FileType::class, [
                'label' => $options['is_edit'] ? 'Modifier la photo' : 'Ajouter une photo',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new Image(
                        maxSize: '10M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Veuillez choisir une image JPEG, PNG ou WebP.',
                    ),
                ],
                'attr' => [
                    'accept' => 'image/jpeg,image/png,image/webp',
                ],
            ]);

        if ($options['is_edit']) {
            $builder
                ->add('estVisible', CheckboxType::class, [
                    'label' => 'Actif',
                    'required' => false,
                ])
                ->add('estDisponible', CheckboxType::class, [
                    'label' => 'Disponibilité',
                    'required' => false,
                ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Plat::class,
            'is_edit' => false,
        ]);
        $resolver->setAllowedTypes('is_edit', 'bool');
    }
}
