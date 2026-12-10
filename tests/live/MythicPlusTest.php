<?php

declare(strict_types=1);

namespace Fusani\RaiderIO\Live;

use Fusani\RaiderIO\Expansion;
use Fusani\RaiderIO\Language;
use Fusani\RaiderIO\MythicPlus;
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
class MythicPlusTest extends TestCase
{
    protected MythicPlus $mythicPlus;

    /**
     * Builds the Mythic+ service the way a consumer of the SDK would, with the api key in the `RAIDER_IO_ACCESS_KEY`
     * environment variable, if it's set.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $accessKey = getenv('RAIDER_IO_ACCESS_KEY');

        $this->mythicPlus = (new ServiceFactory(accessKey: $accessKey === false ? null : $accessKey))
            ->createMythicPlusService();
    }

    /**
     * Checks that the week's affixes come back for the region, each with an id and a name. The affixes change every
     * week, so only their shape is checked.
     *
     * @return void
     */
    public function testGetAffixes(): void
    {
        $affixes = $this->mythicPlus->getAffixes(Region::EU);

        $this->assertSame(Region::EU->value, $affixes['region'] ?? null);
        $this->assertIsString($affixes['title'] ?? null);
        $this->assertIsList($affixes['affix_details'] ?? null);
        $this->assertNotEmpty($affixes['affix_details']);
        foreach ($affixes['affix_details'] as $affix) {
            $this->assertIsArray($affix);
            $this->assertIsInt($affix['id'] ?? null);
            $this->assertIsString($affix['name'] ?? null);
        }
    }

    /**
     * Checks that the language is sent, by asking for the same affixes in English and German: the ids match and the
     * combined title is translated. Skipped if the weekly reset falls between the two requests, since the affixes then
     * differ.
     *
     * @return void
     */
    public function testGetAffixesWithLanguage(): void
    {
        $english = $this->mythicPlus->getAffixes(Region::EU);
        $german = $this->mythicPlus->getAffixes(Region::EU, Language::German);

        // the leaderboard url names the week's affixes in English whatever the language, so it changes only at a reset
        if (($english['leaderboard_url'] ?? null) !== ($german['leaderboard_url'] ?? null)) {
            $this->markTestSkipped('The weekly reset came between the two requests.');
        }

        $this->assertIsArray($english['affix_details'] ?? null);
        $this->assertIsArray($german['affix_details'] ?? null);
        $this->assertSame(array_column($english['affix_details'], 'id'), array_column($german['affix_details'], 'id'));
        $this->assertNotSame($english['title'], $german['title']);
    }

    /**
     * Checks that the expansion has seasons and dungeons, each season with a slug and a start time in each region and
     * each dungeon with an id, a slug and a name, so a renumbered expansion id gets caught.
     *
     * @param Expansion $expansion the expansion to check
     * @return void
     */
    #[DataProvider('expansionProvider')]
    public function testGetStaticData(Expansion $expansion): void
    {
        $data = $this->mythicPlus->getStaticData($expansion);

        $this->assertIsList($data['seasons'] ?? null);
        $this->assertNotEmpty($data['seasons']);
        foreach ($data['seasons'] as $season) {
            $this->assertIsArray($season);
            $this->assertIsString($season['slug'] ?? null);
            $this->assertIsArray($season['starts'] ?? null, $season['slug']);
            $this->assertArrayHasKey(Region::US->value, $season['starts'], $season['slug']);
        }

        $this->assertIsList($data['dungeons'] ?? null);
        $this->assertNotEmpty($data['dungeons']);
        foreach ($data['dungeons'] as $dungeon) {
            $this->assertIsArray($dungeon);
            $this->assertIsInt($dungeon['id'] ?? null);
            $this->assertIsString($dungeon['slug'] ?? null, (string) $dungeon['id']);
            $this->assertIsString($dungeon['name'] ?? null, (string) $dungeon['id']);
        }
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
     * Checks that the static data is for the expansion asked for, using The War Within's first season and one of its
     * dungeons, which won't change now the expansion is over.
     *
     * @return void
     */
    public function testGetStaticDataForExpansion(): void
    {
        $data = $this->mythicPlus->getStaticData(Expansion::TheWarWithin);

        $this->assertIsArray($data['seasons'] ?? null);
        $this->assertIsArray($data['dungeons'] ?? null);
        $this->assertContains('season-tww-1', array_column($data['seasons'], 'slug'));
        $this->assertContains('arakara-city-of-echoes', array_column($data['dungeons'], 'slug'));
    }
}
