<?php

namespace App\Form;

use App\Entity\Game;
use App\Entity\Genre;
use App\Enum\SkillLevel;
use App\Form\Data\LobbyFilterData;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AppFormType<LobbyFilterData> */
class LobbyFilterType extends AppFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('game', EntityType::class, [
                'class' => Game::class,
                'choice_label' => 'title',
                'required' => false,
                'placeholder' => 'Усі ігри',
            ])
            ->add('genre', EntityType::class, [
                'class' => Genre::class,
                'choice_label' => 'title',
                'required' => false,
                'placeholder' => 'Усі жанри',
            ])
            ->add('skill', EnumType::class, [
                'class' => SkillLevel::class,
                'choice_label' => 'value',
                'required' => false,
                'placeholder' => 'Будь-який рівень',
            ])
            ->add('free', CheckboxType::class, ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults([
            'data_class' => LobbyFilterData::class,
            'method' => 'GET',
            // Форма лише читає дані, а адресою з фільтрами можна поділитися
            'csrf_protection' => false,
            'allow_extra_fields' => true,
        ]);
    }
}
