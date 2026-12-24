<?php

namespace App\Form;

use App\Form\Data\ReviewData;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AppFormType<ReviewData> */
class ReviewType extends AppFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $scores = [];
        foreach (range(5, 1) as $score) {
            $scores[str_repeat('⭐', $score)." $score/5"] = $score;
        }

        $builder
            ->add('score', ChoiceType::class, ['choices' => $scores, 'invalid_message' => 'Оцінка повинна бути від 1 до 5.'])
            ->add('text', TextareaType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults(['data_class' => ReviewData::class, 'csrf_token_id' => 'review']);
    }
}
