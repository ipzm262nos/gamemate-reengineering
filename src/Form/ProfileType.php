<?php

namespace App\Form;

use App\Entity\Game;
use App\Enum\SkillLevel;
use App\Form\Data\ProfileData;
use App\Repository\GameRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AppFormType<ProfileData> */
class ProfileType extends AppFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nickname', TextType::class)
            ->add('skillLevel', EnumType::class, [
                'class' => SkillLevel::class,
                'choice_label' => 'value',
                'invalid_message' => 'Оберіть рівень гри зі списку.',
            ])
            ->add('favoriteGames', EntityType::class, [
                'class' => Game::class,
                'query_builder' => static fn (GameRepository $games): QueryBuilder => $games->createQueryBuilder('g')->orderBy('g.id'),
                'choice_label' => 'title',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'invalid_message' => 'Оберіть ігри з каталогу.',
            ])
            ->add('bio', TextareaType::class, ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults(['data_class' => ProfileData::class, 'csrf_token_id' => 'profile']);
    }
}
