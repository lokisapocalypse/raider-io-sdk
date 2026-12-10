<?php

declare(strict_types=1);

namespace Fusani\RaiderIO;

use Fusani\RaiderIO\Adapter\Adapter;
use Fusani\RaiderIO\Exception\RaiderIOException;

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
}
