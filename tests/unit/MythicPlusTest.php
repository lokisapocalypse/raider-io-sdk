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
     * Lists seasons getScoreTiers() should reject: empty, several joined with colons, and ones with other characters or
     * capitals.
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
        $this->expectExceptionMessage('doesn\'t take "previous"');

        (new MythicPlus($adapter))->getScoreTiers('previous');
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
