<?php

declare(strict_types=1);

namespace Fusani\RaiderIO\Live;

use Fusani\RaiderIO\Exception\NotFoundException;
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

    /**
     * Checks that the current season's score tiers come back highest score first, each with a score and a hex color.
     * The tiers move during a season, so only their shape and order are checked.
     *
     * @return void
     */
    public function testGetScoreTiers(): void
    {
        $tiers = $this->mythicPlus->getScoreTiers();

        $this->assertIsList($tiers);
        $this->assertNotEmpty($tiers);
        foreach ($tiers as $tier) {
            $this->assertIsArray($tier);
            $this->assertIsInt($tier['score'] ?? null);
            $this->assertIsString($tier['rgbHex'] ?? null);
            $this->assertMatchesRegularExpression('/\A#[0-9a-f]{6}\z/i', $tier['rgbHex']);
        }

        $scores = array_column($tiers, 'score');
        $sorted = $scores;
        rsort($sorted);
        $this->assertSame($sorted, $scores);
    }

    /**
     * Checks that the season is sent, by comparing the tiers of two seasons that are over, whose top scores won't
     * change: The War Within's first season and Midnight's first, which ended in August 2026.
     *
     * @return void
     */
    public function testGetScoreTiersWithSeason(): void
    {
        $warWithin = $this->mythicPlus->getScoreTiers('season-tww-1');
        $midnight = $this->mythicPlus->getScoreTiers('season-mn-1');

        $this->assertIsArray($warWithin[0] ?? null);
        $this->assertIsArray($midnight[0] ?? null);
        $this->assertSame(3725, $warWithin[0]['score'] ?? null);
        $this->assertSame(4375, $midnight[0]['score'] ?? null);
    }

    /**
     * Checks that a page of the current season's world leaderboard comes back in rank order from rank 1, each run with
     * a score and a dungeon. The runs change all season, and a new season can have fewer than 20, so only their shape
     * and order are checked.
     *
     * @return void
     */
    public function testGetRuns(): void
    {
        $runs = $this->mythicPlus->getRuns();

        $this->assertIsList($runs['rankings'] ?? null);
        $this->assertNotEmpty($runs['rankings']);
        $this->assertLessThanOrEqual(20, count($runs['rankings']));
        foreach ($runs['rankings'] as $ranking) {
            $this->assertIsArray($ranking);
            $this->assertIsNumeric($ranking['score'] ?? null);
            $this->assertIsArray($ranking['run'] ?? null);
            $this->assertIsArray($ranking['run']['dungeon'] ?? null);
            $this->assertIsString($ranking['run']['dungeon']['slug'] ?? null);
        }

        $ranks = array_column($runs['rankings'], 'rank');
        $sorted = $ranks;
        sort($sorted);
        $this->assertSame(1, $ranks[0] ?? null);
        $this->assertSame($sorted, $ranks);
        $this->assertIsArray($runs['params'] ?? null);
        $this->assertSame('world', $runs['params']['region'] ?? null);
    }

    /**
     * Checks that every parameter is sent, using Midnight's first season, which is over: the runs come back for the
     * season, region, dungeon and page asked for, and the api echoes the affix.
     *
     * @return void
     */
    public function testGetRunsWithEveryParameter(): void
    {
        $runs = $this->mythicPlus->getRuns('season-mn-1', Region::EU, 'nexuspoint-xenas', 'fortified', 1);

        $this->assertIsList($runs['rankings'] ?? null);
        $this->assertNotEmpty($runs['rankings']);
        $this->assertIsArray($runs['rankings'][0]);
        $this->assertSame(21, $runs['rankings'][0]['rank'] ?? null);
        foreach ($runs['rankings'] as $ranking) {
            $this->assertIsArray($ranking);
            $this->assertIsArray($ranking['run'] ?? null);
            $this->assertSame('season-mn-1', $ranking['run']['season'] ?? null);
            $this->assertIsArray($ranking['run']['dungeon'] ?? null);
            $this->assertSame('nexuspoint-xenas', $ranking['run']['dungeon']['slug'] ?? null);
        }

        $expected = [
            'affixes' => 'fortified',
            'dungeon' => 'nexuspoint-xenas',
            'page' => 1,
            'region' => 'eu',
            'season' => 'season-mn-1',
        ];
        $this->assertIsArray($runs['params'] ?? null);
        $sent = array_intersect_key($runs['params'], $expected);
        ksort($sent);
        $this->assertSame($expected, $sent);
    }

    /**
     * Checks that a run from the current season's leaderboard comes back in full, as the same run with its roster. The
     * leaderboard changes all season, so the run is taken from getRuns() rather than fixed.
     *
     * @return void
     */
    public function testGetRunDetails(): void
    {
        $runs = $this->mythicPlus->getRuns();
        $this->assertIsList($runs['rankings'] ?? null);
        $this->assertIsArray($runs['rankings'][0] ?? null);
        $this->assertIsArray($runs['rankings'][0]['run'] ?? null);
        $listed = $runs['rankings'][0]['run'];
        $this->assertIsString($listed['season'] ?? null);
        $this->assertIsInt($listed['keystone_run_id'] ?? null);

        $run = $this->mythicPlus->getRunDetails($listed['season'], $listed['keystone_run_id']);

        $this->assertSame($listed['season'], $run['season'] ?? null);
        $this->assertSame($listed['keystone_run_id'], $run['keystone_run_id'] ?? null);
        $this->assertSame($listed['mythic_level'] ?? null, $run['mythic_level'] ?? null);
        $this->assertIsList($run['roster'] ?? null);
        $this->assertNotEmpty($run['roster']);
    }

    /**
     * Checks that the season is sent, using a run from Midnight's first season, which is over: the same id in another
     * season is a different run, so the dungeon only matches if the season reached the api.
     *
     * @return void
     */
    public function testGetRunDetailsWithSeason(): void
    {
        $run = $this->mythicPlus->getRunDetails('season-mn-1', 27177711);

        $this->assertSame('season-mn-1', $run['season'] ?? null);
        $this->assertSame(27177711, $run['keystone_run_id'] ?? null);
        $this->assertIsArray($run['dungeon'] ?? null);
        $this->assertSame('algethar-academy', $run['dungeon']['slug'] ?? null);
    }

    /**
     * Checks that a run id that doesn't exist throws a NotFoundException.
     *
     * @return void
     */
    public function testGetRunDetailsNotFound(): void
    {
        $this->expectException(NotFoundException::class);

        $this->mythicPlus->getRunDetails('season-mn-1', 999999999);
    }
}
