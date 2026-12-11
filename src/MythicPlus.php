<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use Fusani\RaiderIO\Exception\NotFoundException;
use Fusani\RaiderIO\Exception\RaiderIOException;
use InvalidArgumentException;

/**
 * Service for the Raider.IO Mythic+ endpoints.
 */
class MythicPlus
{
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
     * Gets this week's Mythic+ affixes in a region.
     *
     * The response has the affixes' combined `title`, a `leaderboard_url` for the week's runs and `affix_details`, a
     * list with each affix's `id`, `name`, `description`, `icon`, `icon_url` and `wowhead_url`.
     *
     * @param Region $region the region whose affixes we need, since regions reset on different days
     * @param Language $language the language for the affixes' names and descriptions
     * @return array<mixed> the week's affixes
     * @throws RaiderIOException if the request fails or the api responds with an error
     */
    public function getAffixes(Region $region, Language $language = Language::English): array
    {
        return $this->adapter->get(
            '/mythic-plus/affixes',
            [
                'region' => $region->value,
                'locale' => $language->value,
            ]
        );
    }

    /**
     * Gets an expansion's Mythic+ seasons and dungeons.
     *
     * The response has `seasons`, a list with each season's `slug`, `name`, `short_name`, `blizzard_season_id`,
     * `is_main_season`, `seasonal_affix`, its `starts` and `ends` time in each region and its `dungeons`, and
     * `dungeons`, a list with each of the expansion's dungeons' `id`, `challenge_mode_id`, `slug`, `name`,
     * `short_name`, `keystone_timer_seconds`, `icon_url` and `background_image_url`.
     *
     * The seasons come in no promised order and include side seasons, marked by `is_main_season`. A season that's
     * still running has a far-future placeholder in `ends`, not a real end date.
     *
     * @param Expansion $expansion the expansion whose seasons and dungeons we need
     * @return array<mixed> the expansion's seasons and dungeons
     * @throws RaiderIOException if the request fails or the api responds with an error
     */
    public function getStaticData(Expansion $expansion): array
    {
        return $this->adapter->get('/mythic-plus/static-data', ['expansion_id' => $expansion->value]);
    }

    /**
     * Gets the score tiers Raider.IO colors Mythic+ scores by, for a season.
     *
     * The response is a list of tiers, highest score first, each with the lowest `score` in the tier and its color as
     * `rgbHex`, `rgbDecimal`, `rgbFloat` and `rgbInteger`. A score takes the color of the first tier whose `score` it
     * reaches.
     *
     * @param string $season the season whose tiers we need: `current` or a season slug such as `season-mn-1`. The api
     *     answers an unknown slug with a server error.
     * @return array<mixed> the season's score tiers
     * @throws InvalidArgumentException if the season is `previous`, which the api doesn't take, or isn't a single name
     *     made only of lower-case letters, digits, underscores and hyphens, since slugs are lower case
     * @throws RaiderIOException if the request fails or the api responds with an error
     */
    public function getScoreTiers(string $season = 'current'): array
    {
        $this->checkSeason($season, 'getScoreTiers');

        return $this->adapter->get('/mythic-plus/score-tiers', ['season' => $season]);
    }

    /**
     * Gets a page of a season's Mythic+ leaderboard: the top runs in the world or a region, for all dungeons or one.
     *
     * The response has `rankings`, a list of 20 runs, each with its `rank`, `score` and `run`: the run's `season`,
     * `dungeon`, `mythic_level`, `clear_time_ms`, `keystone_time_ms`, `completed_at`, `num_chests`,
     * `weekly_modifiers` and `roster`. It also has `leaderboard_url`, the leaderboard's page on Raider.IO, and
     * `params`, the parameters the api used.
     *
     * @param string $season the season whose runs we need: `current` or a season slug such as `season-mn-1`. The api
     *     answers an unknown slug with a server error.
     * @param Region|null $region the region whose runs we need, or null for the whole world
     * @param string $dungeon `all` or a dungeon slug such as `den-of-nalorakk`, from getStaticData()
     * @param string $affixes `all` or an affix slug such as `fortified`, to rank runs with that affix only
     * @param int $page the page of 20 runs, counting from 0. Without an access key the api stops at page 100.
     * @return array<mixed> the page of runs
     * @throws InvalidArgumentException if the season is `previous`, which the api doesn't take, or isn't a single name
     *     made only of lower-case letters, digits, underscores and hyphens, or if the page is negative
     * @throws RaiderIOException if the request fails or the api responds with an error, such as for an unknown dungeon
     *     or affix
     */
    public function getRuns(
        string $season = 'current',
        ?Region $region = null,
        string $dungeon = 'all',
        string $affixes = 'all',
        int $page = 0
    ): array {
        $this->checkSeason($season, 'getRuns');

        if ($page < 0) {
            throw new InvalidArgumentException(sprintf(
                'The page can\'t be negative: pages count from 0, not %d.',
                $page
            ));
        }

        $params = [
            'region' => $region === null ? 'world' : $region->value,
            'dungeon' => $dungeon,
            'affixes' => $affixes,
            'page' => $page,
        ];

        // the runs endpoint answers `current` with a server error, so the current season is asked for by leaving it out
        if ($season !== 'current') {
            $params = ['season' => $season, ...$params];
        }

        return $this->adapter->get('/mythic-plus/runs', $params);
    }

    /**
     * Gets one Mythic+ run in full, such as a run from getRuns().
     *
     * The response is the run: its `season`, `status`, `dungeon`, `keystone_run_id`, `mythic_level`, `clear_time_ms`,
     * `keystone_time_ms`, `completed_at`, `num_chests`, `time_remaining_ms`, `weekly_modifiers`, `score`, `videos`,
     * `logged_details` and `roster`, each member with their character, gear and talents.
     *
     * @param string $season the run's season slug, such as `season-mn-2`, which getRuns() gives in `run.season`. Run
     *     ids are numbered within a season, so the same id in another season is a different run. The api answers an
     *     unknown slug with a server error.
     * @param int $id the run's id, which getRuns() gives in `run.keystone_run_id`
     * @return array<mixed> the run
     * @throws InvalidArgumentException if the season is `current` or `previous`, which the api doesn't take here, or
     *     isn't a single name made only of lower-case letters, digits, underscores and hyphens, or if the id is below 1
     * @throws NotFoundException if the api can't find the run in that season
     * @throws RaiderIOException if the request fails or the api responds with an error
     */
    public function getRunDetails(string $season, int $id): array
    {
        $this->checkSeason($season, 'getRunDetails', false);

        if ($id < 1) {
            throw new InvalidArgumentException(sprintf('Run ids start at 1, so there\'s no run %d.', $id));
        }

        return $this->adapter->get('/mythic-plus/run-details', ['season' => $season, 'id' => $id]);
    }

    /**
     * Checks that a season is one the Mythic+ endpoints take: a single season slug, or `current` where it's allowed.
     *
     * @param string $season the season to check
     * @param string $method the method it was given to, for the exception's message
     * @param bool $allowsCurrent whether the method takes `current`, which getRunDetails() doesn't, since run ids are
     *     numbered within a season
     * @return void
     * @throws InvalidArgumentException if the season is `previous`, which these endpoints don't take, or `current` when
     *     it isn't allowed, or isn't a single name made only of lower-case letters, digits, underscores and hyphens,
     *     since slugs are lower case
     */
    private function checkSeason(string $season, string $method, bool $allowsCurrent = true): void
    {
        if ($season === 'previous' || ($season === 'current' && !$allowsCurrent)) {
            throw new InvalidArgumentException(sprintf(
                '%s() doesn\'t take "%s": give the season\'s slug, such as season-mn-1.',
                $method,
                $season
            ));
        }

        if (preg_match('/\A[a-z0-9_-]+\z/', $season) !== 1) {
            throw new InvalidArgumentException(sprintf(
                '"%s" isn\'t a season: give one season slug, such as season-mn-1%s.',
                $season,
                $allowsCurrent ? ', or current' : ''
            ));
        }
    }
}
