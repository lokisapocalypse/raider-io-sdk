<?php

declare(strict_types=1);

namespace Fusani\RaiderIO\Live;

use Fusani\RaiderIO\Difficulty;
use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Exception\RaiderIOException;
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
    /**
     * The seconds to wait for a request. Raider.IO can take over 40 to answer a raiding request it hasn't cached.
     */
    protected const TIMEOUT = 60.0;

    protected Raiding $raiding;

    /**
     * Builds the raiding service the way a consumer of the SDK would, with the api key in the `RAIDER_IO_ACCESS_KEY`
     * environment variable, if it's set, and the longer timeout the README suggests for raiding.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $accessKey = getenv('RAIDER_IO_ACCESS_KEY');

        $this->raiding = (new ServiceFactory(
            timeout: self::TIMEOUT,
            accessKey: $accessKey === false ? null : $accessKey,
        ))->createRaidingService();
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

    /**
     * Checks that a finished raid's world rankings come in rank order, the page and limit asked for, each with a guild
     * and the bosses it killed. Nerub-ar Palace's rankings won't change now The War Within is over.
     *
     * @return void
     */
    public function testGetRaidRankings(): void
    {
        $data = $this->raiding->getRaidRankings('nerubar-palace', Difficulty::Mythic, limit: 10, page: 1);

        $this->assertIsList($data['raidRankings'] ?? null);
        $this->assertCount(10, $data['raidRankings']);
        foreach ($data['raidRankings'] as $i => $ranking) {
            $this->assertIsArray($ranking);
            $this->assertSame(11 + $i, $ranking['rank'] ?? null);
            $this->assertIsInt($ranking['regionRank'] ?? null);
            $this->assertIsArray($ranking['guild'] ?? null);
            $this->assertIsString($ranking['guild']['name'] ?? null);
            $this->assertIsArray($ranking['guild']['realm'] ?? null);
            $this->assertIsArray($ranking['guild']['region'] ?? null);
            $this->assertIsList($ranking['encountersDefeated'] ?? null);
            $this->assertNotEmpty($ranking['encountersDefeated']);
            foreach ($ranking['encountersDefeated'] as $encounter) {
                $this->assertIsArray($encounter);
                $this->assertIsString($encounter['slug'] ?? null);
            }
        }
    }

    /**
     * Checks that a realm's rankings have only guilds from it and the realms connected to it, so the region and realm
     * get sent the way the api reads them. Tarren Mill is connected to Dentarg, whose guilds are ranked with it.
     *
     * @return void
     */
    public function testGetRaidRankingsForRealm(): void
    {
        $data = $this->raiding->getRaidRankings('nerubar-palace', Difficulty::Heroic, Region::EU, 'Tarren Mill');

        $this->assertIsList($data['raidRankings'] ?? null);
        $this->assertNotEmpty($data['raidRankings']);
        $connectedRealms = [];
        $realms = [];
        foreach ($data['raidRankings'] as $ranking) {
            $this->assertIsArray($ranking);
            $this->assertIsArray($ranking['guild'] ?? null);
            $this->assertIsArray($ranking['guild']['region'] ?? null);
            $this->assertSame('eu', $ranking['guild']['region']['slug'] ?? null);
            $this->assertIsArray($ranking['guild']['realm'] ?? null);
            $this->assertIsInt($ranking['guild']['realm']['connectedRealmId'] ?? null);
            $this->assertIsString($ranking['guild']['realm']['slug'] ?? null);
            $connectedRealms[] = $ranking['guild']['realm']['connectedRealmId'];
            $realms[] = $ranking['guild']['realm']['slug'];
        }

        $this->assertCount(1, array_unique($connectedRealms));
        $this->assertContains('tarren-mill', $realms);
    }

    /**
     * Checks that an unknown realm throws a NotFoundException, so a change in the api's "Could not find" message gets
     * caught.
     *
     * @return void
     */
    public function testGetRaidRankingsForUnknownRealm(): void
    {
        $this->expectException(NotFoundException::class);

        $this->raiding->getRaidRankings('nerubar-palace', Difficulty::Mythic, Region::EU, 'Not A Realm');
    }

    /**
     * Checks that a finished raid's boss rankings are the top 50 in rank order, each with a guild and its kills of
     * that boss. Queen Ansurek's rankings won't change now The War Within is over.
     *
     * @return void
     */
    public function testGetBossRankings(): void
    {
        $data = $this->raiding->getBossRankings('nerubar-palace', 'queen-ansurek', Difficulty::Mythic);

        $this->assertIsList($data['bossRankings'] ?? null);
        $this->assertCount(50, $data['bossRankings']);
        foreach ($data['bossRankings'] as $i => $ranking) {
            $this->assertIsArray($ranking);
            $this->assertSame(1 + $i, $ranking['rank'] ?? null);
            $this->assertIsInt($ranking['regionRank'] ?? null);
            $this->assertIsArray($ranking['guild'] ?? null);
            $this->assertIsString($ranking['guild']['name'] ?? null);
            $this->assertIsList($ranking['encountersDefeated'] ?? null);
            $this->assertNotEmpty($ranking['encountersDefeated']);
            foreach ($ranking['encountersDefeated'] as $encounter) {
                $this->assertIsArray($encounter);
                $this->assertSame('queen-ansurek', $encounter['slug'] ?? null);
            }
        }
    }

    /**
     * Checks that a realm's boss rankings have only guilds from it and the realms connected to it, so the region and
     * realm get sent the way the api reads them.
     *
     * @return void
     */
    public function testGetBossRankingsForRealm(): void
    {
        $data = $this->raiding->getBossRankings(
            'nerubar-palace',
            'queen-ansurek',
            Difficulty::Heroic,
            Region::EU,
            'Tarren Mill'
        );

        $this->assertIsList($data['bossRankings'] ?? null);
        $this->assertNotEmpty($data['bossRankings']);
        $connectedRealms = [];
        foreach ($data['bossRankings'] as $ranking) {
            $this->assertIsArray($ranking);
            $this->assertIsArray($ranking['guild'] ?? null);
            $this->assertIsArray($ranking['guild']['region'] ?? null);
            $this->assertSame('eu', $ranking['guild']['region']['slug'] ?? null);
            $this->assertIsArray($ranking['guild']['realm'] ?? null);
            $this->assertIsInt($ranking['guild']['realm']['connectedRealmId'] ?? null);
            $connectedRealms[] = $ranking['guild']['realm']['connectedRealmId'];
        }

        $this->assertCount(1, array_unique($connectedRealms));
    }

    /**
     * Checks that a boss from another raid throws a NotFoundException, so a change in the api's "Could not find"
     * message gets caught.
     *
     * @return void
     */
    public function testGetBossRankingsForBossFromAnotherRaid(): void
    {
        $this->expectException(NotFoundException::class);

        $this->raiding->getBossRankings('nerubar-palace', 'kithix', Difficulty::Mythic, Region::US);
    }

    /**
     * Checks that a finished raid's world progression has an entry for each of its 8 bosses, in order, each with a
     * count of guilds and up to three of them, and that the first guilds to kill the last boss are there. Nerub-ar
     * Palace's progression won't change now The War Within is over.
     *
     * @return void
     */
    public function testGetProgression(): void
    {
        $data = $this->raiding->getProgression('nerubar-palace', Difficulty::Mythic);

        $this->assertIsList($data['progression'] ?? null);
        $this->assertCount(8, $data['progression']);
        foreach ($data['progression'] as $i => $entry) {
            $this->assertIsArray($entry);
            $this->assertSame(1 + $i, $entry['progress'] ?? null);
            $this->assertIsInt($entry['totalGuilds'] ?? null);
            $this->assertGreaterThan(0, $entry['totalGuilds']);
            $this->assertIsList($entry['guilds'] ?? null);
            $this->assertNotEmpty($entry['guilds']);
            $this->assertLessThanOrEqual(3, count($entry['guilds']));
            foreach ($entry['guilds'] as $guild) {
                $this->assertIsArray($guild);
                $this->assertIsString($guild['defeatedAt'] ?? null);
                $this->assertIsArray($guild['guild'] ?? null);
                $this->assertIsString($guild['guild']['name'] ?? null);
            }
        }

        $lastBoss = $data['progression'][7];
        $this->assertIsArray($lastBoss);
        $this->assertIsArray($lastBoss['guilds']);
        $this->assertContains('Liquid', array_column(array_column($lastBoss['guilds'], 'guild'), 'name'));
    }

    /**
     * Checks that a region's progression has only guilds from it, so the region gets sent the way the api reads it.
     *
     * @return void
     */
    public function testGetProgressionForRegion(): void
    {
        $data = $this->raiding->getProgression('nerubar-palace', Difficulty::Heroic, Region::EU);

        $this->assertIsList($data['progression'] ?? null);
        $this->assertNotEmpty($data['progression']);
        $guilds = 0;
        foreach ($data['progression'] as $entry) {
            $this->assertIsArray($entry);
            $this->assertIsList($entry['guilds'] ?? null);
            foreach ($entry['guilds'] as $guild) {
                $this->assertIsArray($guild);
                $this->assertIsArray($guild['guild'] ?? null);
                $this->assertIsArray($guild['guild']['region'] ?? null);
                $this->assertSame('eu', $guild['guild']['region']['slug'] ?? null);
                $guilds++;
            }
        }

        $this->assertGreaterThan(0, $guilds);
    }

    /**
     * Checks that an unknown raid throws a RaiderIOException, since the api answers it with a 400, not a 404.
     *
     * @return void
     */
    public function testGetProgressionForUnknownRaid(): void
    {
        $this->expectException(RaiderIOException::class);

        $this->raiding->getProgression('not-a-raid', Difficulty::Mythic);
    }

    /**
     * Checks that a finished raid's world hall of fame has an entry for each of its 8 bosses, in order, each with a
     * first kill, a count of guilds and the first three of them, and that Liquid is first to finish it. Nerub-ar
     * Palace's hall of fame won't change now The War Within is over.
     *
     * @return void
     */
    public function testGetHallOfFame(): void
    {
        $data = $this->raiding->getHallOfFame('nerubar-palace', Difficulty::Mythic);

        $this->assertIsArray($data['hallOfFame'] ?? null);
        $hallOfFame = $data['hallOfFame'];
        $this->assertIsList($hallOfFame['bossKills'] ?? null);
        $this->assertCount(8, $hallOfFame['bossKills']);
        foreach ($hallOfFame['bossKills'] as $i => $kill) {
            $this->assertIsArray($kill);
            $this->assertIsString($kill['boss'] ?? null);
            $this->assertIsArray($kill['bossSummary'] ?? null);
            $this->assertSame($i, $kill['bossSummary']['ordinal'] ?? null);
            $this->assertIsString($kill['firstDefeatedAt'] ?? null);
            $this->assertIsArray($kill['defeatedBy'] ?? null);
            $this->assertIsInt($kill['defeatedBy']['totalCount'] ?? null);
            $this->assertGreaterThan(0, $kill['defeatedBy']['totalCount']);
            $this->assertIsList($kill['defeatedBy']['guilds'] ?? null);
            $this->assertCount(3, $kill['defeatedBy']['guilds']);
            foreach ($kill['defeatedBy']['guilds'] as $guild) {
                $this->assertIsArray($guild);
                $this->assertIsString($guild['defeatedAt'] ?? null);
                $this->assertIsArray($guild['guild'] ?? null);
                $this->assertIsString($guild['guild']['name'] ?? null);
            }
        }

        $this->assertIsList($hallOfFame['winningGuilds'] ?? null);
        $this->assertNotEmpty($hallOfFame['winningGuilds']);
        $winner = $hallOfFame['winningGuilds'][0];
        $this->assertIsArray($winner);
        $this->assertSame(1, $winner['rank'] ?? null);
        $this->assertIsArray($winner['guild'] ?? null);
        $this->assertSame('Liquid', $winner['guild']['name'] ?? null);
    }

    /**
     * Checks that a region's hall of fame has only guilds from it, so the region gets sent the way the api reads it.
     *
     * @return void
     */
    public function testGetHallOfFameForRegion(): void
    {
        $data = $this->raiding->getHallOfFame('nerubar-palace', Difficulty::Heroic, Region::EU);

        $this->assertIsArray($data['hallOfFame'] ?? null);
        $this->assertIsList($data['hallOfFame']['bossKills'] ?? null);
        $this->assertIsList($data['hallOfFame']['winningGuilds'] ?? null);

        $guilds = array_column($data['hallOfFame']['winningGuilds'], 'guild');
        foreach ($data['hallOfFame']['bossKills'] as $kill) {
            $this->assertIsArray($kill);
            $this->assertIsArray($kill['defeatedBy'] ?? null);
            $this->assertIsList($kill['defeatedBy']['guilds'] ?? null);
            $guilds = [...$guilds, ...array_column($kill['defeatedBy']['guilds'], 'guild')];
        }

        $this->assertNotEmpty($guilds);
        foreach ($guilds as $guild) {
            $this->assertIsArray($guild);
            $this->assertIsArray($guild['region'] ?? null);
            $this->assertSame('eu', $guild['region']['slug'] ?? null);
        }
    }

    /**
     * Checks that an unknown raid throws a RaiderIOException, since the api answers it with a 400, not a 404.
     *
     * @return void
     */
    public function testGetHallOfFameForUnknownRaid(): void
    {
        $this->expectException(RaiderIOException::class);

        $this->raiding->getHallOfFame('not-a-raid', Difficulty::Mythic);
    }
}
