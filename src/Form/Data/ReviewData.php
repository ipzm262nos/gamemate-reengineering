<?php

namespace App\Form\Data;

use Symfony\Component\Validator\Constraints as Assert;

class ReviewData
{
    #[Assert\NotNull(message: 'Оберіть оцінку.')]
    #[Assert\Range(notInRangeMessage: 'Оцінка повинна бути від {{ min }} до {{ max }}.', min: 1, max: 5)]
    public ?int $score = 5;

    #[Assert\NotBlank(message: 'Текст відгуку не може бути порожнім.')]
    #[Assert\Length(max: 2000, maxMessage: 'Відгук не може бути довшим за {{ limit }} символів.')]
    public ?string $text = null;
}
