<?php

declare(strict_types=1);

namespace Fusani\RaiderIO\Live;

use Fusani\RaiderIO\Adapter\GuzzleAdapter;
use Fusani\RaiderIO\Character;
use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Exception\RaiderIOException;
use Fusani\RaiderIO\Region;
use Fusani\RaiderIO\ServiceFactory;
use GuzzleHttp\Exception\ClientException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Calls the real Raider.IO api, to check the SDK still matches it. Run with `composer test:live`.
 */
#[CoversNothing]
#[Group('live')]
class CharacterTest extends TestCase
{
    /**
     * A long-standing character to look up. Its runs change, so only its identity is checked.
     */
    protected const NAME = 'Naowh';

    protected const REALM = 'tarren-mill';

    protected const REGION = Region::EU;

    protected Character $character;

    /**
     * Builds the character service the way a consumer of the SDK would, with the api key in the
     * `RAIDER_IO_ACCESS_KEY` environment variable, if it's set.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $accessKey = getenv('RAIDER_IO_ACCESS_KEY');

        $this->character = (new ServiceFactory(accessKey: $accessKey === false ? null : $accessKey))
            ->createCharacterService();
    }

    /**
     * Checks that the access key is sent, by sending one the api rejects, and that neither the exception nor the
     * Guzzle exception it chains shows it.
     *
     * @return void
     */
    public function testInvalidAccessKey(): void
    {
        $key = 'notarealkey' . bin2hex(random_bytes(4));
        $character = (new ServiceFactory(accessKey: $key))->createCharacterService();

        try {
            $character->getMythicPlusScores(self::NAME, self::REALM, self::REGION);
            $this->fail('Expected a RaiderIOException.');
        } catch (RaiderIOException $e) {
            $this->assertSame(RaiderIOException::class, $e::class);
            $this->assertSame(403, $e->getCode());
            $this->assertStringNotContainsString($key, $e->getMessage());

            $previous = $e->getPrevious();
            $this->assertInstanceOf(ClientException::class, $previous);
            $this->assertStringNotContainsString($key, $previous->getMessage());
            $this->assertStringNotContainsString($key, (string) $previous->getRequest()->getUri());
        }
    }

    /**
     * Checks that with no fields a known character's basic profile comes back, without any of the optional fields.
     *
     * @return void
     */
    public function testGetProfile(): void
    {
        $profile = $this->character->getProfile(self::NAME, self::REALM, self::REGION);

        $this->assertSame(self::NAME, $profile['name'] ?? null);
        $this->assertSame(self::REGION->value, $profile['region'] ?? null);
        $this->assertSame('Tarren Mill', $profile['realm'] ?? null);
        $this->assertIsString($profile['class'] ?? null);
        $this->assertArrayNotHasKey('gear', $profile);
        $this->assertArrayNotHasKey('mythic_plus_scores_by_season', $profile);
    }

    /**
     * Checks that each field asked for comes back under its own name, including the scores, which can be empty just
     * after a new season starts.
     *
     * @return void
     */
    public function testGetProfileWithFields(): void
    {
        $profile = $this->character->getProfile(
            self::NAME,
            self::REALM,
            self::REGION,
            ['gear', 'raid_progression', 'mythic_plus_ranks', 'mythic_plus_scores_by_season:current'],
        );

        $this->assertSame(self::NAME, $profile['name'] ?? null);
        $this->assertIsArray($profile['gear'] ?? null);
        $this->assertIsArray($profile['raid_progression'] ?? null);
        $this->assertIsArray($profile['mythic_plus_ranks'] ?? null);
        $this->assertLessThanOrEqual(1, count($this->seasonScores($profile)));
    }

    /**
     * Checks that a known character's profile comes back with the current season's score and its Mythic+ best runs. The
     * score list may be empty right after a new season starts, so the entry's slug is checked only when there is one.
     *
     * @return void
     */
    public function testGetMythicPlusScores(): void
    {
        $profile = $this->character->getMythicPlusScores(self::NAME, self::REALM, self::REGION);

        $this->assertSame(self::NAME, $profile['name'] ?? null);
        $this->assertSame(self::REGION->value, $profile['region'] ?? null);
        $this->assertSame('Tarren Mill', $profile['realm'] ?? null);
        $this->assertArrayHasKey('mythic_plus_best_runs', $profile);
        $this->assertIsList($profile['mythic_plus_best_runs']);

        $seasons = $this->seasonScores($profile);
        $this->assertLessThanOrEqual(1, count($seasons));
        foreach ($seasons as $season) {
            $this->assertIsString($season['season'] ?? null);
            $this->assertStringStartsWith('season-', $season['season']);
        }
    }

    /**
     * Checks that the score comes back for a season asked for by its slug, and for each of several seasons. The slugs
     * come from the api's own `current` and `previous` answers, so the test keeps working as seasons change.
     *
     * @return void
     */
    public function testGetMythicPlusScoresForSeason(): void
    {
        $current = $this->seasonSlug('current');
        $previous = $this->seasonSlug('previous');

        $profile = $this->character->getMythicPlusScores(self::NAME, self::REALM, self::REGION, $previous);
        $seasons = $this->seasonScores($profile);
        $this->assertCount(1, $seasons);
        $this->assertSame($previous, $seasons[0]['season'] ?? null);

        $profile = $this->character->getMythicPlusScores(self::NAME, self::REALM, self::REGION, 'current:previous');
        $this->assertEqualsCanonicalizing(
            [$current, $previous],
            array_map(fn (array $season): mixed => $season['season'] ?? null, $this->seasonScores($profile)),
        );
    }

    /**
     * Checks that the caller's fields replace the default ones. The current season's score list may be empty right
     * after a new season starts.
     *
     * @return void
     */
    public function testGetMythicPlusScoresWithFields(): void
    {
        $profile = $this->character->getMythicPlusScores(
            self::NAME,
            self::REALM,
            self::REGION,
            fields: ['mythic_plus_recent_runs'],
        );

        $this->assertLessThanOrEqual(1, count($this->seasonScores($profile)));
        $this->assertArrayHasKey('mythic_plus_recent_runs', $profile);
        $this->assertArrayNotHasKey('mythic_plus_best_runs', $profile);
    }

    /**
     * Checks that the api's response for an unknown character still gives a NotFoundException.
     *
     * @return void
     */
    public function testUnknownCharacter(): void
    {
        $this->expectException(NotFoundException::class);

        $this->character->getMythicPlusScores('Notarealcharacterxyz', self::REALM, self::REGION);
    }

    /**
     * Checks that the api's response for an unknown realm still gives a NotFoundException.
     *
     * @return void
     */
    public function testUnknownRealm(): void
    {
        $this->expectException(NotFoundException::class);

        $this->character->getMythicPlusScores(self::NAME, 'notarealrealmxyz', self::REGION);
    }

    /**
     * Checks that other bad input, such as a region the api doesn't know, gives the base exception rather than a
     * NotFoundException.
     *
     * @return void
     */
    public function testInvalidRegion(): void
    {
        $adapter = new GuzzleAdapter('https://raider.io/api/v1');

        try {
            $adapter->get('/characters/profile', ['region' => 'xx', 'realm' => self::REALM, 'name' => self::NAME]);
            $this->fail('Expected a RaiderIOException.');
        } catch (RaiderIOException $e) {
            $this->assertSame(RaiderIOException::class, $e::class);
            $this->assertSame(400, $e->getCode());
        }
    }

    /**
     * Asks the api which season slug a season keyword such as `current` or `previous` stands for, skipping the test if
     * the character has no score for it.
     *
     * @param string $keyword the season keyword
     * @return string the season's slug
     */
    private function seasonSlug(string $keyword): string
    {
        $profile = $this->character->getMythicPlusScores(self::NAME, self::REALM, self::REGION, $keyword, []);
        $seasons = $this->seasonScores($profile);
        if ($seasons === []) {
            $this->markTestSkipped(sprintf('%s has no score for the %s season.', self::NAME, $keyword));
        }

        $slug = $seasons[0]['season'] ?? null;
        $this->assertIsString($slug);
        $this->assertStringStartsWith('season-', $slug);

        return $slug;
    }

    /**
     * Checks that a profile has a list of season scores, each with an overall score, and returns it.
     *
     * @param array<mixed> $profile the character profile from the api
     * @return list<array<mixed>> the profile's season scores
     */
    private function seasonScores(array $profile): array
    {
        $seasons = $profile['mythic_plus_scores_by_season'] ?? null;
        $this->assertIsList($seasons);

        $scores = [];
        foreach ($seasons as $season) {
            $this->assertIsArray($season);
            $this->assertIsArray($season['scores'] ?? null);
            $this->assertIsNumeric($season['scores']['all'] ?? null);
            $scores[] = $season;
        }

        return $scores;
    }
}
