<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Exception\RaiderIOException;
use InvalidArgumentException;

/**
 * Service for the Raider.IO character endpoints.
 */
class Character
{
    /**
     * The profile fields getMythicPlusScores() requests besides the season's scores: the character's best run in each
     * dungeon. Since The War Within, every keystone has both Tyrannical and Fortified, so the api no longer returns
     * alternate runs.
     *
     * @var list<string>
     */
    public const DEFAULT_FIELDS = ['mythic_plus_best_runs:all'];

    // the profile field getMythicPlusScores() always requests, for the season it's given
    private const SCORES_FIELD = 'mythic_plus_scores_by_season';

    // a way to connect to the api
    protected Adapter $adapter;

    /**
     * Builds the service with the adapter it uses to call the api.
     *
     * @param Adapter $adapter an adapter for interfacing with the api
     */
    public function __construct(Adapter $adapter)
    {
        $this->adapter = $adapter;
    }

    /**
     * Gets a character's Raider.IO profile with the profile fields the caller asks for.
     *
     * With no fields the api returns only the basic profile: name, race, class, spec, realm, region and so on. Fields
     * the api doesn't know are left out of the response without an error.
     *
     * @param string $character the character whose information we need
     * @param string $realm the realm the character lives on
     * @param Region $region the region the realm lives on
     * @param list<string> $fields the profile fields to request, such as `gear`, `guild`, `raid_progression` or
     *     `mythic_plus_scores_by_season:current`, each a field name and its options joined with colons
     * @return array<mixed> the character profile with the requested fields
     * @throws InvalidArgumentException if a field isn't a string, or isn't names joined with colons, each made only of
     *     letters, digits, underscores and hyphens, or two fields have the same name
     * @throws NotFoundException if the api can't find the character or realm
     * @throws RaiderIOException if the request fails or the api responds with another error
     */
    public function getProfile(string $character, string $realm, Region $region, array $fields = []): array
    {
        Fields::check($fields);
        Fields::checkNoRepeats($fields);

        $params = [
            'region' => $region->value,
            'realm' => $realm,
            'name' => $character,
        ];

        if ($fields !== []) {
            $params['fields'] = implode(',', $fields);
        }

        return $this->adapter->get(
            '/characters/profile',
            $params
        );
    }

    /**
     * Gets a character's Raider.IO profile with its Mythic+ score for a season and, by default, its best run in each
     * dungeon.
     *
     * The score is in `mythic_plus_scores_by_season`, a list with an entry per season requested, or an empty list for
     * a season the api doesn't know. Fields the api doesn't know are left out of the response without an error.
     *
     * @param string $character the character whose information we need
     * @param string $realm the realm the character lives on
     * @param Region $region the region the realm lives on
     * @param string $season the season to score: `current`, `previous` or a season slug such as `season-mn-1`, or
     *     several joined with colons (`current:previous`)
     * @param list<string> $fields the other profile fields to request, such as `gear` or `mythic_plus_recent_runs`;
     *     add to the defaults with `[...Character::DEFAULT_FIELDS, 'gear']`
     * @return array<mixed> the character profile with its Mythic+ score and the requested fields
     * @throws InvalidArgumentException if the season or a field isn't names joined with colons, each made only of
     *     letters, digits, underscores and hyphens, or a field isn't a string or asks for the scores, which $season
     *     sets
     * @throws NotFoundException if the api can't find the character or realm
     * @throws RaiderIOException if the request fails or the api responds with another error
     */
    public function getMythicPlusScores(
        string $character,
        string $realm,
        Region $region,
        string $season = 'current',
        array $fields = self::DEFAULT_FIELDS,
    ): array {
        $this->checkSeason($season);
        // checked here as well as in getProfile(), so checkNoScoresField() only sees strings
        Fields::check($fields);
        $this->checkNoScoresField($fields);

        return $this->getProfile($character, $realm, $region, [self::SCORES_FIELD . ':' . $season, ...$fields]);
    }

    /**
     * Checks that a season can go in the fields parameter: one or more names joined with colons, each made only of
     * letters, digits, underscores and hyphens, so it can't be read as an empty season or split into other fields.
     *
     * @param string $season the season the caller asked for
     * @return void
     * @throws InvalidArgumentException if the season has an empty name or any other character
     */
    private function checkSeason(string $season): void
    {
        if (!Fields::hasPlainNames($season)) {
            throw new InvalidArgumentException(sprintf(
                '"%s" isn\'t a season: give one or more names joined with colons, using only letters, digits, '
                    . 'underscores and hyphens.',
                $season
            ));
        }
    }

    /**
     * Checks that none of getMythicPlusScores()'s other fields asks for the scores, which would replace the season's.
     *
     * @param list<string> $fields the fields the caller asked for, already checked by Fields::check()
     * @return void
     * @throws InvalidArgumentException if a field asks for the scores
     */
    private function checkNoScoresField(array $fields): void
    {
        foreach ($fields as $field) {
            if (Fields::name($field) === self::SCORES_FIELD) {
                throw new InvalidArgumentException(sprintf(
                    'Ask for the scores with $season, not with the "%s" field.',
                    $field
                ));
            }
        }
    }
}
