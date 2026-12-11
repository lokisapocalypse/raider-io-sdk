<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Difficulty::class)]
class DifficultyTest extends TestCase
{
    /**
     * Checks that a difficulty is backed by the value the api expects, and can be built back from it.
     *
     * @param Difficulty $difficulty the difficulty
     * @param string $value the value the api uses for it
     * @return void
     */
    #[DataProvider('difficultyProvider')]
    public function testValue(Difficulty $difficulty, string $value): void
    {
        $this->assertSame($value, $difficulty->value);
        $this->assertSame($difficulty, Difficulty::from($value));
    }

    /**
     * Checks that every difficulty has a value listed for it, so a new one gets checked too.
     *
     * @return void
     */
    public function testEveryDifficultyIsListed(): void
    {
        $listed = array_map(fn (array $case): Difficulty => $case[0], self::difficultyProvider());

        $this->assertSame(Difficulty::cases(), array_values($listed));
    }

    /**
     * Lists each difficulty with the value the api uses for it.
     *
     * @return array<string, array{Difficulty, string}>
     */
    public static function difficultyProvider(): array
    {
        return [
            'Normal' => [Difficulty::Normal, 'normal'],
            'Heroic' => [Difficulty::Heroic, 'heroic'],
            'Mythic' => [Difficulty::Mythic, 'mythic'],
        ];
    }
}
