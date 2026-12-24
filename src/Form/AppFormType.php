<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Спільні налаштування: поля без префікса форми та зрозуміле повідомлення про CSRF.
 *
 * @template TData
 * @extends AbstractType<TData>
 */
abstract class AppFormType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('csrf_message', 'Сторінка застаріла. Надішліть форму ще раз.');
    }

    public function getBlockPrefix(): string
    {
        return '';
    }
}
