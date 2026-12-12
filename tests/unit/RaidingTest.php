<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Raiding::class)]
#[UsesClass(Difficulty::class)]
#[UsesClass(Expansion::class)]
#[UsesClass(Region::class)]
class RaidingTest extends TestCase
{
    /**
     * Checks that the static data is requested with the expansion's id, and that the response is returned as it is.
     *
     * @return void
     */
    public function testGetStaticData(): void
    {
        $response = ['raids' => [['slug' => 'the-worldcore', 'encounters' => [['slug' => 'midnight-falls']]]]];

        $raiding = new Raiding($this->expectRequest('/raiding/static-data', ['expansion_id' => 11], $response));

        $this->assertSame($response, $raiding->getStaticData(Expansion::Midnight));
    }

    /**
     * Checks that another expansion's id is sent, so the id isn't fixed.
     *
     * @return void
     */
    public function testGetStaticDataForAnotherExpansion(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/static-data', ['expansion_id' => 6]));

        $raiding->getStaticData(Expansion::Legion);
    }

    /**
     * Checks that the rankings are requested for the whole world, 50 guilds, first page, with no realm, and that the
     * response is returned as it is.
     *
     * @return void
     */
    public function testGetRaidRankings(): void
    {
        $response = ['raidRankings' => [['rank' => 1, 'guild' => ['name' => 'Liquid']]]];

        $raiding = new Raiding($this->expectRequest(
            '/raiding/raid-rankings',
            [
                'raid' => 'the-unbinding-of-kithix',
                'difficulty' => 'mythic',
                'region' => 'world',
                'limit' => 50,
                'page' => 0,
            ],
            $response
        ));

        $this->assertSame($response, $raiding->getRaidRankings('the-unbinding-of-kithix', Difficulty::Mythic));
    }

    /**
     * Checks that the difficulty, region, realm, limit and page the caller asks for are all sent.
     *
     * @return void
     */
    public function testGetRaidRankingsWithEveryArgument(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/raid-rankings', [
            'raid' => 'tier-mn-1',
            'difficulty' => 'heroic',
            'region' => 'eu',
            'realm' => 'Tarren Mill',
            'limit' => 200,
            'page' => 3,
        ]));

        $raiding->getRaidRankings('tier-mn-1', Difficulty::Heroic, Region::EU, 'Tarren Mill', 200, 3);
    }

    /**
     * Checks that a region with no realm sends no realm, so the whole region is ranked.
     *
     * @return void
     */
    public function testGetRaidRankingsForRegion(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/raid-rankings', [
            'raid' => 'nerubar-palace',
            'difficulty' => 'normal',
            'region' => 'us',
            'limit' => 1,
            'page' => 0,
        ]));

        $raiding->getRaidRankings('nerubar-palace', Difficulty::Normal, Region::US, limit: 1);
    }

    /**
     * Checks that spaces around the realm are left out of the request, so a realm read from input still matches.
     *
     * @return void
     */
    public function testGetRaidRankingsTrimsRealm(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/raid-rankings', [
            'raid' => 'nerubar-palace',
            'difficulty' => 'mythic',
            'region' => 'eu',
            'realm' => 'Tarren Mill',
            'limit' => 50,
            'page' => 0,
        ]));

        $raiding->getRaidRankings('nerubar-palace', Difficulty::Mythic, Region::EU, " Tarren Mill\n");
    }

    /**
     * Checks that a raid that isn't a single slug is rejected without a request.
     *
     * @param string $raid the raid to reject
     * @return void
     */
    #[DataProvider('invalidRaidProvider')]
    public function testGetRaidRankingsRejectsInvalidRaid(string $raid): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('isn\'t a raid');

        $this->noRequest()->getRaidRankings($raid, Difficulty::Mythic);
    }

    /**
     * Lists raids every raiding method that takes one should reject: empty, upper case, with spaces, with a comma or a
     * colon, and with a newline after a valid slug.
     *
     * @return array<string, array{string}>
     */
    public static function invalidRaidProvider(): array
    {
        return [
            'empty' => [''],
            'upper case' => ['Nerubar-Palace'],
            'name' => ['Nerub-ar Palace'],
            'comma' => ['nerubar-palace,tier-mn-1'],
            'colon' => ['nerubar-palace:tier-mn-1'],
            'trailing newline' => ["nerubar-palace\n"],
        ];
    }

    /**
     * Checks that an empty or blank realm is rejected without a request, rather than sent as no realm.
     *
     * @param string $realm the realm to reject
     * @return void
     */
    #[DataProvider('emptyRealmProvider')]
    public function testGetRaidRankingsRejectsEmptyRealm(string $realm): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The realm can\'t be empty');

        $this->noRequest()->getRaidRankings('nerubar-palace', Difficulty::Mythic, Region::US, $realm);
    }

    /**
     * Lists realms getRaidRankings() should reject as empty.
     *
     * @return array<string, array{string}>
     */
    public static function emptyRealmProvider(): array
    {
        return [
            'empty' => [''],
            'blank' => ['  '],
        ];
    }

    /**
     * Checks that a realm without a region is rejected without a request, since the api only finds a realm in one.
     *
     * @return void
     */
    public function testGetRaidRankingsRejectsRealmWithoutRegion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The realm "Illidan" needs a region');

        $this->noRequest()->getRaidRankings('nerubar-palace', Difficulty::Mythic, realm: 'Illidan');
    }

    /**
     * Checks that a limit outside 1 to 200 is rejected without a request, since the api answers it with a 400.
     *
     * @param int $limit the limit to reject
     * @return void
     */
    #[DataProvider('invalidLimitProvider')]
    public function testGetRaidRankingsRejectsInvalidLimit(int $limit): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('The limit has to be from 1 to 200, not %d.', $limit));

        $this->noRequest()->getRaidRankings('nerubar-palace', Difficulty::Mythic, limit: $limit);
    }

    /**
     * Lists limits getRaidRankings() should reject.
     *
     * @return array<string, array{int}>
     */
    public static function invalidLimitProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'over the most' => [201],
        ];
    }

    /**
     * Checks that a negative page is rejected without a request, since the api answers it with a 400.
     *
     * @return void
     */
    public function testGetRaidRankingsRejectsNegativePage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('pages count from 0, not -1');

        $this->noRequest()->getRaidRankings('nerubar-palace', Difficulty::Mythic, page: -1);
    }

    /**
     * Checks that a boss's rankings are requested for the whole world with no realm, and that the response is returned
     * as it is.
     *
     * @return void
     */
    public function testGetBossRankings(): void
    {
        $response = ['bossRankings' => [['rank' => 1, 'guild' => ['name' => 'Liquid']]]];

        $raiding = new Raiding($this->expectRequest(
            '/raiding/boss-rankings',
            [
                'raid' => 'the-unbinding-of-kithix',
                'boss' => 'kithix',
                'difficulty' => 'mythic',
                'region' => 'world',
            ],
            $response
        ));

        $this->assertSame(
            $response,
            $raiding->getBossRankings('the-unbinding-of-kithix', 'kithix', Difficulty::Mythic)
        );
    }

    /**
     * Checks that the difficulty, region and realm the caller asks for are all sent, with the realm trimmed.
     *
     * @return void
     */
    public function testGetBossRankingsWithEveryArgument(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/boss-rankings', [
            'raid' => 'tier-mn-1',
            'boss' => 'imperator-averzian',
            'difficulty' => 'heroic',
            'region' => 'eu',
            'realm' => 'Tarren Mill',
        ]));

        $raiding->getBossRankings('tier-mn-1', 'imperator-averzian', Difficulty::Heroic, Region::EU, " Tarren Mill\n");
    }

    /**
     * Checks that a region with no realm is sent without a realm.
     *
     * @return void
     */
    public function testGetBossRankingsForRegion(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/boss-rankings', [
            'raid' => 'nerubar-palace',
            'boss' => 'queen-ansurek',
            'difficulty' => 'normal',
            'region' => 'us',
        ]));

        $raiding->getBossRankings('nerubar-palace', 'queen-ansurek', Difficulty::Normal, Region::US);
    }

    /**
     * Checks that a raid that isn't a single slug is rejected without a request.
     *
     * @param string $raid the raid to reject
     * @return void
     */
    #[DataProvider('invalidRaidProvider')]
    public function testGetBossRankingsRejectsInvalidRaid(string $raid): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('isn\'t a raid');

        $this->noRequest()->getBossRankings($raid, 'queen-ansurek', Difficulty::Mythic);
    }

    /**
     * Checks that a boss that isn't a single slug is rejected without a request, since the api only takes a
     * lower-case slug.
     *
     * @param string $boss the boss to reject
     * @return void
     */
    #[DataProvider('invalidBossProvider')]
    public function testGetBossRankingsRejectsInvalidBoss(string $boss): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('"%s" isn\'t a boss: give one boss slug, such as kithix.', $boss));

        $this->noRequest()->getBossRankings('nerubar-palace', $boss, Difficulty::Mythic);
    }

    /**
     * Lists bosses getBossRankings() should reject: empty, upper case, with spaces, with a comma or a colon, and with
     * a newline after a valid slug.
     *
     * @return array<string, array{string}>
     */
    public static function invalidBossProvider(): array
    {
        return [
            'empty' => [''],
            'upper case' => ['Queen-Ansurek'],
            'name' => ['Queen Ansurek'],
            'comma' => ['queen-ansurek,ulgrax-the-devourer'],
            'colon' => ['queen-ansurek:ulgrax-the-devourer'],
            'trailing newline' => ["queen-ansurek\n"],
        ];
    }

    /**
     * Checks that an empty or blank realm is rejected without a request, rather than sent as no realm.
     *
     * @param string $realm the realm to reject
     * @return void
     */
    #[DataProvider('emptyRealmProvider')]
    public function testGetBossRankingsRejectsEmptyRealm(string $realm): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The realm can\'t be empty');

        $this->noRequest()->getBossRankings('nerubar-palace', 'queen-ansurek', Difficulty::Mythic, Region::US, $realm);
    }

    /**
     * Checks that a realm without a region is rejected without a request, since the api only finds a realm in one.
     *
     * @return void
     */
    public function testGetBossRankingsRejectsRealmWithoutRegion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The realm "Illidan" needs a region');

        $this->noRequest()->getBossRankings('nerubar-palace', 'queen-ansurek', Difficulty::Mythic, realm: 'Illidan');
    }

    /**
     * Checks that the progression is requested for the whole world, and that the response is returned as it is.
     *
     * @return void
     */
    public function testGetProgression(): void
    {
        $response = ['progression' => [['progress' => 1, 'totalGuilds' => 388, 'guilds' => []]]];

        $raiding = new Raiding($this->expectRequest(
            '/raiding/progression',
            [
                'raid' => 'the-unbinding-of-kithix',
                'difficulty' => 'mythic',
                'region' => 'world',
            ],
            $response
        ));

        $this->assertSame($response, $raiding->getProgression('the-unbinding-of-kithix', Difficulty::Mythic));
    }

    /**
     * Checks that the difficulty and region the caller asks for are sent.
     *
     * @return void
     */
    public function testGetProgressionForRegion(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/progression', [
            'raid' => 'tier-mn-1',
            'difficulty' => 'heroic',
            'region' => 'eu',
        ]));

        $raiding->getProgression('tier-mn-1', Difficulty::Heroic, Region::EU);
    }

    /**
     * Checks that a raid that isn't a single slug is rejected without a request.
     *
     * @param string $raid the raid to reject
     * @return void
     */
    #[DataProvider('invalidRaidProvider')]
    public function testGetProgressionRejectsInvalidRaid(string $raid): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('isn\'t a raid');

        $this->noRequest()->getProgression($raid, Difficulty::Mythic);
    }

    /**
     * Checks that the hall of fame asks for the raid on the difficulty in the whole world by default, and returns
     * the api's response as it is.
     *
     * @return void
     */
    public function testGetHallOfFame(): void
    {
        $response = ['hallOfFame' => ['bossKills' => [['boss' => 'kithix']], 'winningGuilds' => []]];

        $raiding = new Raiding($this->expectRequest(
            '/raiding/hall-of-fame',
            [
                'raid' => 'the-unbinding-of-kithix',
                'difficulty' => 'mythic',
                'region' => 'world',
            ],
            $response
        ));

        $this->assertSame($response, $raiding->getHallOfFame('the-unbinding-of-kithix', Difficulty::Mythic));
    }

    /**
     * Checks that the difficulty and region the caller asks for are sent.
     *
     * @return void
     */
    public function testGetHallOfFameForRegion(): void
    {
        $raiding = new Raiding($this->expectRequest('/raiding/hall-of-fame', [
            'raid' => 'tier-mn-1',
            'difficulty' => 'normal',
            'region' => 'kr',
        ]));

        $raiding->getHallOfFame('tier-mn-1', Difficulty::Normal, Region::KR);
    }

    /**
     * Checks that a raid that isn't a single slug is rejected without a request.
     *
     * @param string $raid the raid to reject
     * @return void
     */
    #[DataProvider('invalidRaidProvider')]
    public function testGetHallOfFameRejectsInvalidRaid(string $raid): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('isn\'t a raid');

        $this->noRequest()->getHallOfFame($raid, Difficulty::Mythic);
    }

    /**
     * Builds the service with an adapter that fails the test if it's called, for arguments rejected before a request.
     *
     * @return Raiding the service
     */
    private function noRequest(): Raiding
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        return new Raiding($adapter);
    }

    /**
     * Builds an adapter that expects a single request to the path with the given parameters.
     *
     * @param string $path the path the request should go to
     * @param array<string, string|int> $params the query parameters the request should have
     * @param array<mixed> $response what the adapter returns
     * @return Adapter the mocked adapter
     */
    private function expectRequest(string $path, array $params, array $response = []): Adapter
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->once())
            ->method('get')
            ->with($path, $params)
            ->willReturn($response);

        return $adapter;
    }
}
