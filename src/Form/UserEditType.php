<?php

namespace App\Form;

use App\Form\Data\UserEditData;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** @extends AppFormType<UserEditData> */
class UserEditType extends AppFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('username', TextType::class)
            ->add('roles', ChoiceType::class, [
                'choices' => array_combine(UserEditData::ASSIGNABLE_ROLES, UserEditData::ASSIGNABLE_ROLES),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'invalid_message' => 'Невідома роль.',
            ])
            ->add('blocked', CheckboxType::class, ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefaults(['data_class' => UserEditData::class, 'csrf_token_id' => 'admin_user']);
    }
}
