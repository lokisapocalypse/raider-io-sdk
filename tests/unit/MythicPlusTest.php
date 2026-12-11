<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MythicPlus::class)]
#[UsesClass(Region::class)]
#[UsesClass(Language::class)]
#[UsesClass(Expansion::class)]
class MythicPlusTest extends TestCase
{
    /**
     * Checks that the affixes are requested for the region in English by default, and that the response is returned
     * as it is.
     *
     * @return void
     */
    public function testGetAffixes(): void
    {
        $response = ['region' => 'us', 'title' => 'Fortified, Tyrannical', 'affix_details' => []];

        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/affixes', ['region' => 'us', 'locale' => 'en'], $response)
        );

        $this->assertSame($response, $mythicPlus->getAffixes(Region::US));
    }

    /**
     * Checks that the affixes are requested in the language the caller asks for.
     *
     * @return void
     */
    public function testGetAffixesWithLanguage(): void
    {
        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/affixes', ['region' => 'eu', 'locale' => 'de'])
        );

        $mythicPlus->getAffixes(Region::EU, Language::German);
    }

    /**
     * Checks that the static data is requested with the expansion's id, and that the response is returned as it is.
     *
     * @return void
     */
    public function testGetStaticData(): void
    {
        $response = ['seasons' => [['slug' => 'season-mn-1']], 'dungeons' => [['id' => 15093]]];

        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/static-data', ['expansion_id' => 11], $response)
        );

        $this->assertSame($response, $mythicPlus->getStaticData(Expansion::Midnight));
    }

    /**
     * Checks that the score tiers are requested for the current season by default, and that the response is returned
     * as it is.
     *
     * @return void
     */
    public function testGetScoreTiers(): void
    {
        $response = [['score' => 4350, 'rgbHex' => '#ff8000'], ['score' => 200, 'rgbHex' => '#ffffff']];

        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/score-tiers', ['season' => 'current'], $response)
        );

        $this->assertSame($response, $mythicPlus->getScoreTiers());
    }

    /**
     * Checks that the score tiers are requested for the season the caller asks for.
     *
     * @return void
     */
    public function testGetScoreTiersWithSeason(): void
    {
        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/score-tiers', ['season' => 'season-mn-1'])
        );

        $mythicPlus->getScoreTiers('season-mn-1');
    }

    /**
     * Checks that a season that isn't a single plain name is rejected without a request, since the api answers it
     * with a 400 or a 500.
     *
     * @param string $season the season to reject
     * @return void
     */
    #[DataProvider('invalidSeasonProvider')]
    public function testGetScoreTiersRejectsInvalidSeason(string $season): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('"%s" isn\'t a season', $season));

        (new MythicPlus($adapter))->getScoreTiers($season);
    }

    /**
     * Lists seasons getScoreTiers(), getRuns() and getRunDetails() should reject: empty, several joined with colons,
     * and ones with other characters or capitals.
     *
     * @return array<string, array{string}>
     */
    public static function invalidSeasonProvider(): array
    {
        return [
            'empty' => [''],
            'colon list' => ['season-mn-1:current'],
            'trailing colon' => ['current:'],
            'space' => ['season mn 1'],
            'query string' => ['current&region=eu'],
            'trailing newline' => ["current\n"],
            'upper case' => ['Season-MN-1'],
        ];
    }

    /**
     * Checks that `previous` is rejected without a request, since the api answers it with a 500, unlike the profile
     * endpoint getMythicPlusScores() uses.
     *
     * @return void
     */
    public function testGetScoreTiersRejectsPrevious(): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('getScoreTiers() doesn\'t take "previous"');

        (new MythicPlus($adapter))->getScoreTiers('previous');
    }

    /**
     * Checks that the runs are requested for the whole world, all dungeons and all affixes, first page, with the season
     * left out for the current one, and that the response is returned as it is.
     *
     * @return void
     */
    public function testGetRuns(): void
    {
        $response = ['rankings' => [['rank' => 1, 'score' => 561.3]], 'leaderboard_url' => 'https://raiderio.com/'];

        $mythicPlus = new MythicPlus($this->expectRequest(
            '/mythic-plus/runs',
            ['region' => 'world', 'dungeon' => 'all', 'affixes' => 'all', 'page' => 0],
            $response
        ));

        $this->assertSame($response, $mythicPlus->getRuns());
    }

    /**
     * Checks that the season, region, dungeon, affixes and page the caller asks for are all sent.
     *
     * @return void
     */
    public function testGetRunsWithEveryParameter(): void
    {
        $mythicPlus = new MythicPlus($this->expectRequest(
            '/mythic-plus/runs',
            [
                'season' => 'season-mn-1',
                'region' => 'eu',
                'dungeon' => 'den-of-nalorakk',
                'affixes' => 'fortified',
                'page' => 3,
            ]
        ));

        $mythicPlus->getRuns('season-mn-1', Region::EU, 'den-of-nalorakk', 'fortified', 3);
    }

    /**
     * Checks that a season that isn't a single plain name is rejected without a request, since the api answers it
     * with a 400 or a 500.
     *
     * @param string $season the season to reject
     * @return void
     */
    #[DataProvider('invalidSeasonProvider')]
    public function testGetRunsRejectsInvalidSeason(string $season): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('"%s" isn\'t a season', $season));

        (new MythicPlus($adapter))->getRuns($season);
    }

    /**
     * Checks that `previous` is rejected without a request, naming getRuns(), since the api answers it with a 500.
     *
     * @return void
     */
    public function testGetRunsRejectsPrevious(): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('getRuns() doesn\'t take "previous"');

        (new MythicPlus($adapter))->getRuns('previous');
    }

    /**
     * Checks that a negative page is rejected without a request, since the api answers it with a 400.
     *
     * @return void
     */
    public function testGetRunsRejectsNegativePage(): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('pages count from 0, not -1');

        (new MythicPlus($adapter))->getRuns(page: -1);
    }

    /**
     * Checks that a run is requested with its season and id, and that the response is returned as it is.
     *
     * @return void
     */
    public function testGetRunDetails(): void
    {
        $response = ['season' => 'season-mn-2', 'keystone_run_id' => 27177711, 'mythic_level' => 22, 'roster' => []];

        $mythicPlus = new MythicPlus(
            $this->expectRequest('/mythic-plus/run-details', ['season' => 'season-mn-2', 'id' => 27177711], $response)
        );

        $this->assertSame($response, $mythicPlus->getRunDetails('season-mn-2', 27177711));
    }

    /**
     * Checks that seasons that aren't a single lower-case slug are rejected without a request, since the api answers
     * them with a 400 or a 500, and that the message doesn't suggest `current`, which getRunDetails() doesn't take.
     *
     * @param string $season the season to reject
     * @return void
     */
    #[DataProvider('invalidSeasonProvider')]
    public function testGetRunDetailsRejectsInvalidSeason(string $season): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            sprintf('"%s" isn\'t a season: give one season slug, such as season-mn-1.', $season)
        );

        (new MythicPlus($adapter))->getRunDetails($season, 27177711);
    }

    /**
     * Checks that `current` and `previous` are rejected without a request, naming getRunDetails(), since the api
     * answers both with a 500 and run ids are only unique within a season.
     *
     * @param string $season the season to reject
     * @return void
     */
    #[DataProvider('relativeSeasonProvider')]
    public function testGetRunDetailsRejectsRelativeSeason(string $season): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('getRunDetails() doesn\'t take "%s"', $season));

        (new MythicPlus($adapter))->getRunDetails($season, 27177711);
    }

    /**
     * Lists the relative seasons getRunDetails() should reject.
     *
     * @return array<string, array{string}>
     */
    public static function relativeSeasonProvider(): array
    {
        return [
            'current' => ['current'],
            'previous' => ['previous'],
        ];
    }

    /**
     * Checks that an id below 1 is rejected without a request, since no run has one.
     *
     * @param int $id the id to reject
     * @return void
     */
    #[DataProvider('invalidRunIdProvider')]
    public function testGetRunDetailsRejectsInvalidId(int $id): void
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('there\'s no run %d', $id));

        (new MythicPlus($adapter))->getRunDetails('season-mn-2', $id);
    }

    /**
     * Lists ids getRunDetails() should reject.
     *
     * @return array<string, array{int}>
     */
    public static function invalidRunIdProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-5],
        ];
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
