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
}
