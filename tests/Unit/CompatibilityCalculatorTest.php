<?php

namespace App\Tests\Unit;

use App\Entity\Game;
use App\Entity\Profile;
use App\Enum\SkillLevel;
use App\Service\CompatibilityCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CompatibilityCalculatorTest extends TestCase
{
    #[DataProvider('cases')]
    public function testScore(string $mine, string $theirs, SkillLevel $level, ?float $rating, int $expected): void
    {
        $games = [];
        $profile = function (string $letters, SkillLevel $skill) use (&$games): Profile {
            $profile = (new Profile())->setSkillLevel($skill);
            foreach (array_filter(str_split($letters)) as $letter) {
                $profile->addFavoriteGame($games[$letter] ??= (new Game())->setTitle($letter));
            }

            return $profile;
        };
        $a = $profile($mine, SkillLevel::Beginner);
        $b = $profile($theirs, $level);
        $calculator = new CompatibilityCalculator();

        self::assertSame($expected, $calculator->score($a, $b, $rating));
        if ($rating === null) {
            $swapped = $calculator->score($b, $a, null);
            self::assertSame($expected, $swapped, 'Без рейтингу оцінка симетрична');
        }
    }

    public static function cases(): iterable
    {
        yield 'ideal match' => ['AB', 'AB', SkillLevel::Beginner, 5.0, 100];
        yield 'no ratings yet' => ['AB', 'AB', SkillLevel::Beginner, null, 93];
        yield 'half of games' => ['AB', 'BC', SkillLevel::Beginner, 5.0, 70];
        yield 'neighbour level' => ['A', 'A', SkillLevel::Intermediate, 5.0, 87];
        yield 'opposite level' => ['A', 'A', SkillLevel::Pro, 5.0, 75];
        yield 'poor rating' => ['A', 'A', SkillLevel::Beginner, 1.0, 88];
        yield 'nothing in common' => ['A', 'B', SkillLevel::Pro, null, 8];
        yield 'no games at all' => ['', '', SkillLevel::Beginner, null, 33];
    }
}
