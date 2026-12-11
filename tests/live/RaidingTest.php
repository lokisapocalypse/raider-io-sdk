<?php

declare(strict_types=1);

namespace Fusani\RaiderIO\Live;

use Fusani\RaiderIO\Expansion;
use Fusani\RaiderIO\Raiding;
use Fusani\RaiderIO\Region;
use Fusani\RaiderIO\ServiceFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Calls the real Raider.IO api, to check the SDK still matches it. Run with `composer test:live`.
 */
#[CoversNothing]
#[Group('live')]
class RaidingTest extends TestCase
{
    protected Raiding $raiding;

    /**
     * Builds the raiding service the way a consumer of the SDK would, with the api key in the `RAIDER_IO_ACCESS_KEY`
     * environment variable, if it's set.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $accessKey = getenv('RAIDER_IO_ACCESS_KEY');

        $this->raiding = (new ServiceFactory(accessKey: $accessKey === false ? null : $accessKey))
            ->createRaidingService();
    }

    /**
     * Checks that the expansion has raids, each with a slug, a start time in each region and bosses with an id, a slug
     * and a name, so a renumbered expansion id gets caught. A raid that hasn't opened yet may not list its bosses, so
     * only the expansion as a whole has to have some.
     *
     * @param Expansion $expansion the expansion to check
     * @return void
     */
    #[DataProvider('expansionProvider')]
    public function testGetStaticData(Expansion $expansion): void
    {
        $data = $this->raiding->getStaticData($expansion);

        $this->assertIsList($data['raids'] ?? null);
        $this->assertNotEmpty($data['raids']);
        $encounters = 0;
        foreach ($data['raids'] as $raid) {
            $this->assertIsArray($raid);
            $this->assertIsInt($raid['id'] ?? null);
            $this->assertIsString($raid['slug'] ?? null);
            $this->assertIsString($raid['name'] ?? null, $raid['slug']);
            $this->assertIsString($raid['short_name'] ?? null, $raid['slug']);
            if (array_key_exists('icon', $raid)) {
                $this->assertIsString($raid['icon'], $raid['slug']);
            }
            $this->assertIsArray($raid['starts'] ?? null, $raid['slug']);
            $this->assertArrayHasKey(Region::US->value, $raid['starts'], $raid['slug']);
            $this->assertIsArray($raid['ends'] ?? null, $raid['slug']);

            $this->assertIsList($raid['encounters'] ?? null, $raid['slug']);
            $encounters += count($raid['encounters']);
            foreach ($raid['encounters'] as $encounter) {
                $this->assertIsArray($encounter);
                $this->assertIsInt($encounter['id'] ?? null, $raid['slug']);
                $this->assertIsString($encounter['slug'] ?? null, $raid['slug']);
                $this->assertIsString($encounter['name'] ?? null, $raid['slug']);
            }
        }

        $this->assertGreaterThan(0, $encounters);
    }

    /**
     * Lists every expansion, so each gets its own live test and a failure names it.
     *
     * @return array<string, array{Expansion}>
     */
    public static function expansionProvider(): array
    {
        $expansions = [];
        foreach (Expansion::cases() as $expansion) {
            $expansions[$expansion->name] = [$expansion];
        }

        return $expansions;
    }

    /**
     * Checks that the static data is for the expansion asked for, using The War Within's first raid and its first
     * boss, which won't change now the expansion is over.
     *
     * @return void
     */
    public function testGetStaticDataForExpansion(): void
    {
        $data = $this->raiding->getStaticData(Expansion::TheWarWithin);

        $this->assertIsArray($data['raids'] ?? null);
        $raids = array_column($data['raids'], null, 'slug');
        $palace = $raids['nerubar-palace'] ?? null;
        $this->assertIsArray($palace);
        $this->assertIsArray($palace['encounters'] ?? null);
        $this->assertContains('ulgrax-the-devourer', array_column($palace['encounters'], 'slug'));
    }
}
