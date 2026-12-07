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
     * @throws InvalidArgumentException if the season is malformed (an empty name, a space or a comma), or a field
     *     isn't a string, is empty, has a space or a comma, or asks for the scores, which $season sets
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
        $this->checkFields($fields);

        $params = [
            'region' => $region->value,
            'realm' => $realm,
            'name' => $character,
            'fields' => implode(',', [self::SCORES_FIELD . ':' . $season, ...$fields]),
        ];

        return $this->adapter->get(
            '/characters/profile',
            $params
        );
    }

    /**
     * Checks that a season can go in the fields parameter: one or more names joined with colons, each without spaces
     * or commas, so it can't be read as an empty season or split into other fields.
     *
     * @param string $season the season the caller asked for
     * @return void
     * @throws InvalidArgumentException if the season or one of its colon-separated names is empty, or has a space or
     *     a comma
     */
    private function checkSeason(string $season): void
    {
        foreach (explode(':', $season) as $name) {
            if (!$this->isFieldPart($name)) {
                throw new InvalidArgumentException(sprintf(
                    '"%s" isn\'t a season: give one or more names joined with colons, with no spaces or commas.',
                    $season
                ));
            }
        }
    }

    /**
     * Checks that the other fields are each one non-empty field name without spaces or commas, and that none asks for
     * the scores, which would replace the season's.
     *
     * @param array<mixed> $fields the fields the caller asked for
     * @return void
     * @throws InvalidArgumentException if a field isn't a string, is empty, has a space or a comma, or asks for the
     *     scores
     */
    private function checkFields(array $fields): void
    {
        foreach ($fields as $field) {
            if (!is_string($field)) {
                throw new InvalidArgumentException(sprintf('Fields must be strings, not %s.', get_debug_type($field)));
            }

            if (!$this->isFieldPart($field)) {
                throw new InvalidArgumentException(sprintf(
                    '"%s" isn\'t a field: give each field as its own string, with no spaces or commas.',
                    $field
                ));
            }

            $name = strtolower(explode(':', $field)[0]);
            if ($name === self::SCORES_FIELD) {
                throw new InvalidArgumentException(sprintf(
                    'Ask for the scores with $season, not with the "%s" field.',
                    $field
                ));
            }
        }
    }

    /**
     * Tells whether a string can go in the fields parameter as it is: not empty, and with no whitespace or comma.
     *
     * @param string $value the season name or field to check
     * @return bool whether it's safe to send
     */
    private function isFieldPart(string $value): bool
    {
        return preg_match('/^[^\s,]+$/', $value) === 1;
    }
}
