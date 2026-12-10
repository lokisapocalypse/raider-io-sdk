<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Expansion::class)]
class ExpansionTest extends TestCase
{
    /**
     * Checks that an expansion is backed by the id the api expects, and can be built back from it.
     *
     * @param Expansion $expansion the expansion
     * @param int $id the id the api uses for it
     * @return void
     */
    #[DataProvider('expansionProvider')]
    public function testValue(Expansion $expansion, int $id): void
    {
        $this->assertSame($id, $expansion->value);
        $this->assertSame($expansion, Expansion::from($id));
    }

    /**
     * Checks that every expansion has an id listed for it, so a new one gets checked too.
     *
     * @return void
     */
    public function testEveryExpansionIsListed(): void
    {
        $listed = array_map(fn (array $case): Expansion => $case[0], self::expansionProvider());

        $this->assertSame(Expansion::cases(), array_values($listed));
    }

    /**
     * Lists each expansion with the id the api uses for it.
     *
     * @return array<string, array{Expansion, int}>
     */
    public static function expansionProvider(): array
    {
        return [
            'Legion' => [Expansion::Legion, 6],
            'Battle for Azeroth' => [Expansion::BattleForAzeroth, 7],
            'Shadowlands' => [Expansion::Shadowlands, 8],
            'Dragonflight' => [Expansion::Dragonflight, 9],
            'The War Within' => [Expansion::TheWarWithin, 10],
            'Midnight' => [Expansion::Midnight, 11],
        ];
    }
}
