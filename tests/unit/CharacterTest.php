<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Character::class)]
#[UsesClass(Region::class)]
class CharacterTest extends TestCase
{
    /**
     * Checks that by default the character profile is requested with the current season's score and the best runs,
     * and that the response is returned as it is.
     *
     * @return void
     */
    public function testGetMythicPlusScores(): void
    {
        $response = ['name' => 'Thrall', 'mythic_plus_scores_by_season' => [], 'mythic_plus_best_runs' => []];

        $character = new Character(
            $this->expectFields('mythic_plus_scores_by_season:current,mythic_plus_best_runs:all', $response)
        );

        $this->assertSame($response, $character->getMythicPlusScores('Thrall', 'Area 52', Region::US));
    }

    /**
     * Checks that the score is requested for the season the caller asks for.
     *
     * @return void
     */
    public function testGetMythicPlusScoresForSeason(): void
    {
        $character = new Character(
            $this->expectFields('mythic_plus_scores_by_season:season-mn-1,mythic_plus_best_runs:all')
        );

        $character->getMythicPlusScores('Thrall', 'Area 52', Region::US, 'season-mn-1');
    }

    /**
     * Checks that the caller's fields replace the default ones, and that the score is still requested.
     *
     * @return void
     */
    public function testGetMythicPlusScoresWithFields(): void
    {
        $character = new Character(
            $this->expectFields('mythic_plus_scores_by_season:current,gear,mythic_plus_recent_runs')
        );

        $character->getMythicPlusScores('Thrall', 'Area 52', Region::US, fields: ['gear', 'mythic_plus_recent_runs']);
    }

    /**
     * Checks that an empty list of fields requests only the score.
     *
     * @return void
     */
    public function testGetMythicPlusScoresWithNoOtherFields(): void
    {
        $character = new Character($this->expectFields('mythic_plus_scores_by_season:current'));

        $character->getMythicPlusScores('Thrall', 'Area 52', Region::US, fields: []);
    }

    /**
     * Checks that a malformed season is rejected before any request is made.
     *
     * @param string $season the malformed season
     * @return void
     */
    #[DataProvider('badSeasonProvider')]
    public function testGetMythicPlusScoresRejectsBadSeason(string $season): void
    {
        $character = new Character($this->expectNoRequest());

        $this->expectException(InvalidArgumentException::class);

        $character->getMythicPlusScores('Thrall', 'Area 52', Region::US, $season);
    }

    /**
     * Lists seasons that would be sent as an empty season name or split into other fields.
     *
     * @return array<string, array{string}> the seasons, by what's wrong with them
     */
    public static function badSeasonProvider(): array
    {
        return [
            'empty' => [''],
            'comma' => ['current,gear'],
            'trailing colon' => ['current:'],
            'leading colon' => [':previous'],
            'double colon' => ['current::previous'],
            'space' => [' current'],
            'trailing newline' => ["current\n"],
            'non-breaking space' => ["season-mn-1\u{00A0}"],
        ];
    }

    /**
     * Checks that a malformed field, or one that would replace the season's scores, is rejected before any request is
     * made.
     *
     * @param string $field the malformed field
     * @return void
     */
    #[DataProvider('badFieldProvider')]
    public function testGetMythicPlusScoresRejectsBadField(string $field): void
    {
        $character = new Character($this->expectNoRequest());

        $this->expectException(InvalidArgumentException::class);

        $character->getMythicPlusScores(
            'Thrall',
            'Area 52',
            Region::US,
            fields: [...Character::DEFAULT_FIELDS, $field],
        );
    }

    /**
     * Lists fields that are empty, would be split into other fields, or ask for the scores.
     *
     * @return array<string, array{string}> the fields, by what's wrong with them
     */
    public static function badFieldProvider(): array
    {
        return [
            'empty' => [''],
            'comma' => ['gear,mythic_plus_recent_runs'],
            'scores after a comma' => ['gear,mythic_plus_scores_by_season:previous'],
            'space' => [' mythic_plus_scores_by_season:previous'],
            'scores' => ['mythic_plus_scores_by_season'],
            'scores for a season' => ['mythic_plus_scores_by_season:previous'],
            'scores in capitals' => ['MYTHIC_PLUS_SCORES_BY_SEASON:previous'],
            'scores after a leading colon' => [':mythic_plus_scores_by_season:previous'],
            'trailing newline' => ["gear\n"],
            'non-breaking space' => ["gear\u{00A0}"],
        ];
    }

    /**
     * Checks that a field that isn't a string is rejected.
     *
     * @return void
     */
    public function testGetMythicPlusScoresRejectsNonStringField(): void
    {
        $character = new Character($this->expectNoRequest());

        $this->expectException(InvalidArgumentException::class);

        /** @phpstan-ignore argument.type (the wrong type is what's being tested) */
        $character->getMythicPlusScores('Thrall', 'Area 52', Region::US, fields: ['gear', ['mythic_plus_recent_runs']]);
    }

    /**
     * Builds a mock adapter that fails the test if any request is made.
     *
     * @return Adapter the mock adapter
     */
    private function expectNoRequest(): Adapter
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->never())->method('get');

        return $adapter;
    }

    /**
     * Builds a mock adapter that expects one profile request for Thrall on Area 52 with the given fields.
     *
     * @param string $fields the fields parameter the request should have
     * @param array<mixed> $response what the adapter returns
     * @return Adapter the mock adapter
     */
    private function expectFields(string $fields, array $response = []): Adapter
    {
        $adapter = $this->createMock(Adapter::class);
        $adapter->expects($this->once())
            ->method('get')
            ->with('/characters/profile', [
                'region' => 'us',
                'realm' => 'Area 52',
                'name' => 'Thrall',
                'fields' => $fields,
            ])
            ->willReturn($response);

        return $adapter;
    }
}
