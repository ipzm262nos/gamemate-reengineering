<?php

namespace App\Form;

use App\Entity\Game;
use App\Form\Data\RoomData;
use App\Repository\GameRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AppFormType<RoomData> */
class RoomType extends AppFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('game_id', EntityType::class, [
                'property_path' => 'game',
                'class' => Game::class,
                'query_builder' => static fn (GameRepository $games): QueryBuilder => $games->createCatalogQuery(),
                'choice_label' => static fn (Game $game): string => sprintf('%s (%s)', $game->getTitle(), $game->getGenreNames()),
                'invalid_message' => 'Гру не знайдено.',
            ])
            ->add('maxPlayers', IntegerType::class, [
                'attr' => ['min' => 2, 'max' => 10],
                'invalid_message' => 'Вкажіть кількість гравців числом.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults(['data_class' => RoomData::class, 'csrf_token_id' => 'room']);
    }
}
